<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminPengajuanController;
use App\Models\Cabang;
use App\Models\DetailAset;
use App\Models\Item;
use App\Models\Kategori;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataAsetHargaLaporanTest extends TestCase
{
    use RefreshDatabase;

    private Cabang $surabaya;

    private Cabang $sidoarjo;

    private Item $kursi;

    protected function setUp(): void
    {
        parent::setUp();

        $kategori = Kategori::create(['nama_kategori' => 'Furnitur', 'kode_kategori' => 'F']);
        $this->kursi = Item::create(['kategori_id' => $kategori->id, 'nama_aset' => 'Kursi', 'awal_serial' => '-', 'urutan' => 1, 'warna_seri' => '#10b981']);
        $this->surabaya = Cabang::create(['nama_cabang' => 'Surabaya']);
        $this->sidoarjo = Cabang::create(['nama_cabang' => 'Sidoarjo']);

        $this->buatAset('F-1', $this->surabaya, 500000, '2026-01-10');
        $this->buatAset('F-2', $this->surabaya, 500000, '2026-01-10');
        $this->buatAset('F-3', $this->surabaya, 500000, '2025-03-05');
        $this->buatAset('F-4', $this->sidoarjo, 700000, '2026-02-01');
    }

    public function test_total_harga_menjumlahkan_harga_tiap_barang_dan_mengikuti_filter(): void
    {
        $this->assertSame(2200000.0, DetailAset::totalHarga(DetailAset::queryTerfilter()));
        $this->assertSame(1500000.0, DetailAset::totalHarga(DetailAset::queryTerfilter(filter: ['filter_cabang' => $this->surabaya->id])));
        $this->assertSame(1000000.0, DetailAset::totalHarga(DetailAset::queryTerfilter(filter: ['filter_cabang' => $this->surabaya->id, 'filter_tahun' => '2026'])));
        $this->assertSame(700000.0, DetailAset::totalHarga(DetailAset::queryTerfilter(filter: ['filter_tahun' => '2026', 'filter_bulan' => '2'])));
    }

    public function test_halaman_data_aset_menampilkan_total_harga_per_cabang(): void
    {
        foreach (['master_admin' => '/masteradmin/data-aset', 'admin' => '/admin/data-aset'] as $role => $url) {
            $this->actingAs($this->buatPengguna($role))
                ->get($url.'?filter_cabang='.$this->sidoarjo->id)
                ->assertOk()
                ->assertViewHas('totalHarga', 700000.0)
                ->assertSee('id="total-harga-aset"', false)
                ->assertSee('F-4')
                ->assertDontSee('>F-1<', false);
        }
    }

    public function test_dashboard_menampilkan_grafik_distribusi_aset_per_cabang_terurut(): void
    {
        foreach (['master_admin' => '/masteradmin', 'admin' => '/admin/dashboard'] as $role => $url) {
            $this->actingAs($this->buatPengguna($role))
                ->get($url)
                ->assertOk()
                ->assertSeeInOrder(['title="Surabaya: 3 aset (75,0% dari total)"', 'width: 100%;', 'title="Sidoarjo: 1 aset (25,0% dari total)"', 'width: 33.33%;'], false);
        }
    }

    public function test_hapus_semua_halaman_hanya_menghapus_aset_cabang_terfilter(): void
    {
        $this->actingAs($this->buatPengguna('master_admin'))
            ->deleteJson('/masteradmin/data-aset/bulk-delete', ['select_all' => true, 'filter_cabang' => $this->sidoarjo->id])
            ->assertOk();

        $this->assertSame(['F-1', 'F-2', 'F-3'], DetailAset::orderBy('kode_aset')->pluck('kode_aset')->all());
    }

    public function test_laporan_data_aset_tidak_memuat_pengajuan_data_stok(): void
    {
        AdminPengajuanController::pastikanTabelTersedia();

        foreach (['perpindahan' => 'AJU-ASET', 'permintaan' => 'AJU-MINTA-STOK', 'lainnya_stok' => 'AJU-LAIN-STOK'] as $jenis => $nama) {
            DB::table('pengajuan_asets')->insert([
                'nomor_pengajuan' => $nama,
                'jenis' => $jenis,
                'nama_aset' => $nama,
                'tanggal_pengajuan' => '2026-01-15',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (['master_admin' => '/laporan', 'admin' => '/admin/laporan'] as $role => $url) {
            $this->actingAs($this->buatPengguna($role))
                ->get($url)
                ->assertOk()
                ->assertSee('AJU-ASET')
                ->assertDontSee('AJU-MINTA-STOK')
                ->assertDontSee('AJU-LAIN-STOK')
                ->assertSee('kunci_nilai')
                ->assertSee('filter-tahun-laporan', false);
        }
    }

    public function test_laporan_inventaris_menghitung_satu_unit_per_barang_dan_tidak_mengarang_tanggal(): void
    {
        DetailAset::where('kode_aset', 'F-4')->update(['tanggal_pengadaan' => null]);

        $isi = $this->actingAs($this->buatPengguna('admin'))->get('/admin/laporan')->assertOk()->getContent();
        preg_match('/id="json-data-laporan-db" value="([^"]*)"/', $isi, $cocok);
        $inventaris = collect(json_decode(html_entity_decode($cocok[1], ENT_QUOTES), true)['inventaris'])->keyBy('kode_aset');

        $this->assertSame(4, $inventaris->sum('unit'));
        $this->assertCount(4, $inventaris->pluck('kunci_nilai')->unique());
        $this->assertSame('', $inventaris['F-4']['tanggal']);
        $this->assertSame('2026-01-10', $inventaris['F-1']['tanggal']);
    }

    private function buatAset(string $kode, Cabang $cabang, int $harga, string $tanggal): DetailAset
    {
        return DetailAset::create([
            'kode_aset' => $kode,
            'item_id' => $this->kursi->id,
            'kategori_id' => $this->kursi->kategori_id,
            'cabang_id' => $cabang->id,
            'merk' => 'Chitose',
            'nomor_seri' => '-',
            'harga_beli' => $harga,
            'tanggal_pengadaan' => $tanggal,
            'vendor_pengadaan' => '-',
            'Ruangan' => 'Lobby',
            'lokasi_saat_ini' => '-',
            'penanggung_jawab' => '-',
            'status_aset' => 'Baik',
            'status_maintenance' => '-',
            'teknisi' => '-',
            'biaya_servis' => 0,
            'riwayat_mutasi' => '-',
            'status_peleburan' => '-',
            'metode_peleburan' => '-',
            'nilai_jual' => 0,
            'no_berita_acara' => '-',
        ]);
    }

    private function buatPengguna(string $role): User
    {
        $peran = Role::firstOrCreate(['nama_role' => $role], ['deskripsi' => $role]);

        return User::factory()->create(['role' => $role, 'role_id' => $peran->id]);
    }
}
