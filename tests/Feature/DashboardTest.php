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

        foreach ([
            ['perpindahan', 'Menunggu'],
            ['servis', 'Menunggu'],
            ['lainnya_aset', 'Menunggu'],
            ['permintaan', 'Menunggu'],
            ['lainnya_stok', 'Menunggu'],
            ['peleburan', 'Disetujui'],
        ] as $i => [$jenis, $status]) {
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
                ->assertViewHas('pengajuan', fn (array $data) => $data['hari_ini'] === 6
                    && $data['total_menunggu'] === 5
                    && count($data['rincian']) === 6
                    && $data['rincian']['Pengajuan Perpindahan'] === 1
                    && $data['rincian']['Pengajuan Peleburan'] === 0
                    && $data['rincian']['Pengajuan Servis'] === 1
                    && $data['rincian']['Pengajuan Lainnya (Data Aset)'] === 1
                    && $data['rincian']['Pengajuan Permintaan (Data Stok)'] === 1
                    && $data['rincian']['Pengajuan Lainnya (Data Stok)'] === 1)
                ->assertViewHas('pengadaan', fn (array $data) => $data['total_barang'] === 2 && $data['total_nilai'] === 1200000.0 && $data['bulan'][2]['jumlah'] === 2)
                ->assertViewHas('aktivitas', fn (array $data) => $data['hari_ini'] >= 1)
                ->assertSee('Pengajuan Lainnya (Data Aset)')
                ->assertSee('Pengajuan Permintaan (Data Stok)')
                ->assertSee('Pengajuan Lainnya (Data Stok)')
                ->assertSee('?jenis=semua', false)
                ->assertSee('Lihat Semua')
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

    public function test_kategori_data_aset_murni_lima_kategori_sesuai_file_baru(): void
    {
        $katRt = Kategori::create(['nama_kategori' => 'Alat Rumah Tangga', 'kode_kategori' => 'E']);
        $katDekor = Kategori::create(['nama_kategori' => 'Dekorasi', 'kode_kategori' => 'G']);
        $katKantor = Kategori::create(['nama_kategori' => 'Alat Kantor', 'kode_kategori' => 'H']);
        $cabang = Cabang::create(['nama_cabang' => 'DMK Tower']);

        $apar = Item::create(['kategori_id' => $katRt->id, 'nama_aset' => 'APAR', 'awal_serial' => '-', 'urutan' => 15, 'warna_seri' => '#10b981']);
        $banner = Item::create(['kategori_id' => $katDekor->id, 'nama_aset' => 'BANNER', 'awal_serial' => '-', 'urutan' => 2, 'warna_seri' => '#10b981']);
        $keyBca = Item::create(['kategori_id' => $katKantor->id, 'nama_aset' => 'KEY BCA', 'awal_serial' => '-', 'urutan' => 2, 'warna_seri' => '#10b981']);

        $this->buatAset($apar, $cabang, 'E.15/25062023/418', 'Baik', '2023-06-25', 180000);
        $this->buatAset($banner, $cabang, 'G.02/25062023/419', 'Baik', '2023-06-25', 45000);
        $this->buatAset($keyBca, $cabang, 'H.02/25062023/483', 'Baik', '2023-06-25', 50000);

        $csvContent = implode("\n", [
            'Kode Aset,Nama Aset,Kategori,Cabang,Merk / Tipe,Harga Beli (IDR),Unit,Tgl Pengadaan,Status Aset,,,,Ruangan,No. Berita Acara (B.A)',
            ',,,,,,,,Baik,Rusak,,,,',
            ',,,,,,,,,Ringan,Sedang,Berat,,',
            'A.02/25/06/2023/001,BANGUNAN,TANAH DAN BANGUNAN,DMK Labohan Bajo,RUKO,100000000,1,2023-06-25,V,,,,Lantai 1,BA.001',
            'C.01/25/06/2023/002,CPU,ELEKTRONIK,DMK Solo,LENOVO,1800000,1,2023-06-25,V,,,,Ruang Admin,BA.002',
            'D.01/25/06/2023/003,MOBIL,KENDARAAN OPERASINAL,DMK Solo,SUZUKI APV,170000000,1,2023-06-25,V,,,,Garasi,BA.003',
            'E.15/25/06/2023/004,APAR,ALAT LOGISTIK,DMK Juanda,Yamato,180000,1,2023-06-25,V,,,,Tangga,BA.004',
            'G.02/25/06/2023/005,BANNER,FURNITURE,DMK Juanda,Lion Parcell,45000,1,2023-06-25,V,,,,VIP,BA.005',
            'H.02/25/06/2023/006,KEY BCA,ALAT LOGISTIK,DMK Juanda,KEY BCA,50000,1,2023-06-25,V,,,,HRD,BA.006',
        ]);

        $tmpCsv = storage_path('app/aset_new_' . uniqid() . '.csv');
        file_put_contents($tmpCsv, $csvContent);
        try {
            (new \App\Imports\AsetImport())->import($tmpCsv, 'csv');
        } finally {
            @unlink($tmpCsv);
        }

        $namaKategoriDb = Kategori::orderBy('kode_kategori')->pluck('nama_kategori', 'kode_kategori')->all();
        $this->assertSame([
            'A' => 'Tanah dan Bangunan',
            'B' => 'Furniture',
            'C' => 'Elektronik',
            'D' => 'Kendaraan Operasional',
            'F' => 'Alat Logistik',
        ], $namaKategoriDb);

        $this->assertDatabaseMissing('kategoris', ['nama_kategori' => 'Alat Rumah Tangga']);
        $this->assertDatabaseMissing('kategoris', ['nama_kategori' => 'Dekorasi']);
        $this->assertDatabaseMissing('kategoris', ['nama_kategori' => 'Alat Kantor']);

        $this->assertSame('Alat Logistik', $apar->fresh()->kategori->nama_kategori);
        $this->assertSame('Furniture', $banner->fresh()->kategori->nama_kategori);
        $this->assertSame('Alat Logistik', $keyBca->fresh()->kategori->nama_kategori);
    }

    public function test_revisi_mitra_kode_kategori_aset_berjalan_sewa_bangunan_dan_restok_satuan_terbesar(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        \App\Http\Controllers\PembayaranSewaBangunanController::pastikanTabelTersedia();
        DataStok::pastikanKolomBatasRestok();

        $katBangunan = Kategori::create(['nama_kategori' => 'Tanah dan Bangunan', 'kode_kategori' => 'A']);
        $katFurn = Kategori::create(['nama_kategori' => 'Furniture', 'kode_kategori' => 'B']);
        $katElek = Kategori::create(['nama_kategori' => 'Elektronik', 'kode_kategori' => 'C']);
        $katKend = Kategori::create(['nama_kategori' => 'Kendaraan Operasional', 'kode_kategori' => 'D']);
        $katLog = Kategori::create(['nama_kategori' => 'Alat Logistik', 'kode_kategori' => 'F']);
        $cabang = Cabang::create(['nama_cabang' => 'Perak']);

        $itemAc = Item::create(['kategori_id' => $katFurn->id, 'nama_aset' => 'AC', 'awal_serial' => '-', 'urutan' => 31, 'warna_seri' => '#10b981']);
        $itemPalet = Item::create(['kategori_id' => $katLog->id, 'nama_aset' => 'PALET KAYU', 'awal_serial' => '-', 'urutan' => 4, 'warna_seri' => '#10b981']);
        $itemMotor = Item::create(['kategori_id' => $katKend->id, 'nama_aset' => 'MOTOR', 'awal_serial' => '-', 'urutan' => 2, 'warna_seri' => '#10b981']);
        $itemBangunan = Item::create(['kategori_id' => $katBangunan->id, 'nama_aset' => 'BANGUNAN', 'awal_serial' => '-', 'urutan' => 2, 'warna_seri' => '#10b981']);

        $asetAc = $this->buatAset($itemAc, $cabang, 'B.31/25062023/1', 'Baik', '2023-06-25', 3000000);
        $asetAc->update(['status_berjalan' => 'Aset Berjalan']);
        $asetPalet = $this->buatAset($itemPalet, $cabang, 'F.04/25062023/475', 'Baik', '2023-06-25', 15000);
        $asetMotor = $this->buatAset($itemMotor, $cabang, 'D.02/25062023/10', 'Baik', '2023-06-25', 18000000);
        $asetMotor->update(['status_berjalan' => 'Aset Tidak Berjalan']);
        $asetBangunan = $this->buatAset($itemBangunan, $cabang, 'A.02/25062023/002', 'Baik', '2023-06-25', 150000000);

        $katLog->update(['kode_kategori' => 'E']);
        Kategori::sinkronkanAwalanKodeAset($katLog->id, 'E', 'F');
        Kategori::selaraskanKategoriMurni(true);
        DetailAset::selaraskanTipeBerjalanDatabase(true);

        $this->assertSame($katElek->id, $asetAc->fresh()->kategori_id);
        $this->assertSame('C.31/25062023/1', $asetAc->fresh()->kode_aset);
        $this->assertSame('E.04/25062023/475', $asetPalet->fresh()->kode_aset);
        $this->assertSame('Aset Tidak Berjalan', $asetAc->fresh()->status_berjalan);
        $this->assertSame('Aset Berjalan', $asetMotor->fresh()->status_berjalan);

        $master = $this->buatPengguna('master_admin');
        $this->actingAs($master)
            ->postJson(route('pembayaran_sewa_bangunan.simpan', ['asetId' => $asetBangunan->aset_id]), [
                'jenis_sewa' => 'Kontrak',
                'kontrak_tahunan_terakhir' => '2025-12-20',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('item.jenis_sewa', 'Kontrak')
            ->assertJsonPath('item.kontrak_tahunan_selanjutnya', '2026-12-20');

        DataStok::create(['urutan' => 1, 'nama_barang' => 'Lakban Dmk', 'jumlah' => 54, 'satuan' => 'Roll']);
        DataStok::create(['urutan' => 2, 'nama_barang' => 'Lakban Merah', 'jumlah' => 72, 'satuan' => 'Roll']);
        DataStok::create(['urutan' => 3, 'nama_barang' => 'Lakban Biru', 'jumlah' => 73, 'satuan' => 'Roll']);

        $this->actingAs($master)->get('/masteradmin')
            ->assertOk()
            ->assertSee('Total Aset')
            ->assertDontSee('Total Aset Fisik')
            ->assertSee('Menunggu ACC')
            ->assertSee('Pengajuan Masuk Hari Ini')
            ->assertViewHas('totalSewaBangunanJatuhTempo', 1)
            ->assertSee('Sewa Bangunan')
            ->assertSee('Lakban Dmk (Sisa 54 Roll)')
            ->assertSee('Lakban Merah (Sisa 72 Roll)')
            ->assertDontSee('Lakban Biru');

        // Ubah status bangunan ke Milik Pribadi -> tidak lagi masuk daftar jatuh tempo
        $this->actingAs($master)
            ->postJson(route('pembayaran_sewa_bangunan.simpan', ['asetId' => $asetBangunan->aset_id]), [
                'jenis_sewa' => 'Milik Pribadi',
            ])
            ->assertOk()
            ->assertJsonPath('item.jenis_sewa', 'Milik Pribadi');

        $this->actingAs($master)->get('/masteradmin')
            ->assertOk()
            ->assertViewHas('totalSewaBangunanJatuhTempo', 0);

        // Pengajuan Data Stok multi-item sekaligus (Web)
        $stok1 = DataStok::where('nama_barang', 'Lakban Dmk')->first();
        $stok2 = DataStok::where('nama_barang', 'Lakban Merah')->first();
        $this->actingAs($master)
            ->post(route('laporan_data_stok.store'), [
                'pemohon' => 'Budi',
                'cabang' => 'Perak',
                'tanggal_pengajuan' => '2026-12-08',
                'status' => 'Disetujui',
                'items' => [
                    ['data_stok_id' => $stok1->id, 'nama_barang' => 'Lakban Dmk', 'unit_jumlah' => 4, 'satuan' => 'Roll'],
                    ['data_stok_id' => $stok2->id, 'nama_barang' => 'Lakban Merah', 'unit_jumlah' => 2, 'satuan' => 'Roll'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(50, (int) $stok1->fresh()->jumlah);
        $this->assertSame(70, (int) $stok2->fresh()->jumlah);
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
