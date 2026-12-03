<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminPengajuanController;
use App\Models\DataStok;
use App\Models\Role;
use App\Models\User;
use App\Services\DataStokExcelExportService;
use App\Services\LaporanDataStokExcelExportService;
use App\Services\LaporanDataStokService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DataStokHargaLaporanTest extends TestCase
{
    use RefreshDatabase;

    private DataStok $lakban;

    protected function setUp(): void
    {
        parent::setUp();

        AdminPengajuanController::pastikanTabelTersedia();
        $this->lakban = DataStok::create(['urutan' => 1, 'nama_barang' => 'Lakban', 'jumlah' => 100, 'harga' => 5000, 'satuan' => 'Roll']);
    }

    public function test_harga_stok_dapat_disimpan_diubah_dan_tampil_di_data_stok(): void
    {
        $this->actingAs($this->buatPengguna('master_admin'))
            ->postJson('/masteradmin/data-stok', ['nama_barang' => 'Kertas A4', 'jumlah' => 10, 'harga' => 45000])
            ->assertOk();

        $kertas = DataStok::where('nama_barang', 'Kertas A4')->firstOrFail();
        $this->assertSame(45000.0, $kertas->harga);

        $this->putJson('/masteradmin/data-stok/'.$kertas->id, ['nama_barang' => 'Kertas A4', 'jumlah' => 8])->assertOk();
        $this->assertSame(45000.0, $kertas->fresh()->harga);

        $this->putJson('/masteradmin/data-stok/'.$kertas->id, ['nama_barang' => 'Kertas A4', 'jumlah' => 8, 'harga' => 47500])->assertOk();
        $this->assertSame(47500.0, $kertas->fresh()->harga);

        $this->get('/masteradmin/data-stok')->assertOk()->assertSee('Harga Satuan')->assertSee('Rp 47.500');
        $this->actingAs($this->buatPengguna('admin'))->get('/admin/data-stok')->assertOk()->assertSee('Rp 47.500');
    }

    public function test_harga_permintaan_dikunci_saat_dicatat(): void
    {
        $this->actingAs($this->buatPengguna('master_admin'))
            ->postJson('/masteradmin/laporan-data-stok', [
                'pemohon' => 'Budi',
                'cabang' => 'Surabaya',
                'data_stok_id' => $this->lakban->id,
                'unit_jumlah' => 4,
                'tanggal_pengajuan' => '2026-11-02',
            ])
            ->assertOk();

        $this->postJson('/api/pengajuan', [
            'jenis' => 'permintaan',
            'data_stok_id' => $this->lakban->id,
            'unit_jumlah' => 2,
            'pemohon' => 'Sari',
            'tanggal_pengajuan' => '2026-11-03',
        ])->assertCreated();

        $this->lakban->update(['harga' => 9000]);

        $baris = app(LaporanDataStokService::class)->ambilDaftarPermintaan()->keyBy('pemohon');
        $this->assertSame([5000.0, 20000.0], [$baris['Budi']['harga_satuan'], $baris['Budi']['total_harga']]);
        $this->assertSame([5000.0, 10000.0], [$baris['Sari']['harga_satuan'], $baris['Sari']['total_harga']]);
    }

    public function test_total_harga_mengabaikan_ditolak_dan_mengikuti_filter_periode(): void
    {
        $this->buatPermintaan('A', '2026-11-02', 2, 'Disetujui');
        $this->buatPermintaan('B', '2026-11-10', 3, 'Menunggu');
        $this->buatPermintaan('C', '2026-11-30', 1, 'Disetujui', 7500);
        $this->buatPermintaan('D', '2026-11-03', 9, 'Ditolak');
        $this->buatPermintaan('E', '2026-10-31', 1, 'Disetujui');
        $this->buatPermintaan('F', '2025-11-05', 1, 'Disetujui');
        $this->actingAs($this->buatPengguna('master_admin'));

        $kasus = [
            'tahun=2026&bulan=11' => [32500.0, 17500.0],
            'tahun=2026&bulan=11&minggu=1' => [10000.0, 10000.0],
            'tahun=2026&bulan=11&minggu=2' => [15000.0, 0.0],
            'tahun=2026&bulan=11&minggu=5' => [7500.0, 7500.0],
            'tahun=2026&bulan=2&minggu=5' => [0.0, 0.0],
            'tahun=2025' => [5000.0, 5000.0],
            // pilihan periode mengalahkan isian tanggal manual
            'tahun=2026&bulan=10&dari=2026-11-01&sampai=2026-11-30' => [5000.0, 5000.0],
            '' => [42500.0, 27500.0],
        ];

        foreach ($kasus as $query => [$total, $disetujui]) {
            $ringkasan = $this->get('/masteradmin/laporan-data-stok?'.$query)->assertOk()->viewData('ringkasan');
            $this->assertSame([$total, $disetujui], [$ringkasan['total_harga'], $ringkasan['total_harga_disetujui']], $query);
        }
    }

    public function test_laporan_dan_pdf_menampilkan_harga_untuk_kedua_peran(): void
    {
        $this->buatPermintaan('A', '2026-11-02', 3, 'Disetujui');

        foreach (['master_admin' => '/masteradmin', 'admin' => '/admin'] as $role => $awalan) {
            $this->actingAs($this->buatPengguna($role))
                ->get($awalan.'/laporan-data-stok?tahun=2026&bulan=11')
                ->assertOk()
                ->assertSee('Total Harga')
                ->assertSee('Rp 15.000')
                ->assertSee('name="minggu"', false)
                ->assertSee('Bulan Lalu');

            $this->get($awalan.'/laporan-data-stok/export-pdf?tahun=2026&bulan=11')
                ->assertOk()
                ->assertSee('Harga Satuan')
                ->assertSee('Rp 15.000')
                ->assertSee('bulan=11', false);
        }
    }

    public function test_excel_memuat_kolom_harga_dan_total(): void
    {
        $this->buatPermintaan('A', '2026-11-02', 3, 'Disetujui');
        $this->buatPermintaan('B', '2026-11-02', 10, 'Ditolak');

        $layanan = app(LaporanDataStokService::class);
        $baris = $layanan->ambilDaftarPermintaan();
        $laporan = app(LaporanDataStokExcelExportService::class)->buatSpreadsheet($baris, $layanan->susunRingkasan($baris))->getActiveSheet();

        $this->assertSame('Total Harga', $laporan->getCell('K7')->getValue());
        $this->assertSame(15000.0, (float) $laporan->getCell('K10')->getCalculatedValue());

        $stok = app(DataStokExcelExportService::class)->buatSpreadsheet()->getActiveSheet();
        $this->assertSame('Harga Satuan', $stok->getCell('C7')->getValue());
        $this->assertSame(5000.0, (float) $stok->getCell('C8')->getValue());
        $this->assertSame(100, (int) $stok->getCell('D9')->getCalculatedValue());
    }

    public function test_web_tidak_error_saat_kolom_harga_belum_ada_di_database(): void
    {
        Schema::table('data_stoks', fn (Blueprint $table) => $table->dropColumn('harga'));
        $this->actingAs($this->buatPengguna('master_admin'));
        $alamat = '/masteradmin/data-stok/'.$this->lakban->id;

        $this->putJson($alamat, ['nama_barang' => 'Lakban', 'jumlah' => 90, 'harga' => 100000])
            ->assertStatus(422)
            ->assertJsonFragment(['success' => false]);
        $this->from('/masteradmin/data-stok')
            ->put($alamat, ['nama_barang' => 'Lakban', 'jumlah' => 90, 'harga' => 100000])
            ->assertRedirect('/masteradmin/data-stok')
            ->assertSessionHasErrors('harga');
        $this->assertSame(100, $this->lakban->fresh()->jumlah);

        $this->putJson($alamat, ['nama_barang' => 'Lakban', 'jumlah' => 90, 'harga' => ''])->assertOk();
        $this->postJson('/masteradmin/data-stok', ['nama_barang' => 'Rafia', 'jumlah' => 5])->assertOk();
        $this->assertSame(90, $this->lakban->fresh()->jumlah);

        $this->postJson('/masteradmin/laporan-data-stok', [
            'pemohon' => 'Budi', 'cabang' => 'Surabaya', 'data_stok_id' => $this->lakban->id,
            'unit_jumlah' => 2, 'tanggal_pengajuan' => '2026-11-02',
        ])->assertOk();

        foreach (['data-stok', 'data-stok/export-excel', 'laporan-data-stok', 'laporan-data-stok/export-excel', 'laporan-data-stok/export-pdf'] as $halaman) {
            $this->get('/masteradmin/'.$halaman)->assertOk();
        }

        // setelah kolom ditambahkan manual, harga langsung bisa disimpan
        DB::statement(DB::getDriverName() === 'mysql'
            ? 'ALTER TABLE `data_stoks` ADD `harga` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `nama_barang`'
            : 'ALTER TABLE data_stoks ADD harga DECIMAL(15,2) NOT NULL DEFAULT 0');
        $this->putJson($alamat, ['nama_barang' => 'Lakban', 'jumlah' => 90, 'harga' => 100000])->assertOk();
        $this->assertSame(100000.0, $this->lakban->fresh()->harga);
    }

    private function buatPermintaan(string $pemohon, string $tanggal, int $jumlah, string $status, float $nilaiEstimasi = 0): void
    {
        DB::table('pengajuan_asets')->insert([
            'nomor_pengajuan' => 'PRM-'.$pemohon,
            'jenis' => 'permintaan',
            'data_stok_id' => $this->lakban->id,
            'nama_aset' => 'Lakban',
            'pemohon' => $pemohon,
            'unit_jumlah' => $jumlah,
            'nilai_estimasi' => $nilaiEstimasi,
            'status' => $status,
            'tanggal_pengajuan' => $tanggal,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatPengguna(string $role): User
    {
        $peran = Role::firstOrCreate(['nama_role' => $role], ['deskripsi' => $role]);

        return User::factory()->create(['role' => $role, 'role_id' => $peran->id]);
    }
}
