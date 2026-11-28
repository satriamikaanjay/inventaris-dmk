<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminPengajuanController;
use App\Http\Controllers\DeveloperController;
    use App\Http\Controllers\AdminDashboardController;
    use App\Http\Controllers\AdminAsetController;
    use App\Http\Controllers\AdminBarcodeController;
    use App\Http\Controllers\AdminKategoriController;
    use App\Http\Controllers\AdminCabangController;
    use App\Http\Controllers\AdminNotifikasiController;
    use App\Http\Controllers\AdminRiwayatController;
    use App\Http\Controllers\AdminLokasiController;
    use App\Http\Controllers\AdminAuthController;
    use App\Http\Controllers\AdminDivisiController;
    use App\Http\Controllers\AdminJabatanController;
    use App\Http\Controllers\AdminLaporanController;
    use App\Http\Controllers\AuthController;
    use App\Http\Controllers\ItemController;
    use App\Http\Controllers\KategoriController;
    use App\Http\Controllers\CabangController;
    use App\Http\Controllers\StatusAsetController;
    use App\Http\Controllers\KelolaAkunController;
    use App\Http\Controllers\NotifikasiController;
    use App\Http\Controllers\TrackingPengadaanController;
use App\Http\Controllers\PembayaranKendaraanController;
    use App\Http\Controllers\DataStokController;
    use App\Http\Controllers\LaporanDataStokController;
    use App\Http\Controllers\LiveSyncController;

    Route::get('/cek-sesi', fn () => response()->json(['aktif' => \Illuminate\Support\Facades\Auth::check()], \Illuminate\Support\Facades\Auth::check() ? 200 : 401))->name('cek_sesi');
    Route::middleware(['auth'])->get('/_live-sync/version', [LiveSyncController::class, 'version'])->name('live_sync.version');

    Route::get('/', [AuthController::class, 'index'])->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('login.attempt')
        ->name('login.proses');

    Route::get('/masteradmin', function () {
        $totalPengguna  = \App\Models\User::count();
        $jmlMasterAdmin = \App\Models\User::where('role', 'master_admin')->orWhere('role', 'Master Admin')->count();
        $jmlAdmin       = \App\Models\User::where('role', 'admin')->orWhere('role', 'Admin')->count();
        $jmlUser        = \App\Models\User::where('role', 'user')->orWhere('role', 'User')->count();

        $totalAset     = \App\Models\DetailAset::count();
        $asetPerCabang = \App\Models\DetailAset::with('cabang')
                            ->select('cabang_id', DB::raw('count(*) as total'))
                            ->groupBy('cabang_id')
                            ->get();

        $totalCabang = \App\Models\Cabang::count();

        $statusRusak = ['Perbaikan', 'Rusak Ringan', 'Rusak Sedang', 'Rusak Berat', 'Rusak Parah'];
        $totalMendekatiServis = \App\Models\DetailAset::whereIn('status_aset', $statusRusak)->count();

        $rawDetailServis = \App\Models\DetailAset::with(['cabang', 'item'])->whereIn('status_aset', $statusRusak)->get();

        $servisDetail = [];
        foreach($rawDetailServis as $aset) {
            $namaCabang = $aset->cabang->nama_cabang ?? 'Tanpa Cabang';
            if(!isset($servisDetail[$namaCabang])) {
                $servisDetail[$namaCabang] = [];
            }
            $namaItem = $aset->item->nama_aset ?? 'Aset Tdk Diketahui';
            $servisDetail[$namaCabang][] = $namaItem . ' (' . ($aset->kode_aset ?? '-') . ') - ' . $aset->status_aset;
        }

        $totalKategori   = \App\Models\Kategori::count();
        $totalMasterAset = \App\Models\Item::count();

        return view('masteradmin.dashboard', compact(
            'totalPengguna', 'jmlMasterAdmin', 'jmlAdmin', 'jmlUser',
            'totalAset', 'asetPerCabang',
            'totalCabang',
            'totalMendekatiServis', 'servisDetail',
            'totalKategori', 'totalMasterAset'
        ));
    })->middleware(['auth', 'role:master_admin'])->name('masteradmin.dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->middleware(['auth', 'role:master_admin'])->name('notifikasi.index');

    Route::get('/barcode-aset', [\App\Http\Controllers\ItemController::class, 'barcodeIndex'])->middleware(['auth', 'role:master_admin'])->name('barcode_aset.index');

    Route::get('/kategori-aset', function (Illuminate\Http\Request $request) {

        $kategoris = \App\Models\Kategori::paginate(10, ['*'], 'kategori_page')->withQueryString();

        $queryItem = \App\Models\Item::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $queryItem->where('nama_aset', 'like', "%{$search}%")
                    ->orWhere('awal_serial', 'like', "%{$search}%")
                    ->orWhereHas('kategori', function($q) use ($search) {
                        $q->where('nama_kategori', 'like', "%{$search}%");
                    });
        }

        $items = $queryItem->paginate(10, ['*'], 'item_page')->withQueryString();

        $statuses = \App\Models\StatusAset::all();

        return view('masteradmin.kategori', compact('kategoris', 'items', 'statuses'));
    })->middleware(['auth', 'role:master_admin'])->name('kategori_aset.index');

    Route::middleware(['auth', 'role:master_admin'])->group(function () {
        Route::get('/cabang', [CabangController::class, 'index'])->name('cabang.index');
        Route::post('/cabang', [CabangController::class, 'store'])->name('cabang.store');
        Route::put('/cabang/{id}', [CabangController::class, 'update'])->name('cabang.update');
        Route::delete('/cabang/{id}', [CabangController::class, 'destroy'])->name('cabang.destroy');
    });

    Route::middleware(['auth', 'role:master_admin'])->group(function () {
        Route::get('/kelola-akun', [KelolaAkunController::class, 'index'])->name('kelola_akun.index');
        Route::post('/kelola-akun', [KelolaAkunController::class, 'store'])->name('kelola_akun.store');
        Route::put('/kelola-akun/{id}', [KelolaAkunController::class, 'update'])->name('kelola_akun.update');
        Route::delete('/kelola-akun/{id}', [KelolaAkunController::class, 'destroy'])->name('kelola_akun.destroy');
    });

    Route::match(['get', 'post'], '/roles', function () {
        return view('masteradmin.roles');
    })->middleware(['auth', 'role:master_admin'])->name('roles.index');

    Route::get('/laporan', function () {
        return view('masteradmin.laporan');
    })->middleware(['auth', 'role:master_admin'])->name('laporan.index');

    Route::get('/riwayat-aktivitas', [App\Http\Controllers\RiwayatController::class, 'index'])->middleware(['auth', 'role:master_admin'])->name('riwayat_aktivitas.index');
    Route::delete('/riwayat-aktivitas/clear', [App\Http\Controllers\RiwayatController::class, 'clear'])->middleware(['auth', 'role:master_admin'])->name('riwayat_aktivitas.clear');

    // [KUIZ-MIDDLEWARE] Route Group Master Admin: dilindungi 2 middleware -> 'auth' (wajib login) & 'role:master_admin' (RoleMiddleware khusus Master Admin)
    Route::middleware(['auth', 'role:master_admin'])->prefix('masteradmin')->group(function () {
        Route::get('/data-aset', [ItemController::class, 'index'])->name('aset.index');
        Route::get('/data-aset/export-cabang', [ItemController::class, 'ambilCabangExport'])->name('aset.export.cabang');
        Route::get('/data-aset/export-excel', [ItemController::class, 'exportExcel'])->name('aset.export.excel');
        Route::get('/data-stok', [DataStokController::class, 'index'])->name('stok.index');
        Route::get('/data-stok/export-excel', [DataStokController::class, 'exportExcel'])->name('stok.export.excel');
        Route::post('/data-stok', [DataStokController::class, 'store'])->name('stok.store');
        Route::put('/data-stok/{id}', [DataStokController::class, 'update'])->name('stok.update');
        Route::delete('/data-stok/bulk-delete', [DataStokController::class, 'bulkDelete'])->name('stok.bulkDelete');
        Route::delete('/data-stok/{id}', [DataStokController::class, 'destroy'])->name('stok.destroy');
        // [KUIZ-PDF] Route Tracking Pengadaan Master Admin (cetak PDF lewat query ?cetak_pdf=1 di TrackingPengadaanController)
        Route::get('/tracking-pengadaan', [TrackingPengadaanController::class, 'index'])->name('tracking_pengadaan.index');
        Route::get('/pembayaran-kendaraan', [PembayaranKendaraanController::class, 'index'])->name('pembayaran_kendaraan.index');
        Route::get('/pembayaran-kendaraan/export-excel', [PembayaranKendaraanController::class, 'exportExcel'])->name('pembayaran_kendaraan.export.excel');
        // [KUIZ-PDF] Route Ekspor PDF Pembayaran Kendaraan (Master Admin) -> PembayaranKendaraanController@exportPdf
        Route::get('/pembayaran-kendaraan/export-pdf', [PembayaranKendaraanController::class, 'exportPdf'])->name('pembayaran_kendaraan.export.pdf');
        Route::post('/pembayaran-kendaraan/{asetId}', [PembayaranKendaraanController::class, 'simpan'])->name('pembayaran_kendaraan.simpan');
        Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('masteradmin.pengajuan.index');
        Route::post('/pengajuan/{id}/status', [AdminPengajuanController::class, 'updateStatus'])->name('masteradmin.pengajuan.status');
        Route::post('/pengajuan/{id}/harga', [AdminPengajuanController::class, 'updateHarga'])->name('masteradmin.pengajuan.harga');
        Route::get('/pengajuan/lampiran/{filename}', [AdminPengajuanController::class, 'viewLampiran'])->name('masteradmin.pengajuan.lampiran');
        Route::get('/laporan-data-stok', [LaporanDataStokController::class, 'index'])->name('laporan_stok.index');
        Route::get('/laporan-data-stok/export-excel', [LaporanDataStokController::class, 'exportExcel'])->name('laporan_stok.export.excel');
        // [KUIZ-PDF] Route Ekspor PDF Laporan Data Stok (Master Admin) -> LaporanDataStokController@exportPdf
        Route::get('/laporan-data-stok/export-pdf', [LaporanDataStokController::class, 'exportPdf'])->name('laporan_stok.export.pdf');
        Route::post('/laporan-data-stok', [LaporanDataStokController::class, 'store'])->name('laporan_stok.store');
        Route::post('/laporan-data-stok/{id}/status', [LaporanDataStokController::class, 'updateStatus'])->name('laporan_stok.status');
        Route::delete('/data-aset/bulk-delete', [ItemController::class, 'bulkDelete'])->name('detailaset.bulkDelete');
        Route::get('/view-lampiran/{filename}', [\App\Http\Controllers\ItemController::class, 'viewLampiran']);
        Route::get('/download-lampiran/{filename}', [\App\Http\Controllers\ItemController::class, 'downloadLampiran']);
        Route::get('/view-foto-barang/{filename}', [\App\Http\Controllers\ItemController::class, 'viewFotoBarang'])->name('aset.foto.view');
        Route::get('/download-foto-barang/{filename}', [\App\Http\Controllers\ItemController::class, 'downloadFotoBarang'])->name('aset.foto.download');

        // [KUIZ-QR] Route AJAX Generate QR Single, Preview SVG, & Generate QR Massal (Master Admin) -> ItemController
        Route::post('/generate-qr/{id}', [\App\Http\Controllers\ItemController::class, 'generateAndSaveQr'])
            ->withoutMiddleware('role:master_admin')
            ->middleware('role:admin,master_admin')
            ->name('masteradmin.generate-qr');
        Route::get('/barcode-c39/{id}', [\App\Http\Controllers\ItemController::class, 'barcodeC39Html'])
            ->withoutMiddleware('role:master_admin')
            ->middleware('role:admin,master_admin')
            ->name('masteradmin.barcode.c39');

        Route::post('/generate-qr-all', [\App\Http\Controllers\ItemController::class, 'generateSemuaQr'])
            ->withoutMiddleware('role:master_admin')
            ->middleware('role:admin,master_admin')
            ->name('masteradmin.generate-qr-all');

        Route::post('/kategori/store', [KategoriController::class, 'store'])->name('kategori.store');
        Route::put('/kategori/{id}', [KategoriController::class, 'update']);
        Route::delete('/kategori/{id}', [KategoriController::class, 'destroy']);

        Route::post('/data-aset/store', [ItemController::class, 'storeDetail'])->name('detailaset.store');

        Route::put('/data-aset/{id}', [ItemController::class, 'updateDetail'])->name('detailaset.update');
        Route::delete('/data-aset/{id}', [ItemController::class, 'destroyDetail'])->name('detailaset.destroy');

        Route::resource('items', ItemController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware(['auth', 'role:master_admin'])->group(function () {
        Route::post('/masteradmin/status-aset', [StatusAsetController::class, 'store'])->name('status-aset.store');
        Route::put('/masteradmin/status-aset/{id}', [StatusAsetController::class, 'update']);
        Route::delete('/masteradmin/status-aset/{id}', [StatusAsetController::class, 'destroy']);
        // [KUIZ-IMPORT] Route POST unggah file Excel/CSV & GET unduh template import Data Aset (Master Admin) -> ItemController
        Route::post('/masteradmin/data-aset/import', [\App\Http\Controllers\ItemController::class, 'importExcel'])->name('aset.import');
        Route::get('/masteradmin/data-aset/template-import/{format?}', [\App\Http\Controllers\ItemController::class, 'downloadTemplateImport'])->name('aset.import.template');
    });

    Route::get('/', [AuthController::class, 'index'])->name('login');
    Route::get('/login', [AuthController::class, 'index'])->name('login.page');
    // [KUIZ-MIDDLEWARE] Route proses login dilindungi LoginAttemptMiddleware ('login.attempt'): cek honeypot, SQLi, Turnstile, & 3x gagal login
    Route::post('/login/proses', [AuthController::class, 'login'])
        ->middleware('login.attempt')
        ->name('login.proses');

    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::get('/admin-dashboard', [AdminDashboardController::class, 'index'])->middleware(['auth', 'role:admin'])->name('admin.dashboard');

    // [KUIZ-MIDDLEWARE] Route Group Admin: dilindungi 'auth' & 'role:admin' (Master Admin tidak boleh masuk, begitu pula sebaliknya)
    Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {

        Route::get('/', [AdminDashboardController::class, 'index']);
        Route::get('/dashboard', [AdminDashboardController::class, 'index']);

        Route::get('/data-aset', [AdminAsetController::class, 'index'])->name('admin.aset.index');
        Route::get('/data-aset/export-cabang', [AdminAsetController::class, 'ambilCabangExport'])->name('admin.aset.export.cabang');
        Route::get('/data-aset/export-excel', [AdminAsetController::class, 'exportExcel'])->name('admin.aset.export.excel');
        Route::get('/data-stok', [DataStokController::class, 'index'])->name('admin.stok.index');
        Route::get('/data-stok/export-excel', [DataStokController::class, 'exportExcel'])->name('admin.stok.export.excel');
        Route::post('/data-stok', [DataStokController::class, 'store'])->name('admin.stok.store');
        Route::put('/data-stok/{id}', [DataStokController::class, 'update'])->name('admin.stok.update');
        Route::delete('/data-stok/bulk-delete', [DataStokController::class, 'bulkDelete'])->name('admin.stok.bulkDelete');
        Route::delete('/data-stok/{id}', [DataStokController::class, 'destroy'])->name('admin.stok.destroy');
        Route::delete('/data-aset/bulk-delete', [AdminAsetController::class, 'bulkDelete'])->name('admin.detailaset.bulkDelete');
        Route::post('/data-aset', [AdminAsetController::class, 'store'])->name('admin.detailaset.store');
        Route::put('/data-aset/{id}', [AdminAsetController::class, 'update'])->name('admin.detailaset.update');
        Route::delete('/data-aset/{id}', [AdminAsetController::class, 'destroy'])->name('admin.detailaset.destroy');
        // [KUIZ-IMPORT] Route Import Data Aset & Unduh Template (Admin) -> AdminAsetController (cek permission 'create' dulu baru delegasi ke ItemController)
        Route::post('/import-aset', [AdminAsetController::class, 'importExcel'])->name('admin.aset.import');
        Route::get('/import-aset/template/{format?}', [AdminAsetController::class, 'downloadTemplateImport'])->name('admin.aset.import.template');
        Route::get('/view-lampiran/{filename}', [AdminAsetController::class, 'viewLampiran']);
        Route::get('/download-lampiran/{filename}', [AdminAsetController::class, 'downloadLampiran']);
        Route::get('/view-foto-barang/{filename}', [AdminAsetController::class, 'viewFotoBarang'])->name('admin.aset.foto.view');
        Route::get('/download-foto-barang/{filename}', [AdminAsetController::class, 'downloadFotoBarang'])->name('admin.aset.foto.download');

        // [KUIZ-QR] Route Halaman Barcode & Endpoint Generate QR (Admin) -> AdminBarcodeController
        Route::get('/barcode-aset', [AdminBarcodeController::class, 'index'])->name('admin.barcode.index');
        Route::get('/tracking-pengadaan', [TrackingPengadaanController::class, 'index'])->name('admin.tracking_pengadaan.index');
        Route::get('/pembayaran-kendaraan', [PembayaranKendaraanController::class, 'index'])->name('admin.pembayaran_kendaraan.index');
        Route::get('/pembayaran-kendaraan/export-excel', [PembayaranKendaraanController::class, 'exportExcel'])->name('admin.pembayaran_kendaraan.export.excel');
        // [KUIZ-PDF] Route Ekspor PDF Pembayaran Kendaraan (Admin) -> PembayaranKendaraanController@exportPdf
        Route::get('/pembayaran-kendaraan/export-pdf', [PembayaranKendaraanController::class, 'exportPdf'])->name('admin.pembayaran_kendaraan.export.pdf');
        Route::post('/pembayaran-kendaraan/{asetId}', [PembayaranKendaraanController::class, 'simpan'])->name('admin.pembayaran_kendaraan.simpan');
        Route::post('/generate-qr/{id}', [AdminBarcodeController::class, 'generateSingleQr'])
            ->withoutMiddleware('role:admin')
            ->middleware('role:admin,master_admin')
            ->name('admin.generate-qr');
        Route::get('/barcode-c39/{id}', [AdminBarcodeController::class, 'barcodeC39Html'])
            ->withoutMiddleware('role:admin')
            ->middleware('role:admin,master_admin')
            ->name('admin.barcode.c39');
        Route::post('/generate-qr-all', [AdminBarcodeController::class, 'generateAllQr'])
            ->withoutMiddleware('role:admin')
            ->middleware('role:admin,master_admin')
            ->name('admin.generate-qr-all');

        Route::get('/master-kategori-aset', [AdminKategoriController::class, 'index'])->name('admin.kategori.index');
        Route::post('/kategori', [AdminKategoriController::class, 'storeKategori'])->name('admin.kategori.store');
        Route::put('/kategori/{id}', [AdminKategoriController::class, 'updateKategori'])->name('admin.kategori.update');
        Route::delete('/kategori/{id}', [AdminKategoriController::class, 'destroyKategori'])->name('admin.kategori.destroy');

        Route::post('/items', [AdminKategoriController::class, 'storeItem'])->name('admin.items.store');
        Route::put('/items/{id}', [AdminKategoriController::class, 'updateItem'])->name('admin.items.update');
        Route::delete('/items/{id}', [AdminKategoriController::class, 'destroyItem'])->name('admin.items.destroy');

        Route::post('/status-aset', [AdminKategoriController::class, 'storeStatusAset'])->name('admin.status-aset.store');
        Route::put('/status-aset/{id}', [AdminKategoriController::class, 'updateStatusAset'])->name('admin.status-aset.update');
        Route::delete('/status-aset/{id}', [AdminKategoriController::class, 'destroyStatusAset'])->name('admin.status-aset.destroy');

        Route::get('/master-cabang', [AdminCabangController::class, 'index'])->name('admin.cabang.index');
        Route::post('/cabang', [AdminCabangController::class, 'store'])->name('admin.cabang.store');
        Route::put('/cabang/{id}', [AdminCabangController::class, 'update'])->name('admin.cabang.update');
        Route::delete('/cabang/{id}', [AdminCabangController::class, 'destroy'])->name('admin.cabang.destroy');

        Route::get('/notifikasi', [AdminNotifikasiController::class, 'index'])->name('admin.notifikasi.index');

        Route::get('/riwayat-aktivitas', [AdminRiwayatController::class, 'index'])->name('admin.riwayat_aktivitas.index');
        Route::delete('/riwayat-aktivitas/clear', [AdminRiwayatController::class, 'clear'])->name('admin.riwayat_aktivitas.clear');

        Route::get('/master-lokasi', [AdminLokasiController::class, 'index'])->name('lokasi.index');
        Route::post('/master-lokasi', [AdminLokasiController::class, 'store'])->name('lokasi.store');
        Route::put('/master-lokasi/{id}', [AdminLokasiController::class, 'update'])->name('lokasi.update');
        Route::delete('/master-lokasi/{id}', [AdminLokasiController::class, 'destroy'])->name('lokasi.destroy');

        Route::get('/divisi', [AdminDivisiController::class, 'index'])->name('divisi.index');
        Route::get('/jabatan', [AdminJabatanController::class, 'index'])->name('jabatan.index');
        Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('admin.laporan.index');
        Route::get('/laporan-data-stok', [LaporanDataStokController::class, 'index'])->name('admin.laporan_stok.index');
        Route::get('/laporan-data-stok/export-excel', [LaporanDataStokController::class, 'exportExcel'])->name('admin.laporan_stok.export.excel');
        // [KUIZ-PDF] Route Ekspor PDF Laporan Data Stok (Admin) -> LaporanDataStokController@exportPdf
        Route::get('/laporan-data-stok/export-pdf', [LaporanDataStokController::class, 'exportPdf'])->name('admin.laporan_stok.export.pdf');
        Route::post('/laporan-data-stok', [LaporanDataStokController::class, 'store'])->name('admin.laporan_stok.store');
        Route::post('/laporan-data-stok/{id}/status', [LaporanDataStokController::class, 'updateStatus'])->name('admin.laporan_stok.status');

        Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('admin.pengajuan.index');
        Route::post('/pengajuan/{id}/status', [AdminPengajuanController::class, 'updateStatus'])->name('admin.pengajuan.status');
        Route::post('/pengajuan/{id}/harga', [AdminPengajuanController::class, 'updateHarga'])->name('admin.pengajuan.harga');
        Route::get('/pengajuan/lampiran/{filename}', [AdminPengajuanController::class, 'viewLampiran'])->name('admin.pengajuan.lampiran');
    });
    Route::middleware(['auth', 'role:admin,master_admin'])->get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan.index');
    Route::middleware(['auth', 'role:admin,master_admin'])->post('/pengajuan/{id}/status', [AdminPengajuanController::class, 'updateStatus'])->name('pengajuan.status');
    Route::middleware(['auth', 'role:admin,master_admin'])->post('/pengajuan/{id}/harga', [AdminPengajuanController::class, 'updateHarga'])->name('pengajuan.harga');
    Route::middleware(['auth', 'role:admin,master_admin'])->get('/pengajuan/lampiran/{filename}', [AdminPengajuanController::class, 'viewLampiran'])->name('pengajuan.lampiran');

    Route::get('/dev-console/login', [DeveloperController::class, 'showLogin'])->name('developer.login');
    Route::post('/dev-console/login', [DeveloperController::class, 'login'])->middleware('throttle:15,1')->name('developer.login.proses');
    Route::middleware(['auth', 'role:developer', 'throttle:240,1'])->prefix('dev-console')->group(function () {
        Route::get('/', [DeveloperController::class, 'index'])->name('developer.dashboard');
        Route::get('/aktivitas-akun', [DeveloperController::class, 'aktivitasAkun'])->name('developer.aktivitas');
        Route::get('/struktur-folder', [DeveloperController::class, 'strukturFolder'])->name('developer.struktur');
        Route::get('/struktur-folder/tree', [DeveloperController::class, 'strukturTree'])->name('developer.struktur.tree');
        Route::get('/struktur-folder/file', [DeveloperController::class, 'strukturFile'])->name('developer.struktur.file');
        Route::post('/struktur-folder/baseline', [DeveloperController::class, 'simpanBaselineFolder'])->name('developer.struktur.baseline');
        Route::post('/kunci-web', [DeveloperController::class, 'toggleKunciWeb'])->name('developer.kunci_web');
        Route::post('/reset-master-password', [DeveloperController::class, 'resetMasterPassword'])->name('developer.reset_master_password');
        Route::post('/buka-blokir-ip', [DeveloperController::class, 'unblockIp'])->name('developer.unblock_ip');
        Route::post('/buka-semua-blokir', [DeveloperController::class, 'unblockAllIps'])->name('developer.unblock_all_ips');
        Route::post('/logout', [DeveloperController::class, 'logout'])->name('developer.logout');
    });
