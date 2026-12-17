@php
    $__cekRolePengajuan = \Illuminate\Support\Facades\Auth::check()
        ? strtolower(str_replace(' ', '_', trim((string) (\Illuminate\Support\Facades\Auth::user()->role ?? ''))))
        : '';

    if ($__cekRolePengajuan === 'master_admin' || $__cekRolePengajuan === 'masteradmin') {
        $targetMasterUrl = \Illuminate\Support\Facades\Route::has('masteradmin.pengajuan.index')
            ? route('masteradmin.pengajuan.index', request()->query())
            : url('/masteradmin/pengajuan');
        header('Location: ' . $targetMasterUrl);
        exit;
    }

    session(['active_sidebar_panel' => 'admin']);

    \App\Http\Controllers\AdminPengajuanController::pastikanTabelTersedia();

    if (!isset($pengajuanList)) {
        try {
            $pengajuanList = \Illuminate\Support\Facades\Schema::hasTable('pengajuan_asets')
                ? \Illuminate\Support\Facades\DB::table('pengajuan_asets')->orderByDesc('id')->get()
                : collect();
        } catch (\Throwable $e) {
            $pengajuanList = collect();
        }
    }

    $semuaItemFormatted = $pengajuanList->map(function ($r) {
        return \App\Http\Controllers\AdminPengajuanController::formatRowUntukWeb($r);
    })->values();

    if (!isset($asetTidakTerpakaiList)) {
        $asetTidakTerpakaiList = \App\Http\Controllers\AdminPengajuanController::ambilDaftarAsetTidakTerpakai();
    }

    $rolesStoragePath = storage_path('app/roles_permissions.json');
    $izinPengajuan = [
        'pengajuan'              => true,
        'pengajuan_perpindahan'  => true,
        'pengajuan_peleburan'    => true,
        'pengajuan_servis'       => true,
        'pengajuan_lainnya_aset' => true,
        'pengajuan_permintaan'   => true,
        'pengajuan_lainnya_stok' => true,
    ];

    $roleUserSaatIni = 'admin';
    if (\Illuminate\Support\Facades\Auth::check()) {
        $rawRole = strtolower(str_replace(' ', '_', trim((string) (\Illuminate\Support\Facades\Auth::user()->role ?? 'admin'))));
        if ($rawRole !== '' && $rawRole !== 'master_admin' && $rawRole !== 'masteradmin') {
            $roleUserSaatIni = $rawRole;
        }
    }

    if (is_file($rolesStoragePath)) {
        $decodedPerms = json_decode((string) file_get_contents($rolesStoragePath), true);
        if (is_array($decodedPerms)) {
            $roleTargetData = $decodedPerms['roles'][$roleUserSaatIni] ?? ($decodedPerms['roles']['admin'] ?? null);
            if (is_array($roleTargetData) && isset($roleTargetData['permissions']) && is_array($roleTargetData['permissions'])) {
                foreach ($izinPengajuan as $kPerm => $defVal) {
                    if (isset($roleTargetData['permissions'][$kPerm])) {
                        $izinPengajuan[$kPerm] = !empty($roleTargetData['permissions'][$kPerm]['view']);
                    }
                }
            }
        }
    }

    $daftarJenisAset = ['lainnya_aset', 'perpindahan', 'peleburan', 'servis'];
    $daftarJenisStok = ['permintaan', 'lainnya_stok'];
    $daftarJenisValid = array_merge($daftarJenisAset, $daftarJenisStok);
    $adaQueryJenisEksplisit = request()->has('jenis') || request()->has('pengajuan');
    $rawJenisQuery = (string) request()->query('jenis', request()->query('pengajuan', 'lainnya_aset'));
    if (strtolower(trim($rawJenisQuery)) === 'semua') {
        $jenisAktif = 'semua';
    } else {
        $jenisAktif = \App\Http\Controllers\AdminPengajuanController::normalisasiJenisUntukWeb($rawJenisQuery);
        if (!in_array($jenisAktif, $daftarJenisValid, true)) {
            $jenisAktif = 'lainnya_aset';
        }
    }

    if (!$adaQueryJenisEksplisit && $jenisAktif !== 'semua' && empty($izinPengajuan['pengajuan_' . $jenisAktif])) {
        foreach ($daftarJenisValid as $jKandidat) {
            if (!empty($izinPengajuan['pengajuan_' . $jKandidat])) {
                $jenisAktif = $jKandidat;
                break;
            }
        }
    }

    $semuaSubTertutup = empty($izinPengajuan['pengajuan_lainnya_aset'])
        && empty($izinPengajuan['pengajuan_perpindahan'])
        && empty($izinPengajuan['pengajuan_peleburan'])
        && empty($izinPengajuan['pengajuan_servis'])
        && empty($izinPengajuan['pengajuan_permintaan'])
        && empty($izinPengajuan['pengajuan_lainnya_stok']);
    $menuUtamaPengajuanBoleh = !empty($izinPengajuan['pengajuan']) && !$semuaSubTertutup;
    $tabAktifSaatIniBoleh = $menuUtamaPengajuanBoleh && ($jenisAktif === 'semua' || !empty($izinPengajuan['pengajuan_' . $jenisAktif]));

    $labelNamaPengajuan = [
        'lainnya_aset' => 'Pengajuan Aset',
        'perpindahan'  => 'Pengajuan Perpindahan',
        'peleburan'    => 'Pengajuan Peleburan',
        'servis'       => 'Pengajuan Servis',
        'permintaan'   => 'Pengajuan Permintaan',
        'lainnya_stok' => 'Pengajuan Lainnya',
    ];

    $labelJudulSection = [
        'semua'        => 'Semua Pengajuan (Data Aset & Data Stok)',
        'lainnya_aset' => 'Pengajuan Aset (Data Aset)',
        'perpindahan'  => 'Pengajuan Perpindahan (Data Aset)',
        'peleburan'    => 'Pengajuan Peleburan (Data Aset)',
        'servis'       => 'Pengajuan Servis (Data Aset)',
        'permintaan'   => 'Pengajuan Permintaan (Data Stok)',
        'lainnya_stok' => 'Pengajuan Lainnya (Data Stok)',
    ];

    $deskripsiPengajuan = [
        'lainnya_aset' => 'Daftar Pengajuan Aset dari cabang. Admin memilih secara manual unit aset tidak terpakai yang diberikan ke cabang, atau memutuskan masuk Pengadaan Barang Baru jika stok tidak terpakai 0.',
        'perpindahan'  => 'Daftar ajuan perpindahan ruangan/cabang Data Aset dari User. Klik Terima (ACC) atau Tolak untuk memverifikasi ajuan.',
        'peleburan'    => 'Daftar ajuan peleburan/penghapusan Data Aset rusak berat dari User. Klik Terima (ACC) atau Tolak untuk memverifikasi ajuan.',
        'servis'       => 'Daftar ajuan servis/perbaikan Data Aset bermasalah dari User. Klik Terima (ACC) atau Tolak untuk memverifikasi ajuan.',
        'permintaan'   => 'Daftar ajuan permintaan barang Data Stok dari User / Cabang. Saat di-ACC, jumlah stok otomatis disesuaikan.',
        'lainnya_stok' => 'Daftar pengajuan lainnya terkait persediaan Data Stok dari User. Klik Terima (ACC) atau Tolak untuk memverifikasi ajuan.',
    ];

    $pendingPerJenis = [
        'perpindahan'  => $semuaItemFormatted->where('jenis', 'perpindahan')->where('status', 'Menunggu')->count(),
        'peleburan'    => $semuaItemFormatted->where('jenis', 'peleburan')->where('status', 'Menunggu')->count(),
        'servis'       => $semuaItemFormatted->where('jenis', 'servis')->where('status', 'Menunggu')->count(),
        'lainnya_aset' => $semuaItemFormatted->where('jenis', 'lainnya_aset')->where('status', 'Menunggu')->count(),
        'permintaan'   => $semuaItemFormatted->where('jenis', 'permintaan')->where('status', 'Menunggu')->count(),
        'lainnya_stok' => $semuaItemFormatted->where('jenis', 'lainnya_stok')->where('status', 'Menunggu')->count(),
    ];

    $totalPerJenis = [
        'perpindahan'  => $semuaItemFormatted->where('jenis', 'perpindahan')->count(),
        'peleburan'    => $semuaItemFormatted->where('jenis', 'peleburan')->count(),
        'servis'       => $semuaItemFormatted->where('jenis', 'servis')->count(),
        'lainnya_aset' => $semuaItemFormatted->where('jenis', 'lainnya_aset')->count(),
        'permintaan'   => $semuaItemFormatted->where('jenis', 'permintaan')->count(),
        'lainnya_stok' => $semuaItemFormatted->where('jenis', 'lainnya_stok')->count(),
    ];

    $grandTotalSemua = $semuaItemFormatted->count();
    $grandTotalMenunggu = $semuaItemFormatted->where('status', 'Menunggu')->count();
    $grandTotalDisetujui = $semuaItemFormatted->whereIn('status', ['Disetujui', 'Selesai'])->count();
    $grandTotalDitolak = $semuaItemFormatted->where('status', 'Ditolak')->count();

    $itemsKategoriAktif = $jenisAktif === 'semua' ? $semuaItemFormatted : $semuaItemFormatted->where('jenis', $jenisAktif);
    $totalSemua = $itemsKategoriAktif->count();
    $totalMenunggu = $itemsKategoriAktif->where('status', 'Menunggu')->count();
    $totalDisetujui = $itemsKategoriAktif->whereIn('status', ['Disetujui', 'Selesai'])->count();
    $totalDitolak = $itemsKategoriAktif->where('status', 'Ditolak')->count();
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pengajuan Aset - Sistem Manajemen Aset</title>
    <link rel="icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Coda+Caption:wght@800&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" />

    <style>
        :root {
            --primary-color: #1a4f91;
            --secondary-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --bg-light: #f8fafc;
            --text-color: #0f172a;
            --text-muted: rgba(0, 0, 0, 0.45);
            --border-color: rgba(0, 0, 0, 0.12);
            --sidebar-width: 270px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-light);
            color: var(--text-color);
            display: flex;
            min-height: 100vh;
            overflow-x: hidden;
        }

        main {
            margin-left: var(--sidebar-width);
            padding: 25px 30px;
            width: calc(100% - var(--sidebar-width));
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 18px 22px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }

        .header-title h1 {
            font-size: 22px;
            font-weight: 800;
            color: var(--primary-color);
        }

        .header-title p {
            font-size: 13px;
            color: #64748b;
            font-weight: 500;
            margin-top: 4px;
        }

        .live-indicator-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 13px;
            border-radius: 999px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
            font-size: 12px;
            font-weight: 700;
        }

        .live-indicator-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            animation: pulseLive 1.4s infinite;
        }

        @keyframes pulseLive {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.45; }
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-primary {
            background: var(--primary-color);
            color: #ffffff;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .kpi-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 13px;
            padding: 16px 18px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        }

        .kpi-label {
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .kpi-value {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
        }

        .kpi-sub {
            font-size: 11.5px;
            color: #64748b;
            font-weight: 500;
        }

        .pengajuan-groups-wrapper {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 14px;
        }

        .pengajuan-group-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 14px 16px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .pengajuan-group-card.grup-aset {
            border-top: 4px solid var(--primary-color);
        }

        .pengajuan-group-card.grup-stok {
            border-top: 4px solid var(--secondary-color);
        }

        .pengajuan-group-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .pengajuan-group-title {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.45px;
            color: #1e293b;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .pengajuan-group-sub {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
        }

        .pengajuan-top-buttons {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 9px;
        }

        .pengajuan-top-buttons.cols-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .btn-tab-pengajuan {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 13px 14px;
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: #1e293b;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
            text-align: left;
            position: relative;
        }

        .btn-tab-pengajuan:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
            transform: translateY(-1px);
        }

        .btn-tab-pengajuan.has-pending:not(.active) {
            border-color: #ef4444;
            background: #fff5f5;
            color: #991b1b;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.14);
        }

        .btn-tab-pengajuan.active {
            background: var(--primary-color);
            color: #ffffff;
            border-color: var(--primary-color);
            box-shadow: 0 6px 14px rgba(26, 79, 145, 0.22);
        }

        .tab-badge-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 24px;
            height: 22px;
            padding: 0 7px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 800;
            background: #f1f5f9;
            color: #475569;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        .btn-tab-pengajuan.active .tab-badge-count {
            background: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }

        .tab-badge-count.badge-merah-aktif,
        .btn-tab-pengajuan.active .tab-badge-count.badge-merah-aktif {
            background: #ef4444 !important;
            color: #ffffff !important;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.45);
        }

        .pengajuan-section {
            display: none;
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-top: 4px solid var(--primary-color);
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.04);
            animation: fadeInSection 0.2s ease;
        }

        .pengajuan-section.active {
            display: block;
        }

        @keyframes fadeInSection {
            from { opacity: 0; transform: translateY(4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .section-head-row {
            margin-bottom: 16px;
            padding-bottom: 14px;
            border-bottom: 1px dashed #e2e8f0;
        }

        .pengajuan-section-title {
            font-size: 18px;
            font-weight: 800;
            color: var(--primary-color);
            margin-bottom: 4px;
        }

        .pengajuan-section-desc {
            font-size: 13px;
            color: #64748b;
        }

        .table-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .search-box {
            flex: 1 1 280px;
            display: flex;
            align-items: center;
            gap: 8px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 8px 12px;
        }

        .search-box input {
            border: none;
            background: transparent;
            outline: none;
            width: 100%;
            font-size: 13px;
            color: #0f172a;
        }

        .filter-select {
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            outline: none;
            cursor: pointer;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .data-table th {
            background: #f8fafc;
            color: #475569;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 12px 14px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .data-table td {
            padding: 13px 14px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 13px;
            color: #1e293b;
            vertical-align: middle;
        }

        .data-table tbody tr:hover {
            background: #f8fafc;
        }

        .data-table tbody tr.row-menunggu-highlight {
            background: #fffbeb;
        }

        .data-table tbody tr.row-menunggu-highlight:hover {
            background: #fef3c7;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-menunggu {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .status-disetujui {
            background: #d1fae5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        .status-selesai {
            background: #dbeafe;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .status-ditolak {
            background: #f1f5f9;
            color: #64748b;
            border: 1px solid #cbd5e1;
        }

        .aksi-group {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex-wrap: nowrap;
        }

        .btn-aksi-sm {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 7px 12px;
            border-radius: 8px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .btn-aksi-sm:hover {
            transform: translateY(-1px);
            opacity: 0.92;
        }

        .btn-detail-ajuan {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }

        .btn-terima-ajuan {
            background: #10b981;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.25);
        }

        .btn-tolak-ajuan {
            background: #ef4444;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.25);
        }

        .rute-pindah-box {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 6px 10px;
            border-radius: 8px;
            margin-top: 4px;
            font-size: 12px;
        }

        .rute-asal {
            color: #475569;
            font-weight: 600;
        }

        .rute-arrow {
            color: var(--primary-color);
            font-weight: 800;
        }

        .rute-tujuan {
            color: #047857;
            font-weight: 800;
        }

        .sub-pengajuan-revoked-box {
            display: none;
            background: #ffffff;
            border: 1px solid #fecaca;
            border-top: 5px solid #ef4444;
            border-radius: 16px;
            padding: 40px 28px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(239, 68, 68, 0.08);
        }

        .sub-pengajuan-revoked-box.active {
            display: block;
        }

        .alert-toast {
            padding: 12px 16px;
            border-radius: 10px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-left: 4px solid #10b981;
            color: #065f46;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-detail-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(3px);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-detail-backdrop.show {
            display: flex;
        }

        .modal-detail-card {
            background: #ffffff;
            width: 100%;
            max-width: 660px;
            max-height: 90vh;
            border-radius: 18px;
            border-top: 5px solid var(--primary-color);
            box-shadow: 0 25px 50px rgba(15, 23, 42, 0.25);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            animation: zoomInModal 0.18s ease;
        }

        @keyframes zoomInModal {
            from { opacity: 0; transform: scale(0.96); }
            to { opacity: 1; transform: scale(1); }
        }

        .modal-detail-header {
            padding: 18px 22px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #f8fafc;
        }

        .modal-detail-header h3 {
            font-size: 17px;
            font-weight: 800;
            color: var(--primary-color);
        }

        .btn-close-detail {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            font-size: 18px;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-detail-body {
            padding: 20px 22px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .detail-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .detail-field-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 13px;
        }

        .detail-field-label {
            font-size: 11px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 3px;
        }

        .detail-field-val {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
            word-break: break-word;
        }

        .detail-field-harga-edit {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
        }

        .harga-edit-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 6px;
        }

        .harga-input-wrap {
            flex: 1;
            min-width: 0;
            display: flex;
            align-items: center;
            background: #ffffff;
            border: 1.5px solid #86efac;
            border-radius: 8px;
            overflow: hidden;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .harga-input-wrap:focus-within {
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
        }

        .harga-prefix {
            padding: 8px 9px;
            background: #ecfdf5;
            color: #047857;
            font-size: 12.5px;
            font-weight: 800;
            border-right: 1px solid #bbf7d0;
            user-select: none;
            flex-shrink: 0;
        }

        .harga-input {
            width: 100%;
            min-width: 0;
            border: none;
            outline: none;
            padding: 8px 10px;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            color: #065f46;
            background: transparent;
        }

        .btn-simpan-harga {
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            background: #059669;
            color: #ffffff;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            flex-shrink: 0;
            transition: background 0.15s ease, transform 0.15s ease;
        }

        .btn-simpan-harga:hover:not(:disabled) {
            background: #047857;
            transform: translateY(-1px);
        }

        .btn-simpan-harga:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .harga-save-feedback {
            font-size: 11.5px;
            font-weight: 600;
            margin-top: 5px;
            min-height: 16px;
            color: #047857;
        }

        .harga-save-feedback.is-error {
            color: #dc2626;
        }

        .detail-field-harga-locked {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 3px solid #f59e0b;
        }

        .harga-locked-value {
            font-size: 16px;
            font-weight: 800;
            color: #047857;
            margin-top: 4px;
            transition: background-color 0.35s ease, color 0.35s ease;
            display: inline-block;
            padding: 2px 6px;
            margin-left: -6px;
            border-radius: 6px;
        }

        .harga-locked-value.rt-flash {
            background: #d1fae5;
            color: #065f46;
        }

        .harga-locked-note {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 6px;
            padding: 4px 8px;
            border-radius: 6px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #92400e;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.4;
        }

        .modal-detail-footer {
            padding: 15px 22px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .rt-notif-banner {
            position: fixed;
            top: 20px;
            right: 24px;
            background: #0f172a;
            color: #ffffff;
            border-left: 4px solid #ef4444;
            padding: 13px 18px;
            border-radius: 12px;
            box-shadow: 0 15px 30px rgba(15, 23, 42, 0.25);
            font-size: 13px;
            font-weight: 600;
            z-index: 99999;
            display: none;
            align-items: center;
            gap: 10px;
        }

        .rt-notif-banner.show {
            display: flex;
        }

        @media (max-width: 1120px) {
            .pengajuan-groups-wrapper {
                grid-template-columns: 1fr;
            }
            .pengajuan-top-buttons {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 968px) {
            .pengajuan-top-buttons,
            .pengajuan-top-buttons.cols-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .detail-grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    @include('layouts.adminsidebar')

    <main>
        <header class="main-header">
            <div class="header-title">
                <h1>Verifikasi Pengajuan User (Data Aset &amp; Data Stok)</h1>
                <p>Kelola pengajuan <strong>Data Aset</strong> (Pengajuan Aset, Perpindahan, Peleburan, Servis) dan <strong>Data Stok</strong> (Permintaan, Pengajuan Lainnya) untuk diterima (ACC) atau ditolak oleh Admin.</p>
            </div>
            <div class="live-indicator-pill">
                <span class="live-indicator-dot"></span>
                <span>Sinkronisasi Real-Time Aktif</span>
            </div>
        </header>

        <div id="toast-status-pengajuan" class="alert-toast" style="display: none;">
            <span id="teks-toast-pengajuan"></span>
            <button type="button" onclick="this.parentElement.style.display='none'" style="background:none;border:none;font-size:16px;font-weight:800;color:#065f46;cursor:pointer;">&times;</button>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card" style="border-left: 4px solid #1a4f91;">
                <span class="kpi-label">Total Ajuan Masuk</span>
                <span class="kpi-value" id="kpi-total-semua">{{ $totalSemua }}</span>
                <span class="kpi-sub" id="kpi-sub-semua">{{ $labelJudulSection[$jenisAktif] ?? 'Kategori ini' }} • Semua kategori: {{ $grandTotalSemua }}</span>
            </div>
            <div class="kpi-card" style="border-left: 4px solid #ef4444;">
                <span class="kpi-label">Menunggu Keputusan</span>
                <span class="kpi-value" id="kpi-total-menunggu" style="color: #dc2626;">{{ $totalMenunggu }}</span>
                <span class="kpi-sub" id="kpi-sub-menunggu">Perlu verifikasi di kategori ini • Semua kategori: {{ $grandTotalMenunggu }}</span>
            </div>
            <div class="kpi-card" style="border-left: 4px solid #10b981;">
                <span class="kpi-label">Diterima (ACC)</span>
                <span class="kpi-value" id="kpi-total-acc" style="color: #059669;">{{ $totalDisetujui }}</span>
                <span class="kpi-sub" id="kpi-sub-acc">Disetujui di kategori ini • Semua kategori: {{ $grandTotalDisetujui }}</span>
            </div>
            <div class="kpi-card" style="border-left: 4px solid #64748b;">
                <span class="kpi-label">Ditolak</span>
                <span class="kpi-value" id="kpi-total-ditolak" style="color: #475569;">{{ $totalDitolak }}</span>
                <span class="kpi-sub" id="kpi-sub-ditolak">Ditolak di kategori ini • Semua kategori: {{ $grandTotalDitolak }}</span>
            </div>
        </div>

        <div class="pengajuan-groups-wrapper"
             id="bar-tombol-pengajuan"
             data-init-hide="{{ !$menuUtamaPengajuanBoleh ? '1' : '0' }}">
            <div class="pengajuan-group-card grup-aset">
                <div class="pengajuan-group-head">
                    <span class="pengajuan-group-title">Pengajuan Data Aset</span>
                    <span class="pengajuan-group-sub">Pengajuan Aset • Perpindahan • Peleburan • Servis</span>
                </div>
                <div class="pengajuan-top-buttons">
                    @foreach($daftarJenisAset as $jTab)
                        @php
                            $jmlPendingTab = (int) ($pendingPerJenis[$jTab] ?? 0);
                            $jmlTotalTab = (int) ($totalPerJenis[$jTab] ?? 0);
                            $teksBadgeTab = $jmlPendingTab > 0 ? ($jmlTotalTab . ' (' . $jmlPendingTab . ' baru)') : (string) $jmlTotalTab;
                        @endphp
                        <button type="button"
                                class="btn-tab-pengajuan {{ $jenisAktif === $jTab ? 'active' : '' }} {{ $jmlPendingTab > 0 ? 'has-pending' : '' }}"
                                data-tab-jenis="{{ $jTab }}"
                                data-subperm-key="pengajuan_{{ $jTab }}"
                                data-init-hide="{{ empty($izinPengajuan['pengajuan_' . $jTab]) ? '1' : '0' }}"
                                onclick="bukaTabPengajuan(this.dataset.tabJenis)">
                            <span>{{ $labelNamaPengajuan[$jTab] }}</span>
                            <span class="tab-badge-count {{ $jmlPendingTab > 0 ? 'badge-merah-aktif' : '' }}"
                                  id="badge-tab-pengajuan-{{ $jTab }}"
                                  title="Total {{ $jmlTotalTab }} ajuan ({{ $jmlPendingTab }} menunggu verifikasi)">{{ $teksBadgeTab }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="pengajuan-group-card grup-stok">
                <div class="pengajuan-group-head">
                    <span class="pengajuan-group-title" style="color: #047857;">Pengajuan Data Stok</span>
                    <span class="pengajuan-group-sub">Permintaan • Lainnya</span>
                </div>
                <div class="pengajuan-top-buttons cols-2">
                    @foreach($daftarJenisStok as $jTab)
                        @php
                            $jmlPendingTab = (int) ($pendingPerJenis[$jTab] ?? 0);
                            $jmlTotalTab = (int) ($totalPerJenis[$jTab] ?? 0);
                            $teksBadgeTab = $jmlPendingTab > 0 ? ($jmlTotalTab . ' (' . $jmlPendingTab . ' baru)') : (string) $jmlTotalTab;
                        @endphp
                        <button type="button"
                                class="btn-tab-pengajuan {{ $jenisAktif === $jTab ? 'active' : '' }} {{ $jmlPendingTab > 0 ? 'has-pending' : '' }}"
                                data-tab-jenis="{{ $jTab }}"
                                data-subperm-key="pengajuan_{{ $jTab }}"
                                data-init-hide="{{ empty($izinPengajuan['pengajuan_' . $jTab]) ? '1' : '0' }}"
                                onclick="bukaTabPengajuan(this.dataset.tabJenis)">
                            <span>{{ $labelNamaPengajuan[$jTab] }}</span>
                            <span class="tab-badge-count {{ $jmlPendingTab > 0 ? 'badge-merah-aktif' : '' }}"
                                  id="badge-tab-pengajuan-{{ $jTab }}"
                                  title="Total {{ $jmlTotalTab }} ajuan ({{ $jmlPendingTab }} menunggu verifikasi)">{{ $teksBadgeTab }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div id="box-akses-pengajuan-dicabut" class="sub-pengajuan-revoked-box {{ !$tabAktifSaatIniBoleh ? 'active' : '' }}">
            <h2 id="judul-akses-pengajuan-dicabut" style="color: #0f172a; font-size: 20px; font-weight: 800; margin-bottom: 8px;">
                Hak Akses {{ $labelJudulSection[$jenisAktif] ?? 'Pengajuan' }} Dicabut
            </h2>
            <p id="pesan-akses-pengajuan-dicabut" style="color: #64748b; font-size: 13.5px; line-height: 1.6; max-width: 520px; margin: 0 auto 22px auto;">
                Master Admin telah menutup / menonaktifkan akses pada menu <strong>{{ $labelJudulSection[$jenisAktif] ?? 'Pengajuan' }}</strong> untuk role Anda secara real-time. Silakan pilih kategori pengajuan lain yang masih tersedia atau kembali ke Dashboard.
            </p>
            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">
                    Kembali ke Dashboard
                </a>
            </div>
        </div>

        <div class="table-toolbar" id="toolbar-filter-pengajuan">
            <div class="search-box">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" id="input-cari-pengajuan" placeholder="Cari no. ajuan, nama user, aset / barang stok, ruangan, cabang..." oninput="renderSemuaTabelPengajuan()">
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                @php
                    $teksBadgeSemua = $grandTotalMenunggu > 0 ? ($grandTotalSemua . ' (' . $grandTotalMenunggu . ' baru)') : (string) $grandTotalSemua;
                @endphp
                <button type="button"
                        class="btn-tab-pengajuan {{ $jenisAktif === 'semua' ? 'active' : '' }} {{ $grandTotalMenunggu > 0 ? 'has-pending' : '' }}"
                        data-tab-jenis="semua"
                        onclick="bukaTabPengajuan('semua')"
                        style="padding: 8px 14px;">
                    <span>Lihat Semua Pengajuan</span>
                    <span class="tab-badge-count {{ $grandTotalMenunggu > 0 ? 'badge-merah-aktif' : '' }}"
                          id="badge-tab-pengajuan-semua"
                          title="Total {{ $grandTotalSemua }} ajuan ({{ $grandTotalMenunggu }} menunggu verifikasi)">{{ $teksBadgeSemua }}</span>
                </button>
                <select id="filter-status-pengajuan" class="filter-select" onchange="renderSemuaTabelPengajuan()">
                    <option value="Semua">Semua Status</option>
                    <option value="Menunggu">Menunggu Keputusan</option>
                    <option value="Disetujui">Diterima (ACC)</option>
                    <option value="Selesai">Selesai</option>
                    <option value="Ditolak">Ditolak</option>
                </select>
            </div>
        </div>

        <section id="section-pengajuan-semua"
                 class="pengajuan-section {{ ($jenisAktif === 'semua' && $tabAktifSaatIniBoleh) ? 'active' : '' }}"
                 data-section-jenis="semua">
            <div class="section-head-row">
                <h2 class="pengajuan-section-title">{{ $labelJudulSection['semua'] }}</h2>
                <p class="pengajuan-section-desc">Daftar gabungan seluruh bentuk pengajuan Data Aset dan Data Stok yang dapat diakses.</p>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>NO. AJUAN</th>
                            <th>TANGGAL</th>
                            <th>USER PEMOHON</th>
                            <th>ASET / BARANG STOK &amp; RINCIAN</th>
                            <th>STATUS</th>
                            <th style="text-align: center;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-pengajuan-semua">
                    </tbody>
                </table>
            </div>
        </section>

        @foreach($daftarJenisValid as $jKey)
            @php
                $isStokSection = in_array($jKey, ['permintaan', 'lainnya_stok'], true);
                $kolomEmpatLabel = $jKey === 'perpindahan'
                    ? 'PINDAH DARI MANA KE MANA'
                    : ($isStokSection ? 'BARANG STOK, JUMLAH & CABANG' : 'ASET & LOKASI / RINCIAN');
            @endphp
            <section id="section-pengajuan-{{ $jKey }}"
                     class="pengajuan-section {{ ($jenisAktif === $jKey && $tabAktifSaatIniBoleh) ? 'active' : '' }}"
                     data-section-jenis="{{ $jKey }}">
                <div class="section-head-row">
                    <h2 class="pengajuan-section-title">{{ $labelJudulSection[$jKey] }}</h2>
                    <p class="pengajuan-section-desc">{{ $deskripsiPengajuan[$jKey] }}</p>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>NO. AJUAN</th>
                                <th>TANGGAL</th>
                                <th>USER PEMOHON</th>
                                <th>{{ $kolomEmpatLabel }}</th>
                                <th>STATUS</th>
                                <th style="text-align: center;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-pengajuan-{{ $jKey }}">
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </main>

    <div class="modal-detail-backdrop" id="modalDetailPengajuan" onclick="if(event.target === this) tutupModalDetailPengajuan()">
        <div class="modal-detail-card">
            <div class="modal-detail-header">
                <div>
                    <h3 id="mdl-judul-pengajuan">Detail Pengajuan Aset</h3>
                    <div id="mdl-subjudul-nomor" style="font-size: 12px; font-weight: 700; color: #64748b; margin-top: 2px;"></div>
                </div>
                <button type="button" class="btn-close-detail" onclick="tutupModalDetailPengajuan()">&times;</button>
            </div>
            <div class="modal-detail-body" id="mdl-body-pengajuan">
            </div>
            <div class="modal-detail-footer" id="mdl-footer-pengajuan">
            </div>
        </div>
    </div>

    <div class="rt-notif-banner" id="banner-pengajuan-baru">
        <span style="background:#ef4444;color:#fff;width:24px;height:24px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;">!</span>
        <span id="teks-banner-pengajuan-baru">Pengajuan baru masuk dari User!</span>
    </div>

    @include('layouts.pengajuan_paginasi')

    <input type="hidden" id="json-jenis-aktif-pengajuan" value="{{ json_encode($jenisAktif) }}">
    <input type="hidden" id="json-data-awal-pengajuan" value="{{ json_encode($semuaItemFormatted) }}">
    <input type="hidden" id="json-aset-tidak-terpakai" value="{{ json_encode($asetTidakTerpakaiList) }}">
    <input type="hidden" id="json-url-poll-pengajuan" value="{{ json_encode(route('admin.pengajuan.index')) }}">

    <script>
        const NAMA_KATEGORI_PENGAJUAN = {
            semua: 'Semua Pengajuan (Data Aset & Data Stok)',
            lainnya_aset: 'Pengajuan Aset (Data Aset)',
            perpindahan: 'Pengajuan Perpindahan (Data Aset)',
            peleburan: 'Pengajuan Peleburan (Data Aset)',
            servis: 'Pengajuan Servis (Data Aset)',
            permintaan: 'Pengajuan Permintaan (Data Stok)',
            lainnya_stok: 'Pengajuan Lainnya (Data Stok)'
        };

        const DAFTAR_JENIS_VALID_JS = ['lainnya_aset', 'perpindahan', 'peleburan', 'servis', 'permintaan', 'lainnya_stok'];

        const CSRF_TOKEN_PENGAJUAN = (document.querySelector('meta[name="csrf-token"]') && document.querySelector('meta[name="csrf-token"]').getAttribute('content')) || '';
        const URL_POLL_PENGAJUAN = JSON.parse(document.getElementById('json-url-poll-pengajuan').value || '""');

        document.querySelectorAll('[data-init-hide="1"]').forEach(function (el) { el.style.display = 'none'; });
        window.jenisPengajuanAktif = JSON.parse(document.getElementById('json-jenis-aktif-pengajuan').value || '"lainnya_aset"');

        let daftarPengajuanGlobal = [];
        try {
            daftarPengajuanGlobal = JSON.parse(document.getElementById('json-data-awal-pengajuan').value || '[]') || [];
        } catch (e) {
            daftarPengajuanGlobal = [];
        }

        let daftarAsetTidakTerpakaiGlobal = [];
        try {
            daftarAsetTidakTerpakaiGlobal = JSON.parse(document.getElementById('json-aset-tidak-terpakai').value || '[]') || [];
        } catch (e) {
            daftarAsetTidakTerpakaiGlobal = [];
        }

        let idPengajuanSedangDibuka = null;

        function escHtml(str) {
            return String(str === null || str === undefined ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/\x3c/g, '&lt;')
                .replace(/\x3e/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function buatBadgeStatusHtml(statusRaw) {
            const st = String(statusRaw || 'Menunggu');
            const lower = st.toLowerCase();
            let cls = 'status-menunggu';
            let label = 'Menunggu';
            if (lower === 'disetujui') {
                cls = 'status-disetujui';
                label = 'Diterima (ACC)';
            } else if (lower === 'selesai') {
                cls = 'status-selesai';
                label = 'Selesai';
            } else if (lower === 'ditolak') {
                cls = 'status-ditolak';
                label = 'Ditolak';
            }
            return '\x3cspan class="status-badge ' + cls + '"\x3e' + escHtml(label) + '\x3c/span\x3e';
        }

        function cariAsetTidakTerpakaiCocok(namaAset) {
            const target = String(namaAset || '').trim().toLowerCase();
            const cocok = [];
            const lainnya = [];
            daftarAsetTidakTerpakaiGlobal.forEach(function (a) {
                const nm = String(a.nama_aset || '').trim().toLowerCase();
                if (target !== '' && target !== '-' && nm === target) {
                    cocok.push(a);
                } else {
                    lainnya.push(a);
                }
            });
            return { cocok: cocok, lainnya: lainnya };
        }

        function buatRingkasanPindahAtauLokasiHtml(item) {
            const namaAset = item.nama_aset && item.nama_aset !== '-' ? item.nama_aset : 'Aset Inventaris';
            const kodeAset = item.kode_aset && item.kode_aset !== '-' ? ' (' + item.kode_aset + ')' : '';
            const rAsal = (item.ruangan_asal && item.ruangan_asal !== '-') ? item.ruangan_asal : 'Tanpa Ruangan';
            const cAsal = (item.cabang_asal && item.cabang_asal !== '-') ? item.cabang_asal : '-';
            const rTujuan = (item.ruangan_tujuan && item.ruangan_tujuan !== '-') ? item.ruangan_tujuan : 'Tanpa Ruangan';
            const cTujuan = (item.cabang_tujuan && item.cabang_tujuan !== '-') ? item.cabang_tujuan : cAsal;

            if (item.jenis === 'perpindahan') {
                return (
                    '\x3cdiv style="font-weight: 700; color: #0f172a;"\x3e' + escHtml(namaAset) + '\x3cspan style="color: var(--primary-color); font-size: 12px;"\x3e' + escHtml(kodeAset) + '\x3c/span\x3e\x3c/div\x3e' +
                    '\x3cdiv class="rute-pindah-box"\x3e' +
                        '\x3cspan class="rute-asal"\x3eDari: ' + escHtml(rAsal) + ' (' + escHtml(cAsal) + ')\x3c/span\x3e' +
                        '\x3cspan class="rute-arrow"\x3e➔\x3c/span\x3e' +
                        '\x3cspan class="rute-tujuan"\x3eKe: ' + escHtml(rTujuan) + ' (' + escHtml(cTujuan) + ')\x3c/span\x3e' +
                    '\x3c/div\x3e'
                );
            }

            if (item.jenis === 'permintaan' || item.jenis === 'lainnya_stok') {
                const cabangPakai = (item.cabang_asal && item.cabang_asal !== '-') ? item.cabang_asal : cTujuan;
                const satuanStok = (item.satuan && item.satuan !== '-') ? item.satuan : 'Unit';
                const stPermLow = String(item.status || '').toLowerCase();
                const accBadge = (item.jenis === 'permintaan' && (stPermLow === 'disetujui' || stPermLow === 'selesai') && item.jumlah_disetujui !== null && item.jumlah_disetujui !== undefined)
                    ? '\x3cspan style="color: #047857; background:#ecfdf5; border:1px solid #a7f3d0; border-radius:6px; padding:1px 6px; font-size: 11.5px; font-weight: 800; margin-left:6px;"\x3eACC: ' + escHtml(item.jumlah_disetujui) + ' ' + escHtml(satuanStok) + '\x3c/span\x3e'
                    : '';
                const stokGudangInfo = (item.jenis === 'permintaan' && stPermLow === 'menunggu' && item.stok_saat_ini !== null && item.stok_saat_ini !== undefined)
                    ? (Number(item.stok_saat_ini) <= 0
                        ? ' • \x3cstrong style="color:#dc2626;"\x3e⛔ Stok gudang: 0 (Tidak Bisa ACC)\x3c/strong\x3e'
                        : (' • Stok gudang: \x3cstrong style="color:' + (Number(item.unit_jumlah || 1) > Number(item.stok_saat_ini) ? '#b45309' : '#334155') + ';"\x3e' + escHtml(item.stok_saat_ini) + ' ' + escHtml(satuanStok) + (Number(item.unit_jumlah || 1) > Number(item.stok_saat_ini) ? ' (Melebihi stok)' : '') + '\x3c/strong\x3e'))
                    : '';
                const hargaBadge = (item.nilai_estimasi && Number(item.nilai_estimasi) > 0 && item.nilai_estimasi_fmt)
                    ? '\x3cspan style="color: #1d4ed8; font-size: 12px; font-weight: 800;"\x3e • Harga: ' + escHtml(item.nilai_estimasi_fmt) + '\x3c/span\x3e'
                    : '';
                return (
                    '\x3cdiv style="font-weight: 700; color: #0f172a;"\x3e' + escHtml(namaAset) + '\x3cspan style="color: #059669; font-size: 12px; font-weight: 800;"\x3e — Diminta: ' + escHtml(item.unit_jumlah || 1) + ' ' + escHtml(satuanStok) + '\x3c/span\x3e' + accBadge + hargaBadge + '\x3c/div\x3e' +
                    '\x3cdiv style="font-size: 12px; color: #475569; margin-top: 3px;"\x3eCabang Pemohon: \x3cstrong\x3e' + escHtml(cabangPakai) + '\x3c/strong\x3e' + stokGudangInfo + (item.keterangan && item.keterangan !== '-' ? ' • ' + escHtml(item.keterangan) : '') + '\x3c/div\x3e'
                );
            }

            if (item.jenis === 'lainnya_aset') {
                const ruangPakai = (item.ruangan_tujuan && item.ruangan_tujuan !== '-') ? item.ruangan_tujuan : rAsal;
                const cabangPakai = (item.cabang_tujuan && item.cabang_tujuan !== '-') ? item.cabang_tujuan : cAsal;
                const stAsetLow = String(item.status || '').toLowerCase();
                const hargaBadgeAset = (item.nilai_estimasi && Number(item.nilai_estimasi) > 0 && item.nilai_estimasi_fmt)
                    ? '\x3cspan style="color: #1d4ed8; font-size: 12px; font-weight: 800;"\x3e • Harga: ' + escHtml(item.nilai_estimasi_fmt) + '\x3c/span\x3e'
                    : '';
                let keputusanBadge = '';
                if (item.keputusan_aset === 'pilih_aset') {
                    keputusanBadge = '\x3cspan style="color:#047857;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:6px;padding:1px 6px;font-size:11px;font-weight:800;margin-left:6px;"\x3e✓ Unit Diberikan' + (item.kode_aset && item.kode_aset !== '-' ? ': ' + escHtml(item.kode_aset) : '') + '\x3c/span\x3e';
                } else if (item.keputusan_aset === 'pengadaan_baru') {
                    keputusanBadge = '\x3cspan style="color:#b45309;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:1px 6px;font-size:11px;font-weight:800;margin-left:6px;"\x3e🛒 Pengadaan Barang Baru\x3c/span\x3e';
                } else if (stAsetLow === 'menunggu') {
                    const matchInfo = cariAsetTidakTerpakaiCocok(item.nama_aset);
                    if (matchInfo.cocok.length > 0) {
                        keputusanBadge = '\x3cspan style="color:#1d4ed8;background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;padding:1px 6px;font-size:11px;font-weight:700;margin-left:6px;"\x3eSisa Tidak Terpakai: ' + matchInfo.cocok.length + ' unit\x3c/span\x3e';
                    } else {
                        keputusanBadge = '\x3cspan style="color:#b45309;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:1px 6px;font-size:11px;font-weight:700;margin-left:6px;"\x3eSisa 0 → Usulan Pengadaan Baru\x3c/span\x3e';
                    }
                }
                return (
                    '\x3cdiv style="font-weight: 700; color: #0f172a;"\x3e' + escHtml(namaAset) + '\x3cspan style="color: var(--primary-color); font-size: 12px;"\x3e' + escHtml(kodeAset) + '\x3c/span\x3e' + keputusanBadge + hargaBadgeAset + '\x3c/div\x3e' +
                    '\x3cdiv style="font-size: 12px; color: #475569; margin-top: 3px;"\x3eCabang Tujuan: \x3cstrong\x3e' + escHtml(cabangPakai) + '\x3c/strong\x3e' + (ruangPakai && ruangPakai !== 'Tanpa Ruangan' ? ' (' + escHtml(ruangPakai) + ')' : '') + ' • ' + escHtml(item.unit_jumlah || 1) + ' Unit\x3c/div\x3e'
                );
            }

            return (
                '\x3cdiv style="font-weight: 700; color: #0f172a;"\x3e' + escHtml(namaAset) + '\x3cspan style="color: var(--primary-color); font-size: 12px;"\x3e' + escHtml(kodeAset) + '\x3c/span\x3e\x3c/div\x3e' +
                '\x3cdiv style="font-size: 12px; color: #475569; margin-top: 3px;"\x3eLokasi: \x3cstrong\x3e' + escHtml(rAsal) + ' (' + escHtml(cAsal) + ')\x3c/strong\x3e\x3c/div\x3e'
            );
        }

        function buatBarisTabelHtml(item) {
            const stRowLower = String(item.status || '').toLowerCase();
            const isMenunggu = stRowLower === 'menunggu';
            const isDisetujui = stRowLower === 'disetujui';
            const rowClass = isMenunggu ? 'baris-data-pengajuan row-menunggu-highlight' : 'baris-data-pengajuan';
            const divisiHtml = (item.divisi && item.divisi !== '-')
                ? '\x3cdiv style="font-size: 11.5px; color: #64748b;"\x3e' + escHtml(item.divisi) + '\x3c/div\x3e'
                : '';

            let tombolCepatHtml = '';
            if (isMenunggu) {
                if (item.jenis === 'permintaan' || item.jenis === 'lainnya_aset') {
                    tombolCepatHtml =
                        '\x3cbutton type="button" class="btn-aksi-sm btn-terima-ajuan" data-id="' + escHtml(item.id) + '" onclick="bukaModalDetailPengajuan(this.dataset.id)"\x3e✓ Proses ACC\x3c/button\x3e' +
                        '\x3cbutton type="button" class="btn-aksi-sm btn-tolak-ajuan" data-id="' + escHtml(item.id) + '" onclick="eksekusiVerifikasiPengajuan(this.dataset.id, \'Ditolak\', this)"\x3e✕ Tolak\x3c/button\x3e';
                } else {
                    tombolCepatHtml =
                        '\x3cbutton type="button" class="btn-aksi-sm btn-terima-ajuan" data-id="' + escHtml(item.id) + '" onclick="eksekusiVerifikasiPengajuan(this.dataset.id, \'Disetujui\', this)"\x3e✓ Terima\x3c/button\x3e' +
                        '\x3cbutton type="button" class="btn-aksi-sm btn-tolak-ajuan" data-id="' + escHtml(item.id) + '" onclick="eksekusiVerifikasiPengajuan(this.dataset.id, \'Ditolak\', this)"\x3e✕ Tolak\x3c/button\x3e';
                }
            } else if (isDisetujui && item.jenis === 'servis') {
                tombolCepatHtml =
                    '\x3cbutton type="button" class="btn-aksi-sm" style="background:#2563eb;color:#fff;border:none;" data-id="' + escHtml(item.id) + '" onclick="eksekusiVerifikasiPengajuan(this.dataset.id, \'Selesai\', this)"\x3e✓ Selesai\x3c/button\x3e';
            }

            const jenisTagHtml = item.jenis_label
                ? '\x3cdiv style="font-size: 11px; font-weight: 600; color: #64748b; margin-top: 2px;"\x3e' + escHtml(item.jenis_label) + '\x3c/div\x3e'
                : '';

            return (
                '\x3ctr class="' + rowClass + '" data-id="' + escHtml(item.id) + '" data-status="' + escHtml(item.status) + '"\x3e' +
                    '\x3ctd style="font-weight: 800; color: var(--primary-color); white-space: nowrap;"\x3e' + escHtml(item.nomor_pengajuan) + jenisTagHtml + '\x3c/td\x3e' +
                    '\x3ctd style="white-space: nowrap;"\x3e' + escHtml(item.tanggal_formatted || '-') + '\x3c/td\x3e' +
                    '\x3ctd\x3e' +
                        '\x3cdiv style="font-weight: 700; color: #0f172a;"\x3e' + escHtml(item.pemohon || '-') + '\x3c/div\x3e' +
                        divisiHtml +
                    '\x3c/td\x3e' +
                    '\x3ctd\x3e' + buatRingkasanPindahAtauLokasiHtml(item) + '\x3c/td\x3e' +
                    '\x3ctd\x3e' + buatBadgeStatusHtml(item.status) + '\x3c/td\x3e' +
                    '\x3ctd style="text-align: center;"\x3e' +
                        '\x3cdiv class="aksi-group"\x3e' +
                            '\x3cbutton type="button" class="btn-aksi-sm btn-detail-ajuan" data-id="' + escHtml(item.id) + '" onclick="bukaModalDetailPengajuan(this.dataset.id)"\x3eLihat Detail\x3c/button\x3e' +
                            tombolCepatHtml +
                        '\x3c/div\x3e' +
                    '\x3c/td\x3e' +
                '\x3c/tr\x3e'
            );
        }

        function perbaruiKpiDanBadgeMerah() {
            const jenisAktifSekarang = String(window.jenisPengajuanAktif || 'perpindahan').toLowerCase();
            const totalSemua = daftarPengajuanGlobal.length;
            let totalMenunggu = 0;
            let totalAcc = 0;
            let totalDitolak = 0;

            let aktifSemua = 0;
            let aktifMenunggu = 0;
            let aktifAcc = 0;
            let aktifDitolak = 0;

            const pendingPerJenis = {
                perpindahan: 0,
                peleburan: 0,
                servis: 0,
                lainnya_aset: 0,
                permintaan: 0,
                lainnya_stok: 0
            };
            const totalPerJenis = {
                perpindahan: 0,
                peleburan: 0,
                servis: 0,
                lainnya_aset: 0,
                permintaan: 0,
                lainnya_stok: 0
            };

            daftarPengajuanGlobal.forEach(function (it) {
                const st = String(it.status || '').toLowerCase();
                const j = String(it.jenis || 'perpindahan').toLowerCase();
                if (totalPerJenis[j] !== undefined) {
                    totalPerJenis[j]++;
                }
                const isKategoriAktif = (jenisAktifSekarang === 'semua') || (j === jenisAktifSekarang);
                if (isKategoriAktif) {
                    aktifSemua++;
                }

                if (st === 'menunggu' || st === 'pending' || st === '') {
                    totalMenunggu++;
                    if (pendingPerJenis[j] !== undefined) {
                        pendingPerJenis[j]++;
                    }
                    if (isKategoriAktif) {
                        aktifMenunggu++;
                    }
                } else if (st === 'disetujui' || st === 'selesai' || st === 'acc' || st === 'diterima') {
                    totalAcc++;
                    if (isKategoriAktif) {
                        aktifAcc++;
                    }
                } else if (st === 'ditolak' || st === 'tolak') {
                    totalDitolak++;
                    if (isKategoriAktif) {
                        aktifDitolak++;
                    }
                }
            });

            const elSemua = document.getElementById('kpi-total-semua');
            const elMenunggu = document.getElementById('kpi-total-menunggu');
            const elAcc = document.getElementById('kpi-total-acc');
            const elDitolak = document.getElementById('kpi-total-ditolak');

            if (elSemua) elSemua.textContent = String(aktifSemua);
            if (elMenunggu) elMenunggu.textContent = String(aktifMenunggu);
            if (elAcc) elAcc.textContent = String(aktifAcc);
            if (elDitolak) elDitolak.textContent = String(aktifDitolak);

            const namaKatAktif = NAMA_KATEGORI_PENGAJUAN[jenisAktifSekarang] || 'Kategori ini';
            const elSubSemua = document.getElementById('kpi-sub-semua');
            const elSubMenunggu = document.getElementById('kpi-sub-menunggu');
            const elSubAcc = document.getElementById('kpi-sub-acc');
            const elSubDitolak = document.getElementById('kpi-sub-ditolak');

            if (elSubSemua) elSubSemua.textContent = namaKatAktif + ' • Semua kategori: ' + totalSemua;
            if (elSubMenunggu) elSubMenunggu.textContent = 'Perlu verifikasi di kategori ini • Semua kategori: ' + totalMenunggu;
            if (elSubAcc) elSubAcc.textContent = 'Disetujui di kategori ini • Semua kategori: ' + totalAcc;
            if (elSubDitolak) elSubDitolak.textContent = 'Ditolak di kategori ini • Semua kategori: ' + totalDitolak;

            DAFTAR_JENIS_VALID_JS.forEach(function (j) {
                const cntPending = Number(pendingPerJenis[j] || 0);
                const cntTotal = Number(totalPerJenis[j] || 0);
                const badgeTab = document.getElementById('badge-tab-pengajuan-' + j);
                const btnTab = document.querySelector('.btn-tab-pengajuan[data-tab-jenis="' + j + '"]');
                if (badgeTab) {
                    badgeTab.textContent = cntPending > 0 ? (cntTotal + ' (' + cntPending + ' baru)') : String(cntTotal);
                    badgeTab.title = 'Total ' + cntTotal + ' ajuan (' + cntPending + ' menunggu verifikasi)';
                    badgeTab.classList.toggle('badge-merah-aktif', cntPending > 0);
                }
                if (btnTab) {
                    btnTab.classList.toggle('has-pending', cntPending > 0);
                }
            });

            const badgeTabSemua = document.getElementById('badge-tab-pengajuan-semua');
            const btnTabSemua = document.querySelector('.btn-tab-pengajuan[data-tab-jenis="semua"]');
            if (badgeTabSemua) {
                badgeTabSemua.textContent = totalMenunggu > 0 ? (totalSemua + ' (' + totalMenunggu + ' baru)') : String(totalSemua);
                badgeTabSemua.title = 'Total ' + totalSemua + ' ajuan (' + totalMenunggu + ' menunggu verifikasi)';
                badgeTabSemua.classList.toggle('badge-merah-aktif', totalMenunggu > 0);
            }
            if (btnTabSemua) {
                btnTabSemua.classList.toggle('has-pending', totalMenunggu > 0);
            }

            if (typeof window.perbaruiBadgePengajuanSidebar === 'function') {
                window.perbaruiBadgePengajuanSidebar({
                    total_pending: totalMenunggu,
                    per_jenis: pendingPerJenis
                });
            }
        }

        window.renderSemuaTabelPengajuan = function () {
            const keyword = (document.getElementById('input-cari-pengajuan')?.value || '').toLowerCase().trim();
            const statusFilter = document.getElementById('filter-status-pengajuan')?.value || 'Semua';

            DAFTAR_JENIS_VALID_JS.concat(['semua']).forEach(function (jKey) {
                const tbody = document.getElementById('tbody-pengajuan-' + jKey);
                if (!tbody) return;

                const permsCur = window.__adminCurrentPerms || null;
                const rows = daftarPengajuanGlobal.filter(function (item) {
                    const ij = String(item.jenis || '').toLowerCase();
                    if (jKey === 'semua') {
                        if (permsCur && permsCur['pengajuan_' + ij] && !permsCur['pengajuan_' + ij].view) return false;
                    } else if (ij !== jKey) {
                        return false;
                    }
                    if (statusFilter !== 'Semua') {
                        const itemStLower = String(item.status || '').toLowerCase();
                        const filterStLower = statusFilter.toLowerCase();
                        if (filterStLower === 'disetujui') {
                            if (itemStLower !== 'disetujui' && itemStLower !== 'selesai') return false;
                        } else if (itemStLower !== filterStLower) {
                            return false;
                        }
                    }
                    if (keyword) {
                        const haystack = [
                            item.nomor_pengajuan,
                            item.jenis_label,
                            item.tanggal_formatted,
                            item.pemohon,
                            item.divisi,
                            item.nama_aset,
                            item.kode_aset,
                            item.kategori_nama,
                            item.cabang_asal,
                            item.ruangan_asal,
                            item.cabang_tujuan,
                            item.ruangan_tujuan,
                            item.keterangan,
                            item.status
                        ].join(' ').toLowerCase();
                        if (haystack.indexOf(keyword) === -1) return false;
                    }
                    return true;
                });

                const barisHalaman = window.paginasiPengajuan(jKey, rows, keyword + '|' + statusFilter, tbody);

                if (rows.length === 0) {
                    tbody.innerHTML =
                        '\x3ctr class="baris-kosong-pengajuan"\x3e' +
                            '\x3ctd colspan="6" style="text-align: center; padding: 38px 20px; color: #64748b; font-weight: 600;"\x3e' +
                                'Belum ada data ' + escHtml(NAMA_KATEGORI_PENGAJUAN[jKey] || 'Pengajuan') + ' yang sesuai.' +
                            '\x3c/td\x3e' +
                        '\x3c/tr\x3e';
                } else {
                    tbody.innerHTML = barisHalaman.map(buatBarisTabelHtml).join('');
                }
            });

            perbaruiKpiDanBadgeMerah();
        };

        function formatAngkaRibuanId(val) {
            const angka = Number(val);
            if (!Number.isFinite(angka) || angka < 0) return '0';
            return Math.round(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function parseAngkaHargaInput(rawStr) {
            const cleaned = String(rawStr === null || rawStr === undefined ? '' : rawStr).replace(/[^0-9]/g, '');
            if (!cleaned) return 0;
            const num = parseInt(cleaned, 10);
            return Number.isFinite(num) && num >= 0 ? num : 0;
        }

        function buatBoxEditHargaHtml(item) {
            const stLower = String(item.status || 'Menunggu').toLowerCase();
            const bolehEditAdmin = (stLower === 'menunggu');
            const nilaiFormatted = formatAngkaRibuanId(item.nilai_estimasi || 0);
            const nilaiRp = item.nilai_estimasi_fmt || ('Rp ' + nilaiFormatted);

            if (!bolehEditAdmin) {
                const teksKunci = (stLower === 'disetujui' || stLower === 'selesai')
                    ? 'Terkunci — Pengajuan sudah di-ACC. Hanya Master Admin yang dapat mengedit harga.'
                    : 'Terkunci — Pengajuan sudah diverifikasi. Hanya Master Admin yang dapat mengedit harga.';
                return (
                    '\x3cdiv class="detail-field-box detail-field-harga-locked"\x3e' +
                        '\x3cdiv class="detail-field-label"\x3eHarga / Estimasi Harga\x3c/div\x3e' +
                        '\x3cdiv id="display-harga-terkunci-modal" class="harga-locked-value"\x3e' + escHtml(nilaiRp) + '\x3c/div\x3e' +
                        '\x3cdiv class="harga-locked-note"\x3e🔒 ' + escHtml(teksKunci) + '\x3c/div\x3e' +
                        '\x3cdiv id="feedback-harga-pengajuan-modal" class="harga-save-feedback"\x3e\x3c/div\x3e' +
                    '\x3c/div\x3e'
                );
            }

            return (
                '\x3cdiv class="detail-field-box detail-field-harga-edit"\x3e' +
                    '\x3cdiv class="detail-field-label" style="color:#047857;"\x3eHarga / Estimasi Harga (Dapat Diedit Sebelum ACC)\x3c/div\x3e' +
                    '\x3cdiv class="harga-edit-row"\x3e' +
                        '\x3cdiv class="harga-input-wrap"\x3e' +
                            '\x3cspan class="harga-prefix"\x3eRp\x3c/span\x3e' +
                            '\x3cinput type="text" inputmode="numeric" id="input-harga-pengajuan-modal" class="harga-input" data-id="' + escHtml(item.id) + '" value="' + escHtml(nilaiFormatted) + '" placeholder="0" oninput="onInputHargaPengajuan(this)" onkeydown="if(event.key===\'Enter\'){event.preventDefault();simpanHargaPengajuan(this.dataset.id, document.getElementById(\'btn-simpan-harga-modal\'));}"\x3e' +
                        '\x3c/div\x3e' +
                        '\x3cbutton type="button" id="btn-simpan-harga-modal" class="btn-simpan-harga" data-id="' + escHtml(item.id) + '" onclick="simpanHargaPengajuan(this.dataset.id, this)"\x3eSimpan\x3c/button\x3e' +
                    '\x3c/div\x3e' +
                    '\x3cdiv id="feedback-harga-pengajuan-modal" class="harga-save-feedback"\x3e\x3c/div\x3e' +
                '\x3c/div\x3e'
            );
        }

        window.onInputHargaPengajuan = function (inputEl) {
            if (!inputEl) return;
            const digits = String(inputEl.value || '').replace(/[^0-9]/g, '');
            if (!digits) {
                inputEl.value = '';
                return;
            }
            const cleanDigits = digits.replace(/^0+(?=\d)/, '');
            inputEl.value = cleanDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        window.simpanHargaPengajuan = async function (idAjuan, btnEl) {
            const item = daftarPengajuanGlobal.find(function (x) { return String(x.id) === String(idAjuan); });
            if (!item) return;

            const inputHarga = document.getElementById('input-harga-pengajuan-modal');
            const feedbackEl = document.getElementById('feedback-harga-pengajuan-modal');
            const nilaiBaru = inputHarga ? parseAngkaHargaInput(inputHarga.value) : 0;

            const teksAwal = btnEl ? btnEl.textContent : 'Simpan';
            if (btnEl) {
                btnEl.disabled = true;
                btnEl.textContent = 'Menyimpan...';
            }
            if (feedbackEl) {
                feedbackEl.classList.remove('is-error');
                feedbackEl.textContent = '';
            }

            const targetUrl = item.harga_url || ("{{ url('/pengajuan') }}/" + encodeURIComponent(item.id) + '/harga');

            try {
                const res = await fetch(targetUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF_TOKEN_PENGAJUAN
                    },
                    body: JSON.stringify({
                        nilai_estimasi: nilaiBaru
                    })
                });

                const data = await res.json();
                if (res.ok && data && data.success) {
                    const updatedItem = data.item || null;
                    if (updatedItem) {
                        const idx = daftarPengajuanGlobal.findIndex(function (x) { return String(x.id) === String(idAjuan); });
                        if (idx !== -1) {
                            daftarPengajuanGlobal[idx] = updatedItem;
                        }
                        if (inputHarga) {
                            inputHarga.value = formatAngkaRibuanId(updatedItem.nilai_estimasi || 0);
                        }
                    } else {
                        item.nilai_estimasi = nilaiBaru;
                        item.nilai_estimasi_fmt = 'Rp ' + formatAngkaRibuanId(nilaiBaru);
                    }

                    window.renderSemuaTabelPengajuan();

                    if (feedbackEl) {
                        feedbackEl.classList.remove('is-error');
                        feedbackEl.textContent = '✓ Harga tersimpan (' + ((updatedItem && updatedItem.nilai_estimasi_fmt) || ('Rp ' + formatAngkaRibuanId(nilaiBaru))) + ')';
                    }

                    const toastEl = document.getElementById('toast-status-pengajuan');
                    const teksToast = document.getElementById('teks-toast-pengajuan');
                    if (toastEl && teksToast) {
                        teksToast.textContent = data.message || 'Harga pengajuan berhasil diperbarui.';
                        toastEl.style.display = 'flex';
                        setTimeout(function () { toastEl.style.display = 'none'; }, 4000);
                    }
                } else {
                    const errMsg = (data && data.message) ? data.message : 'Gagal menyimpan perubahan harga.';
                    if (res.status === 403 || (data && data.locked)) {
                        pollDataPengajuanRealtime();
                    }
                    if (feedbackEl) {
                        feedbackEl.classList.add('is-error');
                        feedbackEl.textContent = errMsg;
                    } else {
                        alert(errMsg);
                    }
                }
            } catch (err) {
                if (feedbackEl) {
                    feedbackEl.classList.add('is-error');
                    feedbackEl.textContent = 'Terjadi kesalahan jaringan saat menyimpan harga.';
                } else {
                    alert('Terjadi kesalahan jaringan saat menyimpan harga.');
                }
            } finally {
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.textContent = teksAwal;
                }
            }
        };

        window.bukaModalDetailPengajuan = function (idCari) {
            const item = daftarPengajuanGlobal.find(function (x) { return String(x.id) === String(idCari); });
            if (!item) return;

            idPengajuanSedangDibuka = item.id;

            const modal = document.getElementById('modalDetailPengajuan');
            const judulEl = document.getElementById('mdl-judul-pengajuan');
            const subEl = document.getElementById('mdl-subjudul-nomor');
            const bodyEl = document.getElementById('mdl-body-pengajuan');
            const footerEl = document.getElementById('mdl-footer-pengajuan');

            if (judulEl) judulEl.textContent = 'Detail ' + (NAMA_KATEGORI_PENGAJUAN[item.jenis] || 'Pengajuan Aset');
            if (subEl) subEl.textContent = 'Nomor Ajuan: ' + (item.nomor_pengajuan || '-') + ' • Tanggal: ' + (item.tanggal_formatted || '-');

            const rAsal = (item.ruangan_asal && item.ruangan_asal !== '-') ? item.ruangan_asal : 'Tanpa Ruangan (-)';
            const cAsal = (item.cabang_asal && item.cabang_asal !== '-') ? item.cabang_asal : '-';
            const rTujuan = (item.ruangan_tujuan && item.ruangan_tujuan !== '-') ? item.ruangan_tujuan : 'Tanpa Ruangan (-)';
            const cTujuan = (item.cabang_tujuan && item.cabang_tujuan !== '-') ? item.cabang_tujuan : cAsal;

            let lampiranHtml = '\x3cspan style="color:#64748b;font-size:12.5px;"\x3eTidak ada file lampiran\x3c/span\x3e';
            if (item.lampiran && item.lampiran_url) {
                const ext = String(item.lampiran).split('.').pop().toLowerCase();
                const isImg = ['jpg', 'jpeg', 'png', 'webp', 'gif'].indexOf(ext) !== -1;
                const previewImg = isImg
                    ? '\x3cdiv style="margin-bottom:8px;"\x3e\x3cimg src="' + escHtml(item.lampiran_url) + '" alt="Lampiran" style="max-height:160px;max-width:100%;border-radius:8px;border:1px solid #cbd5e1;object-fit:contain;"\x3e\x3c/div\x3e'
                    : '';
                lampiranHtml =
                    previewImg +
                    '\x3cdiv style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;"\x3e' +
                        '\x3cspan style="font-size:12px;font-weight:700;color:#1e293b;"\x3e📎 ' + escHtml(item.lampiran_nama || item.lampiran) + '\x3c/span\x3e' +
                        '\x3ca href="' + escHtml(item.lampiran_url) + '" target="_blank" class="btn-aksi-sm btn-detail-ajuan" style="text-decoration:none;padding:5px 10px;"\x3eLihat File\x3c/a\x3e' +
                        '\x3ca href="' + escHtml(item.lampiran_download_url) + '" class="btn-aksi-sm" style="background:#e2e8f0;color:#1e293b;text-decoration:none;padding:5px 10px;"\x3eUnduh\x3c/a\x3e' +
                    '\x3c/div\x3e';
            }

            let infoTambahanHtml = '';
            let boxHargaLainnyaAsetHtml = '';
            let boxKeputusanAsetHtml = '';
            const satuanLabel = (item.satuan && item.satuan !== '-') ? item.satuan : 'Unit';
            if (item.jenis === 'lainnya_aset') {
                infoTambahanHtml =
                    '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3ePrioritas / Target Selesai\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + escHtml(item.prioritas || 'Normal') + (item.tanggal_selesai_fmt && item.tanggal_selesai_fmt !== '-' ? ' • ' + escHtml(item.tanggal_selesai_fmt) : '') + '\x3c/div\x3e\x3c/div\x3e' +
                    '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eJumlah Unit\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + escHtml(item.unit_jumlah || 1) + ' Unit\x3c/div\x3e\x3c/div\x3e';
                boxHargaLainnyaAsetHtml = buatBoxEditHargaHtml(item);

                const stAsetModalLow = String(item.status || 'Menunggu').toLowerCase();
                if (stAsetModalLow === 'menunggu') {
                    const matchRes = cariAsetTidakTerpakaiCocok(item.nama_aset);
                    const jumlahCocok = matchRes.cocok.length;
                    const defaultMode = jumlahCocok > 0 ? 'pilih_aset' : 'pengadaan_baru';
                    const ruangDefault = (item.ruangan_tujuan && item.ruangan_tujuan !== '-' && !String(item.ruangan_tujuan).toLowerCase().includes('gudang'))
                        ? item.ruangan_tujuan
                        : (cTujuan && cTujuan !== '-' ? ('Kantor Cabang ' + cTujuan) : '');

                    let opsiSelectHtml = '\x3coption value=""\x3e— Pilih Unit Aset Tidak Terpakai —\x3c/option\x3e';
                    if (matchRes.cocok.length > 0) {
                        opsiSelectHtml += '\x3coptgroup label="Cocok dengan ' + escHtml(item.nama_aset || 'Aset') + ' (' + matchRes.cocok.length + ' unit)"\x3e';
                        matchRes.cocok.forEach(function (a, idxA) {
                            const selAttr = (idxA === 0 && defaultMode === 'pilih_aset') ? ' selected' : '';
                            opsiSelectHtml += '\x3coption value="' + escHtml(a.aset_id) + '"' + selAttr + '\x3e' +
                                escHtml(a.kode_aset) + ' — ' + escHtml(a.nama_aset) +
                                (a.merk && a.merk !== '-' ? ' (' + escHtml(a.merk) + ')' : '') +
                                ' [' + escHtml(a.cabang) + ' / ' + escHtml(a.ruangan) + ' • ' + escHtml(a.status_aset) + ']\x3c/option\x3e';
                        });
                        opsiSelectHtml += '\x3c/optgroup\x3e';
                    }
                    if (matchRes.lainnya.length > 0) {
                        opsiSelectHtml += '\x3coptgroup label="Aset Tidak Terpakai Lainnya (' + matchRes.lainnya.length + ' unit)"\x3e';
                        matchRes.lainnya.forEach(function (a) {
                            opsiSelectHtml += '\x3coption value="' + escHtml(a.aset_id) + '"\x3e' +
                                escHtml(a.kode_aset) + ' — ' + escHtml(a.nama_aset) +
                                (a.merk && a.merk !== '-' ? ' (' + escHtml(a.merk) + ')' : '') +
                                ' [' + escHtml(a.cabang) + ' / ' + escHtml(a.ruangan) + ' • ' + escHtml(a.status_aset) + ']\x3c/option\x3e';
                        });
                        opsiSelectHtml += '\x3c/optgroup\x3e';
                    }

                    const bannerStokAset = jumlahCocok > 0
                        ? '\x3cdiv style="font-size:12px;color:#065f46;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:8px;padding:8px 10px;margin-bottom:10px;font-weight:600;"\x3e✓ Tersedia \x3cstrong\x3e' + jumlahCocok + ' unit\x3c/strong\x3e aset tidak terpakai untuk \x3cstrong\x3e' + escHtml(item.nama_aset || '-') + '\x3c/strong\x3e. Admin dapat memilih unit secara manual untuk diberikan ke Cabang \x3cstrong\x3e' + escHtml(cTujuan) + '\x3c/strong\x3e.\x3c/div\x3e'
                        : '\x3cdiv style="font-size:12px;color:#92400e;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:8px 10px;margin-bottom:10px;font-weight:600;"\x3e⚠ Aset tidak terpakai untuk \x3cstrong\x3e' + escHtml(item.nama_aset || '-') + '\x3c/strong\x3e berjumlah \x3cstrong\x3e0\x3c/strong\x3e. Otomatis disarankan masuk \x3cstrong\x3ePengadaan Barang Baru\x3c/strong\x3e (sesuai keputusan Admin).\x3c/div\x3e';

                    boxKeputusanAsetHtml =
                        '\x3cdiv class="detail-field-box" style="border-left: 4px solid #1a4f91; background: #f8fafc;"\x3e' +
                            '\x3cdiv class="detail-field-label" style="color:#1a4f91;font-size:12px;margin-bottom:8px;"\x3eKeputusan Admin — Pengajuan Aset Cabang\x3c/div\x3e' +
                            bannerStokAset +
                            '\x3cdiv style="display:flex;flex-direction:column;gap:8px;"\x3e' +
                                '\x3clabel style="display:flex;align-items:flex-start;gap:8px;padding:9px 11px;border:1.5px solid ' + (defaultMode === 'pilih_aset' ? '#1a4f91' : '#cbd5e1') + ';border-radius:8px;background:#fff;cursor:pointer;" id="lbl-keputusan-pilih-aset"\x3e' +
                                    '\x3cinput type="radio" name="keputusan_aset_modal" value="pilih_aset" data-id="' + escHtml(item.id) + '" ' + (defaultMode === 'pilih_aset' ? 'checked' : '') + ' onchange="ubahKeputusanAsetModal(\'pilih_aset\')" style="margin-top:3px;"\x3e' +
                                    '\x3cdiv style="flex:1;"\x3e' +
                                        '\x3cdiv style="font-size:13px;font-weight:700;color:#0f172a;"\x3eBerikan Aset Tidak Terpakai (Pilih Manual)\x3c/div\x3e' +
                                        '\x3cdiv style="font-size:11.5px;color:#64748b;"\x3eUnit aset yang dipilih otomatis dipindahkan ke Cabang ' + escHtml(cTujuan) + ' &amp; statusnya menjadi terpakai.\x3c/div\x3e' +
                                    '\x3c/div\x3e' +
                                '\x3c/label\x3e' +
                                '\x3cdiv id="panel-pilih-aset-modal" style="' + (defaultMode === 'pilih_aset' ? '' : 'display:none;') + 'padding:10px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;"\x3e' +
                                    '\x3cdiv style="font-size:11.5px;font-weight:700;color:#1e3a8a;margin-bottom:5px;"\x3ePilih Unit Aset yang Akan Diberikan ke Cabang ' + escHtml(cTujuan) + ':\x3c/div\x3e' +
                                    '\x3cselect id="select-aset-tidak-terpakai-modal" data-id="' + escHtml(item.id) + '" style="width:100%;padding:8px 10px;border:1.5px solid #93c5fd;border-radius:7px;font-size:12.5px;background:#fff;font-family:inherit;"\x3e' + opsiSelectHtml + '\x3c/select\x3e' +
                                    '\x3cdiv style="margin-top:8px;"\x3e' +
                                        '\x3cdiv style="font-size:11.5px;font-weight:700;color:#1e3a8a;margin-bottom:4px;"\x3eRuangan Penempatan di Cabang ' + escHtml(cTujuan) + ' (Opsional):\x3c/div\x3e' +
                                        '\x3cinput type="text" id="input-ruangan-aset-modal" data-id="' + escHtml(item.id) + '" value="' + escHtml(ruangDefault) + '" placeholder="Mis: Ruang Operasional ' + escHtml(cTujuan) + '" style="width:100%;padding:7px 10px;border:1px solid #cbd5e1;border-radius:7px;font-size:12.5px;font-family:inherit;"\x3e' +
                                    '\x3c/div\x3e' +
                                '\x3c/div\x3e' +
                                '\x3clabel style="display:flex;align-items:flex-start;gap:8px;padding:9px 11px;border:1.5px solid ' + (defaultMode === 'pengadaan_baru' ? '#d97706' : '#cbd5e1') + ';border-radius:8px;background:#fff;cursor:pointer;" id="lbl-keputusan-pengadaan-baru"\x3e' +
                                    '\x3cinput type="radio" name="keputusan_aset_modal" value="pengadaan_baru" data-id="' + escHtml(item.id) + '" ' + (defaultMode === 'pengadaan_baru' ? 'checked' : '') + ' onchange="ubahKeputusanAsetModal(\'pengadaan_baru\')" style="margin-top:3px;"\x3e' +
                                    '\x3cdiv style="flex:1;"\x3e' +
                                        '\x3cdiv style="font-size:13px;font-weight:700;color:#92400e;"\x3ePengadaan Barang Baru\x3c/div\x3e' +
                                        '\x3cdiv style="font-size:11.5px;color:#64748b;"\x3eMasuk keputusan Pengadaan Barang Baru untuk Cabang ' + escHtml(cTujuan) + ' (gunakan kolom Estimasi Harga di bawah bila perlu).\x3c/div\x3e' +
                                    '\x3c/div\x3e' +
                                '\x3c/label\x3e' +
                                '\x3cdiv id="panel-pengadaan-baru-modal" style="' + (defaultMode === 'pengadaan_baru' ? '' : 'display:none;') + 'padding:10px;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;"\x3e' +
                                    '\x3cdiv style="display:grid;grid-template-columns:1fr 1fr;gap:8px;"\x3e' +
                                        '\x3cdiv\x3e' +
                                            '\x3cdiv style="font-size:11.5px;font-weight:700;color:#92400e;margin-bottom:4px;"\x3eVendor / Supplier (Opsional)\x3c/div\x3e' +
                                            '\x3cinput type="text" id="input-vendor-pengadaan-modal" data-id="' + escHtml(item.id) + '" placeholder="Nama vendor pengadaan..." style="width:100%;padding:7px 10px;border:1px solid #fcd34d;border-radius:7px;font-size:12.5px;font-family:inherit;background:#fff;"\x3e' +
                                        '\x3c/div\x3e' +
                                        '\x3cdiv\x3e' +
                                            '\x3cdiv style="font-size:11.5px;font-weight:700;color:#92400e;margin-bottom:4px;"\x3eRuangan Tujuan (Opsional)\x3c/div\x3e' +
                                            '\x3cinput type="text" id="input-ruangan-pengadaan-modal" data-id="' + escHtml(item.id) + '" value="' + escHtml(ruangDefault) + '" placeholder="Ruangan cabang tujuan..." style="width:100%;padding:7px 10px;border:1px solid #fcd34d;border-radius:7px;font-size:12.5px;font-family:inherit;background:#fff;"\x3e' +
                                        '\x3c/div\x3e' +
                                    '\x3c/div\x3e' +
                                    '\x3clabel style="display:flex;align-items:center;gap:7px;margin-top:8px;font-size:12px;font-weight:600;color:#78350f;cursor:pointer;"\x3e' +
                                        '\x3cinput type="checkbox" id="chk-buat-aset-baru-modal" data-id="' + escHtml(item.id) + '"\x3e' +
                                        '\x3cspan\x3eSekaligus tambahkan unit barang baru ke Data Aset Cabang ' + escHtml(cTujuan) + '\x3c/span\x3e' +
                                    '\x3c/label\x3e' +
                                '\x3c/div\x3e' +
                            '\x3c/div\x3e' +
                        '\x3c/div\x3e';
                } else if (item.keputusan_aset === 'pilih_aset' || item.keputusan_aset === 'pengadaan_baru') {
                    const isPengadaan = item.keputusan_aset === 'pengadaan_baru';
                    boxKeputusanAsetHtml =
                        '\x3cdiv class="detail-field-box" style="border-left: 4px solid ' + (isPengadaan ? '#d97706' : '#059669') + '; background: ' + (isPengadaan ? '#fffbeb' : '#ecfdf5') + ';"\x3e' +
                            '\x3cdiv class="detail-field-label" style="color:' + (isPengadaan ? '#92400e' : '#065f46') + ';"\x3eKeputusan Admin\x3c/div\x3e' +
                            '\x3cdiv class="detail-field-val" style="color:' + (isPengadaan ? '#b45309' : '#047857') + ';"\x3e' +
                                (isPengadaan
                                    ? '🛒 Masuk Pengadaan Barang Baru untuk Cabang ' + escHtml(cTujuan)
                                    : '✓ Diberikan Unit Aset Tidak Terpakai (' + escHtml(item.kode_aset || '-') + ') ke Cabang ' + escHtml(cTujuan)) +
                            '\x3c/div\x3e' +
                        '\x3c/div\x3e';
                }
            } else if (item.jenis === 'lainnya_stok') {
                infoTambahanHtml =
                    buatBoxEditHargaHtml(item) +
                    '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eJumlah & Satuan Diminta\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + escHtml(item.unit_jumlah || 1) + ' ' + escHtml(satuanLabel) + '\x3c/div\x3e\x3c/div\x3e';
            } else if (item.jenis === 'permintaan') {
                const stPermLower = String(item.status || 'Menunggu').toLowerCase();
                const qtyDiminta = Math.max(1, Number(item.unit_jumlah || 1));
                const stokSaatIni = (item.stok_saat_ini !== null && item.stok_saat_ini !== undefined) ? Number(item.stok_saat_ini) : null;
                const melebihiStok = stokSaatIni !== null && qtyDiminta > stokSaatIni;

                if (stPermLower === 'menunggu') {
                    const stokKosongModal = stokSaatIni !== null && stokSaatIni <= 0;
                    const defaultAcc = (stokSaatIni !== null && stokSaatIni > 0) ? Math.min(qtyDiminta, stokSaatIni) : qtyDiminta;
                    const stokInfoHtml = stokSaatIni !== null
                        ? '\x3cdiv style="font-size:12px;margin-top:4px;color:' + (stokKosongModal ? '#dc2626' : (melebihiStok ? '#b45309' : '#475569')) + ';font-weight:700;"\x3eStok Gudang Saat Ini: ' + escHtml(stokSaatIni) + ' ' + escHtml(satuanLabel) + '\x3c/div\x3e' +
                          (stokKosongModal
                              ? '\x3cdiv style="font-size:11.5px;margin-top:4px;color:#b91c1c;background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:5px 8px;font-weight:700;"\x3e⛔ Stok gudang saat ini 0 (habis). Pengajuan tidak bisa di-ACC sebelum dilakukan restok.\x3c/div\x3e'
                              : (melebihiStok ? '\x3cdiv style="font-size:11.5px;margin-top:4px;color:#b45309;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:5px 8px;"\x3e⚠ Permintaan melebihi stok tersedia. Tentukan jumlah ACC yang mau diberikan di samping.\x3c/div\x3e' : ''))
                        : '\x3cdiv style="font-size:11.5px;margin-top:4px;color:#64748b;"\x3eItem non-katalog / belum tertaut Data Stok\x3c/div\x3e';
                    const boxKananPermHtml = stokKosongModal
                        ? '\x3cdiv class="detail-field-box" style="border-left: 3px solid #dc2626; background:#fef2f2;"\x3e' +
                              '\x3cdiv class="detail-field-label" style="color:#991b1b;"\x3eStatus Persetujuan (ACC)\x3c/div\x3e' +
                              '\x3cdiv class="detail-field-val" style="color:#b91c1c;margin-top:4px;"\x3e⛔ Tidak Bisa ACC (Stok 0)\x3c/div\x3e' +
                              '\x3cdiv style="font-size:11.5px;color:#991b1b;margin-top:5px;"\x3eSilakan tambah stok terlebih dahulu di menu Data Stok agar pengajuan ini dapat disetujui.\x3c/div\x3e' +
                          '\x3c/div\x3e'
                        : '\x3cdiv class="detail-field-box" style="border-left: 3px solid #059669; background:#f0fdf4;"\x3e' +
                              '\x3cdiv class="detail-field-label" style="color:#065f46;"\x3eJumlah Barang Disetujui (ACC Admin)\x3c/div\x3e' +
                              '\x3cdiv style="display:flex;align-items:center;gap:8px;margin-top:6px;"\x3e' +
                                  '\x3cinput type="number" id="input-jumlah-disetujui-modal" data-id="' + escHtml(item.id) + '" min="1" step="1" value="' + escHtml(defaultAcc) + '" style="width:120px;padding:7px 10px;border:1.5px solid #10b981;border-radius:8px;font-size:14px;font-weight:800;color:#065f46;background:#fff;font-family:inherit;"\x3e' +
                                  '\x3cspan style="font-size:13px;font-weight:700;color:#065f46;"\x3e' + escHtml(satuanLabel) + '\x3c/span\x3e' +
                              '\x3c/div\x3e' +
                              '\x3cdiv style="font-size:11px;color:#047857;margin-top:5px;"\x3eAdmin bebas menentukan jumlah yang diberikan. Stok gudang berkurang sesuai jumlah ACC ini.\x3c/div\x3e' +
                          '\x3c/div\x3e';
                    infoTambahanHtml =
                        '\x3cdiv class="detail-field-box" style="border-left: 3px solid ' + (stokKosongModal ? '#dc2626' : (melebihiStok ? '#f59e0b' : '#64748b')) + ';"\x3e' +
                            '\x3cdiv class="detail-field-label"\x3eJumlah Diminta User &amp; Stok Gudang\x3c/div\x3e' +
                            '\x3cdiv class="detail-field-val"\x3eDiminta: ' + escHtml(qtyDiminta) + ' ' + escHtml(satuanLabel) + '\x3c/div\x3e' +
                            stokInfoHtml +
                        '\x3c/div\x3e' +
                        boxKananPermHtml;
                } else {
                    const isHargaAda = item.nilai_estimasi && Number(item.nilai_estimasi) > 0;
                    const labelBoxKiri = isHargaAda ? 'Harga / Estimasi Harga' : 'Prioritas Pengajuan Stok';
                    const valBoxKiri = isHargaAda ? (item.nilai_estimasi_fmt || 'Rp 0') : (item.prioritas || 'Normal');
                    const accInfoHtml = (item.jumlah_disetujui !== null && item.jumlah_disetujui !== undefined)
                        ? '\x3cdiv style="font-size:13px;color:#047857;font-weight:800;margin-top:4px;"\x3eDisetujui Admin (ACC): ' + escHtml(item.jumlah_disetujui) + ' ' + escHtml(satuanLabel) + '\x3c/div\x3e'
                        : '';
                    infoTambahanHtml =
                        '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3e' + escHtml(labelBoxKiri) + '\x3c/div\x3e\x3cdiv class="detail-field-val" style="color:#047857;"\x3e' + escHtml(valBoxKiri) + '\x3c/div\x3e\x3c/div\x3e' +
                        '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eJumlah Diminta &amp; Disetujui\x3c/div\x3e\x3cdiv class="detail-field-val"\x3eDiminta: ' + escHtml(qtyDiminta) + ' ' + escHtml(satuanLabel) + '\x3c/div\x3e' + accInfoHtml + '\x3c/div\x3e';
                }
            } else if (item.jenis === 'peleburan') {
                infoTambahanHtml =
                    '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eMetode & Estimasi Nilai\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + escHtml(item.metode_peleburan || '-') + ' (' + escHtml(item.nilai_estimasi_fmt) + ')\x3c/div\x3e\x3c/div\x3e' +
                    '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eNo. Berita Acara\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + escHtml(item.no_berita_acara || '-') + '\x3c/div\x3e\x3c/div\x3e';
            } else if (item.jenis === 'servis') {
                const stServisLower = String(item.status || 'Menunggu').toLowerCase();
                if (stServisLower === 'menunggu' || stServisLower === 'disetujui') {
                    const teknisiVal = (item.teknisi && item.teknisi !== '-') ? item.teknisi : '';
                    const biayaVal = (item.nilai_estimasi && Number(item.nilai_estimasi) > 0) ? String(Math.round(Number(item.nilai_estimasi))) : '';
                    const tglBerikutVal = (item.tanggal_selesai && item.tanggal_selesai !== '-') ? item.tanggal_selesai : '';
                    infoTambahanHtml =
                        '\x3cdiv class="detail-field-box" style="border-left: 3px solid #f59e0b;"\x3e' +
                            '\x3cdiv class="detail-field-label"\x3eNama Teknisi &amp; Biaya Servis (Rp)\x3c/div\x3e' +
                            '\x3cdiv style="display:flex;gap:8px;margin-top:6px;flex-wrap:wrap;"\x3e' +
                                '\x3cinput type="text" id="input-servis-teknisi-modal" data-id="' + escHtml(item.id) + '" value="' + escHtml(teknisiVal) + '" placeholder="Nama Teknisi / Vendor Servis" style="flex:1;min-width:130px;padding:7px 10px;border:1px solid #cbd5e1;border-radius:7px;font-size:12.5px;font-family:inherit;"\x3e' +
                                '\x3cinput type="number" id="input-servis-biaya-modal" data-id="' + escHtml(item.id) + '" value="' + escHtml(biayaVal) + '" min="0" placeholder="Biaya (Rp)" style="width:135px;padding:7px 10px;border:1px solid #cbd5e1;border-radius:7px;font-size:12.5px;font-family:inherit;"\x3e' +
                            '\x3c/div\x3e' +
                        '\x3c/div\x3e' +
                        '\x3cdiv class="detail-field-box" style="border-left: 3px solid #2563eb;"\x3e' +
                            '\x3cdiv class="detail-field-label"\x3eJadwal Servis Berikutnya (Opsional)\x3c/div\x3e' +
                            '\x3cinput type="date" id="input-servis-tanggal-modal" data-id="' + escHtml(item.id) + '" value="' + escHtml(tglBerikutVal) + '" style="width:100%;margin-top:6px;padding:7px 10px;border:1px solid #cbd5e1;border-radius:7px;font-size:12.5px;font-family:inherit;"\x3e' +
                            '\x3cdiv style="font-size:11px;color:#64748b;margin-top:5px;"\x3eACC otomatis ubah status aset ke \x3cstrong\x3ePerbaikan\x3c/strong\x3e; Tandai Selesai kembalikan ke \x3cstrong\x3eBaik\x3c/strong\x3e.\x3c/div\x3e' +
                        '\x3c/div\x3e';
                } else {
                    infoTambahanHtml =
                        '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eTeknisi & Estimasi Biaya\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + escHtml(item.teknisi || '-') + ' (' + escHtml(item.nilai_estimasi_fmt) + ')\x3c/div\x3e\x3c/div\x3e' +
                        '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eTarget Selesai / Servis Berikutnya\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + escHtml(item.tanggal_selesai_fmt || '-') + '\x3c/div\x3e\x3c/div\x3e';
                }
            }

            const isStokModal = (item.jenis === 'permintaan' || item.jenis === 'lainnya_stok');
            const labelBarangModal = isStokModal ? 'Nama Barang Stok & Kategori' : 'Nama Aset & Kategori';
            const labelKodeModal = isStokModal ? 'Kode Barang Stok' : 'Kode Aset';

            bodyEl.innerHTML =
                '\x3cdiv class="detail-grid-2"\x3e' +
                    '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eUser Pemohon\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + escHtml(item.pemohon || '-') + (item.divisi && item.divisi !== '-' ? ' (' + escHtml(item.divisi) + ')' : '') + '\x3c/div\x3e\x3c/div\x3e' +
                    '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eStatus Saat Ini\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + buatBadgeStatusHtml(item.status) + '\x3c/div\x3e\x3c/div\x3e' +
                '\x3c/div\x3e' +
                '\x3cdiv class="detail-grid-2"\x3e' +
                    '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3e' + labelBarangModal + '\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + escHtml(item.nama_aset || '-') + ' • ' + escHtml(item.kategori_nama || '-') + '\x3c/div\x3e\x3c/div\x3e' +
                    '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3e' + labelKodeModal + '\x3c/div\x3e\x3cdiv class="detail-field-val" style="color:var(--primary-color);"\x3e' + escHtml(item.kode_aset || '-') + '\x3c/div\x3e\x3c/div\x3e' +
                '\x3c/div\x3e' +
                '\x3cdiv class="detail-grid-2"\x3e' +
                    '\x3cdiv class="detail-field-box" style="border-left: 3px solid #64748b;"\x3e\x3cdiv class="detail-field-label"\x3eDari (Ruangan & Cabang Asal)\x3c/div\x3e\x3cdiv class="detail-field-val"\x3e' + escHtml(rAsal) + ' — Cabang ' + escHtml(cAsal) + '\x3c/div\x3e\x3c/div\x3e' +
                    '\x3cdiv class="detail-field-box" style="border-left: 3px solid #10b981;"\x3e\x3cdiv class="detail-field-label"\x3eKe (Ruangan & Cabang Tujuan)\x3c/div\x3e\x3cdiv class="detail-field-val" style="color:#047857;"\x3e' + escHtml(rTujuan) + ' — Cabang ' + escHtml(cTujuan) + '\x3c/div\x3e\x3c/div\x3e' +
                '\x3c/div\x3e' +
                (infoTambahanHtml ? '\x3cdiv class="detail-grid-2"\x3e' + infoTambahanHtml + '\x3c/div\x3e' : '') +
                boxKeputusanAsetHtml +
                boxHargaLainnyaAsetHtml +
                '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eDeskripsi / Alasan Pengajuan User\x3c/div\x3e\x3cdiv class="detail-field-val" style="font-weight:500;line-height:1.5;"\x3e' + escHtml(item.keterangan || '-') + '\x3c/div\x3e\x3c/div\x3e' +
                '\x3cdiv class="detail-field-box"\x3e\x3cdiv class="detail-field-label"\x3eLampiran Bukti / File\x3c/div\x3e\x3cdiv class="detail-field-val" style="margin-top:4px;"\x3e' + lampiranHtml + '\x3c/div\x3e\x3c/div\x3e' +
                '\x3cdiv class="detail-field-box"\x3e' +
                    '\x3cdiv class="detail-field-label"\x3eCatatan Admin (Opsional)\x3c/div\x3e' +
                    '\x3cinput type="text" id="input-catatan-admin-modal" value="' + escHtml(item.catatan_admin || '') + '" placeholder="Tambahkan catatan persetujuan atau alasan penolakan..." style="width:100%;margin-top:5px;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;font-family:inherit;"\x3e' +
                '\x3c/div\x3e';

            const stLower = String(item.status || 'Menunggu').toLowerCase();
            const isStokNolPermintaan = (item.jenis === 'permintaan')
                && (item.stok_saat_ini !== null && item.stok_saat_ini !== undefined && Number(item.stok_saat_ini) <= 0);
            let aksiModalHtml = '';
            if (stLower === 'menunggu') {
                const tombolTerimaModal = isStokNolPermintaan
                    ? '\x3cbutton type="button" class="btn" disabled title="Stok barang saat ini 0 — tidak bisa di-ACC" style="background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;cursor:not-allowed;opacity:0.85;"\x3e⛔ Stok 0 — Tidak Bisa ACC\x3c/button\x3e'
                    : '\x3cbutton type="button" class="btn btn-terima-ajuan" data-id="' + escHtml(item.id) + '" onclick="eksekusiVerifikasiPengajuan(this.dataset.id, \'Disetujui\', this)"\x3e✓ Terima (ACC) Pengajuan\x3c/button\x3e';
                aksiModalHtml =
                    '\x3cdiv style="display:flex;gap:8px;flex-wrap:wrap;"\x3e' +
                        '\x3cbutton type="button" class="btn btn-tolak-ajuan" data-id="' + escHtml(item.id) + '" onclick="eksekusiVerifikasiPengajuan(this.dataset.id, \'Ditolak\', this)"\x3e✕ Tolak Pengajuan\x3c/button\x3e' +
                        tombolTerimaModal +
                    '\x3c/div\x3e';
            } else if (stLower === 'disetujui' && (item.jenis === 'lainnya_aset' || item.jenis === 'lainnya_stok' || item.jenis === 'servis')) {
                aksiModalHtml =
                    '\x3cdiv style="display:flex;gap:8px;flex-wrap:wrap;"\x3e' +
                        '\x3cbutton type="button" class="btn" style="background:#2563eb;color:#fff;" data-id="' + escHtml(item.id) + '" onclick="eksekusiVerifikasiPengajuan(this.dataset.id, \'Selesai\', this)"\x3e✓ Tandai Selesai\x3c/button\x3e' +
                    '\x3c/div\x3e';
            } else {
                aksiModalHtml = '\x3cspan style="font-size:12.5px;color:#64748b;font-weight:700;"\x3ePengajuan ini telah diverifikasi (' + escHtml(item.status) + ').\x3c/span\x3e';
            }

            footerEl.innerHTML =
                '\x3cbutton type="button" class="btn" style="background:#e2e8f0;color:#1e293b;" onclick="tutupModalDetailPengajuan()"\x3eTutup\x3c/button\x3e' +
                aksiModalHtml;

            modal.classList.add('show');
        };

        window.ubahKeputusanAsetModal = function (mode) {
            const pPilih = document.getElementById('panel-pilih-aset-modal');
            const pPengadaan = document.getElementById('panel-pengadaan-baru-modal');
            const lblPilih = document.getElementById('lbl-keputusan-pilih-aset');
            const lblPengadaan = document.getElementById('lbl-keputusan-pengadaan-baru');
            if (pPilih) pPilih.style.display = mode === 'pilih_aset' ? 'block' : 'none';
            if (pPengadaan) pPengadaan.style.display = mode === 'pengadaan_baru' ? 'block' : 'none';
            if (lblPilih) lblPilih.style.borderColor = mode === 'pilih_aset' ? '#1a4f91' : '#cbd5e1';
            if (lblPengadaan) lblPengadaan.style.borderColor = mode === 'pengadaan_baru' ? '#d97706' : '#cbd5e1';
        };

        window.tutupModalDetailPengajuan = function () {
            const modal = document.getElementById('modalDetailPengajuan');
            if (modal) modal.classList.remove('show');
            idPengajuanSedangDibuka = null;
        };

        window.eksekusiVerifikasiPengajuan = async function (idAjuan, statusTarget, btnEl) {
            const item = daftarPengajuanGlobal.find(function (x) { return String(x.id) === String(idAjuan); });
            if (!item) return;

            const catatanInput = document.getElementById('input-catatan-admin-modal');
            const catatanVal = catatanInput ? catatanInput.value.trim() : (item.catatan_admin || '');
            const hargaInput = document.getElementById('input-harga-pengajuan-modal');
            const payloadVerifikasi = {
                status: statusTarget,
                catatan_admin: catatanVal
            };
            if (
                String(item.status || '').toLowerCase() === 'menunggu'
                && hargaInput
                && String(hargaInput.dataset.id || '') === String(idAjuan)
            ) {
                payloadVerifikasi.nilai_estimasi = parseAngkaHargaInput(hargaInput.value);
            }
            if (item.jenis === 'lainnya_aset' && statusTarget === 'Disetujui' && String(item.status || '').toLowerCase() === 'menunggu') {
                const radioKeputusan = document.querySelector('input[name="keputusan_aset_modal"]:checked');
                if (radioKeputusan && String(radioKeputusan.dataset.id || '') === String(idAjuan)) {
                    const modeKeputusan = radioKeputusan.value;
                    payloadVerifikasi.keputusan_aset = modeKeputusan;
                    if (modeKeputusan === 'pilih_aset') {
                        const selAset = document.getElementById('select-aset-tidak-terpakai-modal');
                        const asetDipilihVal = selAset ? parseInt(selAset.value, 10) : 0;
                        if (!asetDipilihVal || isNaN(asetDipilihVal)) {
                            alert('Silakan pilih unit Aset Tidak Terpakai yang akan diberikan ke cabang, atau pilih opsi Pengadaan Barang Baru.');
                            if (selAset) selAset.focus();
                            return;
                        }
                        payloadVerifikasi.aset_terpilih_id = asetDipilihVal;
                        const ruangAsetIn = document.getElementById('input-ruangan-aset-modal');
                        if (ruangAsetIn && ruangAsetIn.value.trim() !== '') {
                            payloadVerifikasi.ruangan_tujuan = ruangAsetIn.value.trim();
                        }
                    } else if (modeKeputusan === 'pengadaan_baru') {
                        const vendorIn = document.getElementById('input-vendor-pengadaan-modal');
                        const ruangPengIn = document.getElementById('input-ruangan-pengadaan-modal');
                        const chkBuat = document.getElementById('chk-buat-aset-baru-modal');
                        if (vendorIn && vendorIn.value.trim() !== '') {
                            payloadVerifikasi.vendor_pengadaan = vendorIn.value.trim();
                        }
                        if (ruangPengIn && ruangPengIn.value.trim() !== '') {
                            payloadVerifikasi.ruangan_tujuan = ruangPengIn.value.trim();
                        }
                        payloadVerifikasi.buat_aset_baru = !!(chkBuat && chkBuat.checked);
                    }
                }
            }
            if (item.jenis === 'permintaan' && statusTarget === 'Disetujui') {
                const jmlAccInput = document.getElementById('input-jumlah-disetujui-modal');
                if (jmlAccInput && String(jmlAccInput.dataset.id || '') === String(idAjuan)) {
                    const jmlAccParsed = parseInt(jmlAccInput.value, 10);
                    if (isNaN(jmlAccParsed) || jmlAccParsed < 1) {
                        alert('Masukkan jumlah barang yang disetujui (ACC) minimal 1.');
                        jmlAccInput.focus();
                        return;
                    }
                    payloadVerifikasi.jumlah_disetujui = jmlAccParsed;
                }
            }
            if (item.jenis === 'servis') {
                const teknisiInput = document.getElementById('input-servis-teknisi-modal');
                const biayaInput = document.getElementById('input-servis-biaya-modal');
                const tglServisInput = document.getElementById('input-servis-tanggal-modal');
                if (teknisiInput && String(teknisiInput.dataset.id || '') === String(idAjuan) && teknisiInput.value.trim() !== '') {
                    payloadVerifikasi.teknisi = teknisiInput.value.trim();
                }
                if (biayaInput && String(biayaInput.dataset.id || '') === String(idAjuan) && biayaInput.value.trim() !== '') {
                    const biayaNum = parseAngkaHargaInput(biayaInput.value);
                    payloadVerifikasi.biaya_servis = biayaNum;
                    payloadVerifikasi.nilai_estimasi = biayaNum;
                }
                if (tglServisInput && String(tglServisInput.dataset.id || '') === String(idAjuan) && tglServisInput.value.trim() !== '') {
                    payloadVerifikasi.tanggal_selesai = tglServisInput.value.trim();
                }
            }

            const teksAwal = btnEl ? btnEl.textContent : '';
            if (btnEl) {
                btnEl.disabled = true;
                btnEl.textContent = 'Memproses...';
            }

            try {
                const res = await fetch(item.status_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF_TOKEN_PENGAJUAN
                    },
                    body: JSON.stringify(payloadVerifikasi)
                });

                const data = await res.json();
                if (data && data.success) {
                    if (Array.isArray(data.aset_tidak_terpakai)) {
                        daftarAsetTidakTerpakaiGlobal = data.aset_tidak_terpakai;
                    }
                    if (data.item) {
                        const idx = daftarPengajuanGlobal.findIndex(function (x) { return String(x.id) === String(idAjuan); });
                        if (idx !== -1) {
                            daftarPengajuanGlobal[idx] = data.item;
                        }
                    } else {
                        item.status = statusTarget;
                        item.catatan_admin = catatanVal;
                    }

                    window.renderSemuaTabelPengajuan();
                    window.tutupModalDetailPengajuan();

                    const toastEl = document.getElementById('toast-status-pengajuan');
                    const teksToast = document.getElementById('teks-toast-pengajuan');
                    if (toastEl && teksToast) {
                        teksToast.textContent = data.message || ('Status pengajuan berhasil diperbarui menjadi ' + statusTarget);
                        toastEl.style.display = 'flex';
                        setTimeout(function () { toastEl.style.display = 'none'; }, 4000);
                    }
                } else {
                    alert((data && data.message) ? data.message : 'Gagal memperbarui status pengajuan.');
                    if (btnEl) {
                        btnEl.disabled = false;
                        btnEl.textContent = teksAwal;
                    }
                }
            } catch (err) {
                alert('Terjadi kesalahan jaringan saat memverifikasi pengajuan.');
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.textContent = teksAwal;
                }
            }
        };

        function sinkronkanModalDetailRealtime(itemSebelum, itemSesudah) {
            if (!itemSesudah) return;
            const modal = document.getElementById('modalDetailPengajuan');
            if (!modal || !modal.classList.contains('show')) return;

            const statusBerubah = !itemSebelum || String(itemSebelum.status || '') !== String(itemSesudah.status || '');
            const hargaBerubah = !itemSebelum || Number(itemSebelum.nilai_estimasi || 0) !== Number(itemSesudah.nilai_estimasi || 0);
            const catatanBerubah = !itemSebelum || String(itemSebelum.catatan_admin || '') !== String(itemSesudah.catatan_admin || '');

            if (statusBerubah) {
                const catatanEl = document.getElementById('input-catatan-admin-modal');
                const catatanSedangKetik = catatanEl && document.activeElement === catatanEl ? catatanEl.value : null;
                window.bukaModalDetailPengajuan(itemSesudah.id);
                if (catatanSedangKetik !== null) {
                    const catatanBaruEl = document.getElementById('input-catatan-admin-modal');
                    if (catatanBaruEl) catatanBaruEl.value = catatanSedangKetik;
                }
                const fbEl = document.getElementById('feedback-harga-pengajuan-modal');
                if (fbEl) {
                    fbEl.classList.remove('is-error');
                    fbEl.textContent = '✓ Status pengajuan diperbarui secara real-time.';
                }
                return;
            }

            if (hargaBerubah) {
                const lockedValEl = document.getElementById('display-harga-terkunci-modal');
                const inputHargaEl = document.getElementById('input-harga-pengajuan-modal');
                const fbEl = document.getElementById('feedback-harga-pengajuan-modal');
                if (lockedValEl) {
                    lockedValEl.textContent = itemSesudah.nilai_estimasi_fmt || ('Rp ' + formatAngkaRibuanId(itemSesudah.nilai_estimasi || 0));
                    lockedValEl.classList.add('rt-flash');
                    setTimeout(function () { lockedValEl.classList.remove('rt-flash'); }, 1400);
                    if (fbEl) {
                        fbEl.classList.remove('is-error');
                        fbEl.textContent = '✓ Harga diperbarui secara real-time oleh Master Admin.';
                    }
                } else if (inputHargaEl && document.activeElement !== inputHargaEl) {
                    inputHargaEl.value = formatAngkaRibuanId(itemSesudah.nilai_estimasi || 0);
                    if (fbEl) {
                        fbEl.classList.remove('is-error');
                        fbEl.textContent = '✓ Harga diperbarui secara real-time.';
                    }
                }
            }

            if (catatanBerubah) {
                const catatanEl = document.getElementById('input-catatan-admin-modal');
                if (catatanEl && document.activeElement !== catatanEl) {
                    catatanEl.value = itemSesudah.catatan_admin || '';
                }
            }
        }

        let sedangPollingPengajuan = false;
        async function pollDataPengajuanRealtime() {
            if (sedangPollingPengajuan || document.hidden || !URL_POLL_PENGAJUAN) return;
            sedangPollingPengajuan = true;

            try {
                const urlPoll = new URL(URL_POLL_PENGAJUAN, window.location.origin);
                urlPoll.searchParams.set('_poll_pengajuan_rt', Date.now());

                const res = await fetch(urlPoll.toString(), {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Cache-Control': 'no-cache'
                    }
                });

                if (res.ok) {
                    const data = await res.json();
                    if (data && data.success && Array.isArray(data.items)) {
                        if (Array.isArray(data.aset_tidak_terpakai)) {
                            daftarAsetTidakTerpakaiGlobal = data.aset_tidak_terpakai;
                        }
                        const setIdLama = new Set(daftarPengajuanGlobal.map(function (x) { return String(x.id); }));
                        const itemBaruMasuk = data.items.filter(function (x) { return !setIdLama.has(String(x.id)); });
                        const itemModalSebelum = idPengajuanSedangDibuka !== null
                            ? daftarPengajuanGlobal.find(function (x) { return String(x.id) === String(idPengajuanSedangDibuka); })
                            : null;

                        const jsonLama = JSON.stringify(daftarPengajuanGlobal);
                        const jsonBaru = JSON.stringify(data.items);

                        if (jsonLama !== jsonBaru) {
                            daftarPengajuanGlobal = data.items;
                            window.renderSemuaTabelPengajuan();

                            if (idPengajuanSedangDibuka !== null) {
                                const itemModalSesudah = daftarPengajuanGlobal.find(function (x) { return String(x.id) === String(idPengajuanSedangDibuka); });
                                if (itemModalSesudah && JSON.stringify(itemModalSebelum) !== JSON.stringify(itemModalSesudah)) {
                                    sinkronkanModalDetailRealtime(itemModalSebelum, itemModalSesudah);
                                }
                            }

                            if (itemBaruMasuk.length > 0) {
                                const baru = itemBaruMasuk[0];
                                const banner = document.getElementById('banner-pengajuan-baru');
                                const teksBanner = document.getElementById('teks-banner-pengajuan-baru');
                                if (banner && teksBanner) {
                                    teksBanner.textContent = 'Pengajuan baru masuk: ' + (baru.nomor_pengajuan || '') + ' (' + (baru.pemohon || 'User') + ')';
                                    banner.classList.add('show');
                                    setTimeout(function () { banner.classList.remove('show'); }, 4500);
                                }
                            }
                        }
                    }
                }
            } catch (e) {
            } finally {
                sedangPollingPengajuan = false;
            }
        }

        window.sinkronkanStatusAksesPengajuan = function (perms) {
            const jenis = window.jenisPengajuanAktif || 'lainnya_aset';
            const namaLabel = NAMA_KATEGORI_PENGAJUAN[jenis] || 'Pengajuan';

            const subKeys = ['pengajuan_lainnya_aset', 'pengajuan_perpindahan', 'pengajuan_peleburan', 'pengajuan_servis', 'pengajuan_permintaan', 'pengajuan_lainnya_stok'];
            const adaSubBoleh = subKeys.some(function (sk) { return perms && perms[sk] ? !!perms[sk].view : true; });
            const menuUtamaBoleh = (perms && perms.pengajuan ? !!perms.pengajuan.view : true) && adaSubBoleh;
            const subIniBoleh = menuUtamaBoleh && (jenis === 'semua' || (perms && perms['pengajuan_' + jenis] ? !!perms['pengajuan_' + jenis].view : true));

            const barTombol = document.getElementById('bar-tombol-pengajuan');
            if (barTombol) {
                barTombol.style.display = menuUtamaBoleh ? 'grid' : 'none';
            }

            const toolbarEl = document.getElementById('toolbar-filter-pengajuan');
            if (toolbarEl) {
                toolbarEl.style.display = subIniBoleh ? 'flex' : 'none';
            }

            const boxDicabut = document.getElementById('box-akses-pengajuan-dicabut');
            const judulDicabut = document.getElementById('judul-akses-pengajuan-dicabut');
            const pesanDicabut = document.getElementById('pesan-akses-pengajuan-dicabut');

            if (!subIniBoleh) {
                document.querySelectorAll('.pengajuan-section').forEach(function (sec) { sec.classList.remove('active'); });
                if (boxDicabut) boxDicabut.classList.add('active');
                if (judulDicabut) {
                    judulDicabut.textContent = menuUtamaBoleh
                        ? 'Hak Akses ' + namaLabel + ' Dicabut'
                        : 'Hak Akses Menu Pengajuan Dicabut';
                }
                if (pesanDicabut) {
                    pesanDicabut.textContent = menuUtamaBoleh
                        ? 'Master Admin telah menutup / menonaktifkan akses pada menu ' + namaLabel + ' untuk role Anda secara real-time. Silakan pilih kategori pengajuan lain yang masih tersedia atau kembali ke Dashboard.'
                        : 'Master Admin telah menutup seluruh akses pada menu Pengajuan untuk role Anda secara real-time.';
                }
            } else {
                if (boxDicabut) boxDicabut.classList.remove('active');
                document.querySelectorAll('.pengajuan-section').forEach(function (sec) {
                    sec.classList.toggle('active', sec.getAttribute('data-section-jenis') === jenis);
                });
            }
        };

        window.bukaTabPengajuan = function (jenis, updateUrl = true) {
            if (jenis === 'peminjaman' || jenis === 'lainnya' || jenis === 'pengajuan_aset' || jenis === 'aset') {
                jenis = 'lainnya_aset';
            } else if (jenis === 'stok_lainnya') {
                jenis = 'lainnya_stok';
            }
            if (jenis !== 'semua' && DAFTAR_JENIS_VALID_JS.indexOf(jenis) === -1) {
                jenis = 'lainnya_aset';
            }

            window.jenisPengajuanAktif = jenis;

            document.querySelectorAll('.btn-tab-pengajuan').forEach(function (btn) {
                btn.classList.toggle('active', btn.getAttribute('data-tab-jenis') === jenis);
            });

            document.querySelectorAll('.submenu-pengajuan-btn').forEach(function (subBtn) {
                subBtn.classList.toggle('active', subBtn.getAttribute('data-jenis') === jenis);
            });

            const wrapSidebar = document.getElementById('wrap-menu-pengajuan');
            if (wrapSidebar) {
                wrapSidebar.classList.add('open');
            }

            const permsSaatIni = window.__adminCurrentPerms || null;
            if (permsSaatIni) {
                window.sinkronkanStatusAksesPengajuan(permsSaatIni);
            } else {
                document.querySelectorAll('.pengajuan-section').forEach(function (sec) {
                    sec.classList.toggle('active', sec.getAttribute('data-section-jenis') === jenis);
                });
            }

            perbaruiKpiDanBadgeMerah();

            if (updateUrl && window.history && window.history.replaceState) {
                const urlBaru = new URL(window.location.href);
                urlBaru.searchParams.delete('pengajuan');
                urlBaru.searchParams.set('jenis', jenis);
                window.history.replaceState({ jenis: jenis }, '', urlBaru.toString());
            }
        };

        document.addEventListener('DOMContentLoaded', function () {
            window.renderSemuaTabelPengajuan();
            const params = new URLSearchParams(window.location.search);
            const jenisAwal = params.get('jenis') || params.get('pengajuan') || window.jenisPengajuanAktif;
            window.bukaTabPengajuan(jenisAwal, false);
            setInterval(pollDataPengajuanRealtime, 2000);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) pollDataPengajuanRealtime();
            });
        });
    </script>
</body>

</html>
