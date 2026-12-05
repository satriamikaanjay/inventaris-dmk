<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminPengajuanController;
use App\Http\Controllers\PembayaranKendaraanController;
use App\Models\Cabang;
use App\Models\DataStok;
use App\Models\DetailAset;
use App\Models\Item;
use App\Models\Kategori;
use App\Models\PembayaranKendaraan;
use App\Models\RiwayatAktivitas;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_merangkum_aset_pajak_stok_pengajuan_dan_aktivitas(): void
    {
        $this->travelTo('2026-12-05 10:00:00');
        AdminPengajuanController::pastikanTabelTersedia();
        PembayaranKendaraanController::pastikanTabelTersedia();

        $kategori = Kategori::create(['nama_kategori' => 'Kendaraan', 'kode_kategori' => 'K']);
        $mobil = Item::create(['kategori_id' => $kategori->id, 'nama_aset' => 'Mobil Pickup', 'awal_serial' => '-', 'urutan' => 1, 'warna_seri' => '#10b981']);
        $surabaya = Cabang::create(['nama_cabang' => 'Surabaya']);
        $sidoarjo = Cabang::create(['nama_cabang' => 'Sidoarjo']);

        $aset = $this->buatAset($mobil, $surabaya, 'K-1', 'Baik', '2026-03-10', 500000);
        $this->buatAset($mobil, $surabaya, 'K-2', 'Rusak Berat', '2026-03-12', 700000);
        $this->buatAset($mobil, $sidoarjo, 'K-3', 'Perbaikan', '2025-01-05', 900000);

        PembayaranKendaraan::create(['aset_id' => $aset->aset_id, 'pajak_tahunan_selanjutnya' => '2026-12-05']);
        DataStok::create(['urutan' => 1, 'nama_barang' => 'Oli Mesin', 'jumlah' => 2, 'satuan' => 'Botol']);
        DataStok::create(['urutan' => 2, 'nama_barang' => 'Kertas HVS', 'jumlah' => 80, 'satuan' => 'Rim']);

        foreach ([['perpindahan', 'Menunggu'], ['servis', 'Menunggu'], ['permintaan', 'Menunggu'], ['peleburan', 'Disetujui']] as $i => [$jenis, $status]) {
            DB::table('pengajuan_asets')->insert(['nomor_pengajuan' => "AJU-{$i}", 'jenis' => $jenis, 'status' => $status, 'cabang_asal' => 'Surabaya', 'created_at' => now(), 'updated_at' => now()]);
        }

        RiwayatAktivitas::create(['aktivitas' => 'Menambah aset K-1', 'modul' => 'Data Aset', 'status' => 'Berhasil']);

        foreach (['master_admin' => '/masteradmin', 'admin' => '/admin/dashboard'] as $role => $url) {
            $pengguna = $this->buatPengguna($role);

            $this->actingAs($pengguna)->get($url)
                ->assertOk()
                ->assertViewHas('totalAset', 3)
                ->assertViewHas('totalPerluServis', 2)
                ->assertViewHas('totalKendaraanJatuhTempo', 1)
                ->assertViewHas('pengajuan', fn (array $data) => $data['hari_ini'] === 4 && $data['total_menunggu'] === 3 && $data['rincian']['Pengajuan Stok & Lainnya'] === 1)
                ->assertViewHas('pengadaan', fn (array $data) => $data['total_barang'] === 2 && $data['total_nilai'] === 1200000.0 && $data['bulan'][2]['jumlah'] === 2)
                ->assertViewHas('aktivitas', fn (array $data) => $data['hari_ini'] >= 1)
                ->assertSee('Stok Menipis: Oli Mesin (Sisa 2 Botol)')
                ->assertDontSee('Kertas HVS')
                ->assertSee('Mobil Pickup')
                ->assertSee('Menambah aset K-1');

            $this->actingAs($pengguna)->get($url.'?cabang='.$sidoarjo->id)
                ->assertOk()
                ->assertViewHas('totalAset', 1)
                ->assertViewHas('totalKendaraanJatuhTempo', 0)
                ->assertViewHas('pengajuan', fn (array $data) => $data['total_menunggu'] === 0);
        }
    }

    public function test_dashboard_kosong_tetap_tampil_dan_halaman_pengajuan_memuat_paginasi(): void
    {
        foreach (['master_admin' => ['/masteradmin', '/masteradmin/pengajuan'], 'admin' => ['/admin/dashboard', '/admin/pengajuan']] as $role => [$dashboard, $pengajuan]) {
            $pengguna = $this->buatPengguna($role);

            $this->actingAs($pengguna)->get($dashboard)->assertOk()->assertSee('Belum ada data aset.');
            $this->actingAs($pengguna)->get($pengajuan)
                ->assertOk()
                ->assertSee('const BARIS_PER_HALAMAN = 20;', false)
                ->assertSee('barisHalaman.map(buatBarisTabelHtml)', false);
        }
    }

    private function buatAset(Item $item, Cabang $cabang, string $kode, string $status, string $tanggal, int $harga): DetailAset
    {
        return DetailAset::create([
            'item_id' => $item->id,
            'kategori_id' => $item->kategori_id,
            'cabang_id' => $cabang->id,
            'kode_aset' => $kode,
            'merk' => '-',
            'nomor_seri' => '-',
            'harga_beli' => $harga,
            'tanggal_pengadaan' => $tanggal,
            'vendor_pengadaan' => '-',
            'Ruangan' => 'Garasi',
            'lokasi_saat_ini' => '-',
            'penanggung_jawab' => '-',
            'status_aset' => $status,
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
