<style>
    :root {
        --primary-color: #1a4f91;
        --secondary-color: #10b981;
        --warning-color: #f59e0b;
        --danger-color: #ef4444;
        --bg-light: #f8fafc;
        --text-color: #000;
        --text-muted: rgba(0, 0, 0, 0.45);
        --border-color: rgba(0, 0, 0, 0.15);
        --sidebar-width: 270px;
    }

    sidebar {
        width: var(--sidebar-width);
        background-color: #ffffff;
        border-right: 1px solid var(--border-color);
        display: flex;
        flex-direction: column;
        position: fixed;
        top: 0;
        bottom: 0;
        left: 0;
        z-index: 100;
        overflow-y: auto;
        transition: transform 0.3s ease;
    }

    .sidebar-brand {
        display: flex;
        align-items: center;
        padding: 20px;
        gap: 12px;
    }

    .brand-logo {
        background-color: transparent;
        width: 88px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        overflow: hidden;
        flex-shrink: 0;
    }

    .brand-logo img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        display: block;
    }

    .brand-text span {
        display: block;
    }

    .brand-text .sistem {
        font-weight: 800;
        font-size: 18px;
    }

    .brand-text .master-admin {
        font-size: 13px;
        color: var(--text-muted);
    }

    .sidebar-menu {
        padding: 10px 20px;
        flex-grow: 1;
    }

    .menu-section-title {
        font-size: 12px;
        font-weight: 700;
        color: rgba(0, 0, 0, 0.35);
        margin: 15px 0 8px 0;
        letter-spacing: 0.5px;
    }

    .menu-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        color: var(--text-muted);
        text-decoration: none;
        border-radius: 8px;
        font-weight: 500;
        font-size: 14px;
        margin-bottom: 4px;
        transition: background 0.2s, color 0.2s;
    }

    .menu-item svg {
        width: 20px;
        height: 20px;
        fill: currentColor;
        flex-shrink: 0;
    }

    .menu-item:hover, .menu-item.active {
        background-color: var(--primary-color);
        color: #fff;
    }

    .notif-badge {
        margin-left: auto;
        background-color: #ef4444;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
        box-shadow: 0 2px 4px rgba(239, 68, 68, 0.35);
        transition: transform 0.25s ease, opacity 0.25s ease;
    }

    .menu-item:hover .notif-badge,
    .menu-item.active .notif-badge {
        box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.9);
    }

    .notif-dot {
        margin-left: auto;
        width: 10px;
        height: 10px;
        background-color: #ef4444;
        border-radius: 50%;
        display: inline-block;
        box-shadow: 0 0 6px rgba(239, 68, 68, 0.6);
    }

    .menu-item:hover .notif-dot,
    .menu-item.active .notif-dot {
        box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.9);
    }

    .sidebar-user {
        padding: 15px 20px;
        border-top: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        gap: 12px;
        background: #fff;
    }

    .user-avatar {
        background-color: var(--primary-color);
        color: #fff;
        font-family: 'Coda Caption', sans-serif;
        font-size: 18px;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .user-info {
        overflow: hidden;
    }

    .user-info .user-name {
        font-size: 14px;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .user-info .user-role {
        font-size: 12px;
        color: var(--text-muted);
    }

    .perm-readonly-banner {
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-left: 4px solid #f59e0b;
        color: #92400e;
        padding: 12px 16px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        box-shadow: 0 2px 6px rgba(245, 158, 11, 0.08);
    }

    .perm-revoked-overlay {
        position: fixed;
        top: 0;
        left: var(--sidebar-width);
        right: 0;
        bottom: 0;
        background: rgba(248, 250, 252, 0.96);
        backdrop-filter: blur(4px);
        z-index: 9998;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 25px;
    }

    .perm-revoked-card {
        background: #fff;
        border: 1px solid #fecaca;
        border-top: 5px solid #ef4444;
        border-radius: 18px;
        padding: 36px 40px;
        max-width: 480px;
        width: 100%;
        text-align: center;
        box-shadow: 0 15px 35px rgba(239, 68, 68, 0.12);
    }

    .perm-rt-toast {
        position: fixed;
        bottom: 24px;
        right: 24px;
        background: #0f172a;
        color: #fff;
        padding: 13px 18px;
        border-radius: 12px;
        border-left: 4px solid #38bdf8;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.25);
        z-index: 99999;
        display: flex;
        align-items: center;
        gap: 10px;
        transform: translateY(120%);
        opacity: 0;
        transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .perm-rt-toast.show {
        transform: translateY(0);
        opacity: 1;
    }

    .menu-pengajuan-wrap {
        display: flex;
        flex-direction: column;
        margin-bottom: 4px;
    }

    .menu-item-btn {
        width: 100%;
        border: none;
        background: transparent;
        font-family: inherit;
        text-align: left;
        cursor: pointer;
    }

    .chevron-pengajuan {
        margin-left: auto;
        width: 18px !important;
        height: 18px !important;
        transition: transform 0.25s ease;
    }

    .menu-pengajuan-wrap.open .chevron-pengajuan {
        transform: rotate(180deg);
    }

    .submenu-pengajuan {
        display: none;
        flex-direction: column;
        gap: 6px;
        padding: 6px 0 6px 12px;
        margin: 4px 0 6px 18px;
        border-left: 2px dashed #cbd5e1;
        animation: fadeSubmenu 0.2s ease;
    }

    .menu-pengajuan-wrap.open .submenu-pengajuan {
        display: flex;
    }

    @keyframes fadeSubmenu {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .submenu-pengajuan-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 8px 11px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;
        color: #334155;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        text-align: left;
        transition: all 0.2s ease;
    }

    .submenu-pengajuan-btn:hover,
    .submenu-pengajuan-btn.active {
        background: var(--primary-color);
        color: #ffffff;
        border-color: var(--primary-color);
        box-shadow: 0 2px 6px rgba(26, 79, 145, 0.2);
    }

    .submenu-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }

    .submenu-pengajuan-btn.has-pending:not(.active) {
        border-color: #fecaca;
        background: #fff5f5;
        color: #991b1b;
    }

    .submenu-pengajuan-btn.has-pending:not(.active) .submenu-dot {
        background: #ef4444;
    }

    .badge-sub-pengajuan {
        margin-left: auto;
        background: #ef4444;
        color: #ffffff;
        font-size: 10.5px;
        font-weight: 800;
        padding: 1px 6px;
        border-radius: 999px;
        min-width: 19px;
        height: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
        box-shadow: 0 2px 5px rgba(239, 68, 68, 0.35);
        flex-shrink: 0;
    }

    .submenu-pengajuan-btn.active .badge-sub-pengajuan {
        background: #ef4444;
        color: #ffffff;
        box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.85);
    }

    .badge-pengajuan-total {
        margin-left: auto;
        margin-right: 4px;
        background: #ef4444;
        color: #ffffff;
    }

    .badge-pengajuan-total.is-hidden,
    .badge-sub-pengajuan.is-hidden {
        display: none;
    }

    .chevron-pengajuan.has-badge {
        margin-left: 2px;
    }

    .pengajuan-view-container {
        display: none;
        flex-direction: column;
        gap: 20px;
        width: 100%;
    }

    .pengajuan-view-container.active {
        display: flex;
    }

    .pengajuan-top-buttons {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 14px;
    }

    .btn-tab-pengajuan {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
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
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.03);
    }

    .btn-tab-pengajuan:hover {
        border-color: var(--primary-color);
        color: var(--primary-color);
        transform: translateY(-2px);
    }

    .btn-tab-pengajuan.active {
        background: var(--primary-color);
        color: #ffffff;
        border-color: var(--primary-color);
        box-shadow: 0 6px 14px rgba(26, 79, 145, 0.22);
    }

    .pengajuan-content-card {
        background: #ffffff;
        border: 1px solid var(--border-color);
        border-top: 4px solid var(--primary-color);
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.04);
    }

    @media (max-width: 768px) {
        sidebar {
            transform: translateX(-100%);
        }
        .perm-revoked-overlay {
            left: 0;
        }
    }

    .nav-loading-overlay {
        position: fixed;
        inset: 0;
        width: 100vw;
        height: 100vh;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 2147483647;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        cursor: wait !important;
        user-select: none;
        transition: opacity 0.18s ease, visibility 0.18s ease;
    }

    .nav-loading-overlay.active {
        opacity: 1;
        visibility: visible;
        pointer-events: all !important;
    }

    .nav-top-progress-track {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: rgba(255, 255, 255, 0.15);
        overflow: hidden;
        z-index: 2147483647;
    }

    .nav-top-progress-bar {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #38bdf8, #1a4f91, #10b981);
        box-shadow: 0 0 10px rgba(56, 189, 248, 0.8);
        transition: width 0.25s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .nav-loading-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 4px solid var(--primary-color);
        border-radius: 18px;
        padding: 28px 34px;
        max-width: 390px;
        width: calc(100% - 32px);
        text-align: center;
        box-shadow: 0 22px 45px rgba(15, 23, 42, 0.28);
        transform: scale(0.94) translateY(8px);
        transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 14px;
        pointer-events: none;
    }

    .nav-loading-overlay.active .nav-loading-card {
        transform: scale(1) translateY(0);
    }

    .nav-spinner-wrap {
        position: relative;
        width: 58px;
        height: 58px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .nav-spinner-ring {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        border: 4px solid #e0f2fe;
        border-top-color: var(--primary-color);
        border-right-color: #38bdf8;
        animation: navSpinRing 0.75s linear infinite;
    }

    .nav-spinner-ring-inner {
        position: absolute;
        inset: 9px;
        border-radius: 50%;
        border: 3px solid transparent;
        border-bottom-color: var(--secondary-color);
        animation: navSpinRingReverse 1.1s linear infinite;
    }

    .nav-spinner-icon {
        color: var(--primary-color);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    @keyframes navSpinRing {
        to { transform: rotate(360deg); }
    }

    @keyframes navSpinRingReverse {
        to { transform: rotate(-360deg); }
    }

    .nav-loading-title {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.2px;
    }

    .nav-loading-subtitle {
        font-size: 12.5px;
        font-weight: 500;
        color: #64748b;
        line-height: 1.5;
    }

    .nav-network-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        font-size: 11px;
        font-weight: 700;
        color: #334155;
        margin-top: 2px;
    }

    .nav-network-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #10b981;
        animation: navPulseDot 1.2s ease-in-out infinite;
    }

    @keyframes navPulseDot {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(0.8); }
    }

</style>

@php
    $__roleCekAdminSb = \Illuminate\Support\Facades\Auth::check()
        ? strtolower(str_replace(' ', '_', trim((string) (\Illuminate\Support\Facades\Auth::user()->role ?? ''))))
        : '';
    if ($__roleCekAdminSb === 'master_admin' || $__roleCekAdminSb === 'masteradmin') {
        $__uriCekSb = strtolower(trim((string) request()->path(), '/'));
        if (str_starts_with($__uriCekSb, 'admin-dashboard') || str_starts_with($__uriCekSb, 'admin/dashboard') || request()->routeIs('admin.dashboard')) {
            $urlMasterDash = \Illuminate\Support\Facades\Route::has('masteradmin.dashboard') ? route('masteradmin.dashboard') : url('/masteradmin');
            header('Location: ' . $urlMasterDash);
            exit;
        }
    }

    session(['active_sidebar_panel' => 'admin']);

    $roleUserAktif = 'admin';
    if (\Illuminate\Support\Facades\Auth::check()) {
        $roleUserAktif = \App\Support\RolePermission::normalizeRole(\Illuminate\Support\Facades\Auth::user()->role ?? 'admin');
        if ($roleUserAktif === 'master_admin') {
            $roleUserAktif = 'admin';
        }
    }

    $permissionsUserSaatIni = \App\Support\RolePermission::forRole($roleUserAktif);
    $versiPermissionSaatIni = \App\Support\RolePermission::version();

    $ringkasanPengajuanSb = \App\Http\Controllers\AdminPengajuanController::hitungRingkasanPending();
    $totalPendingPengajuanSb = (int) ($ringkasanPengajuanSb['total_pending'] ?? 0);
    $pendingPerJenisSb = $ringkasanPengajuanSb['per_jenis'] ?? [];

    if (request()->has('_check_permissions_rt')) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode([
            'success'           => true,
            'role'              => $roleUserAktif,
            'updated_at'        => $versiPermissionSaatIni,
            'permissions'       => $permissionsUserSaatIni,
            'pengajuan_pending' => $ringkasanPengajuanSb,
        ]);
        exit;
    }

    $currentUriPath = strtolower(trim((string) request()->path(), '/'));
    $modulHalamanAktif = 'dashboard';

    if (str_contains($currentUriPath, 'pengajuan') || request()->routeIs('pengajuan.*', 'admin.pengajuan.*')) {
        $modulHalamanAktif = 'pengajuan';
    } elseif (str_contains($currentUriPath, 'notifikasi') || request()->routeIs('notifikasi.*', 'admin.notifikasi.*')) {
        $modulHalamanAktif = 'notifikasi';
    } elseif (str_contains($currentUriPath, 'barcode-aset') || str_contains($currentUriPath, 'barcode_aset') || request()->routeIs('barcode_aset.*', 'admin.barcode_aset.*', 'admin.barcode.*')) {
        $modulHalamanAktif = 'barcode_aset';
    } elseif (str_contains($currentUriPath, 'tracking-pengadaan') || str_contains($currentUriPath, 'tracking_pengadaan') || request()->routeIs('tracking_pengadaan.*', 'admin.tracking_pengadaan.*')) {
        $modulHalamanAktif = 'tracking_pengadaan';
    } elseif (str_contains($currentUriPath, 'pembayaran-kendaraan') || str_contains($currentUriPath, 'pembayaran_kendaraan') || request()->routeIs('pembayaran_kendaraan.*', 'admin.pembayaran_kendaraan.*')) {
        $modulHalamanAktif = 'pembayaran_kendaraan';
    } elseif (str_contains($currentUriPath, 'kategori-aset') || str_contains($currentUriPath, 'kategori_aset') || request()->routeIs('kategori_aset.*', 'admin.kategori_aset.*', 'admin.kategori.*')) {
        $modulHalamanAktif = 'kategori_aset';
    } elseif (str_contains($currentUriPath, 'data-stok') || str_contains($currentUriPath, 'data_stok') || request()->routeIs('stok.*', 'admin.stok.*')) {
        $modulHalamanAktif = 'data_stok';
    } elseif (str_contains($currentUriPath, 'data-aset') || str_contains($currentUriPath, 'data_aset') || request()->routeIs('aset.index', 'admin.aset.index', 'detailaset.*', 'admin.detailaset.*')) {
        $modulHalamanAktif = 'data_aset';
    } elseif (str_contains($currentUriPath, 'cabang') || request()->routeIs('cabang.*', 'admin.cabang.*')) {
        $modulHalamanAktif = 'cabang';
    } elseif (str_contains($currentUriPath, 'divisi') || request()->routeIs('divisi.*')) {
        $modulHalamanAktif = 'divisi';
    } elseif (str_contains($currentUriPath, 'jabatan') || request()->routeIs('jabatan.*')) {
        $modulHalamanAktif = 'jabatan';
    } elseif (str_contains($currentUriPath, 'master-lokasi') || str_contains($currentUriPath, 'lokasi') || request()->routeIs('lokasi.*')) {
        $modulHalamanAktif = 'lokasi';
    } elseif (str_contains($currentUriPath, 'laporan-data-stok') || str_contains($currentUriPath, 'laporan_data_stok') || request()->routeIs('laporan_stok.*', 'admin.laporan_stok.*')) {
        $modulHalamanAktif = 'laporan_data_stok';
    } elseif (str_contains($currentUriPath, 'laporan') || request()->routeIs('laporan.*', 'admin.laporan.*')) {
        $modulHalamanAktif = 'laporan';
    } elseif (str_contains($currentUriPath, 'riwayat') || request()->routeIs('riwayat_aktivitas.*', 'admin.riwayat_aktivitas.*')) {
        $modulHalamanAktif = 'riwayat_aktivitas';
    }

    try {
        if (\Illuminate\Support\Facades\Auth::check() && !session()->has('_login_riwayat_tercatat') && class_exists(\App\Models\RiwayatAktivitas::class)) {
            $userLogin = \Illuminate\Support\Facades\Auth::user();
            $sudahAdaLogin = \App\Models\RiwayatAktivitas::where('user_id', $userLogin->id)
                ->where('aktivitas', 'like', '%Login%')
                ->where('created_at', '>=', now()->subMinutes(2))
                ->exists();

            if (!$sudahAdaLogin) {
                $logLogin = new \App\Models\RiwayatAktivitas();
                $tblLog = $logLogin->getTable();
                $dataLogin = [];
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblLog, 'user_id')) {
                    $dataLogin['user_id'] = $userLogin->id;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblLog, 'aktivitas')) {
                    $dataLogin['aktivitas'] = 'Melakukan Login ke sistem.';
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblLog, 'modul')) {
                    $dataLogin['modul'] = 'Autentikasi Sistem';
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblLog, 'status')) {
                    $dataLogin['status'] = 'Informasi';
                }
                $logLogin->forceFill($dataLogin)->save();
            }
            session(['_login_riwayat_tercatat' => true]);
        }
    } catch (\Throwable $e) {
    }

    $resolveAdminMenuUrl = function (array $adminRouteCandidates, string $defaultRoute) {
        foreach ($adminRouteCandidates as $candidate) {
            if (\Illuminate\Support\Facades\Route::has($candidate)) {
                return route($candidate);
            }
        }
        if (\Illuminate\Support\Facades\Route::has($defaultRoute)) {
            return route($defaultRoute);
        }
        return '#';
    };

    $hariIniNotif = \Carbon\Carbon::today();
    $batasMendekatiNotif = $hariIniNotif->copy()->addDays(30)->toDateString();

    $jumlahNotifSidebar = \App\Models\DetailAset::where(function ($sub) use ($batasMendekatiNotif) {
        $sub->where(function ($s1) use ($batasMendekatiNotif) {
            $s1->whereNotNull('servis_berikutnya')
               ->where('servis_berikutnya', '!=', '-')
               ->where('servis_berikutnya', '<=', $batasMendekatiNotif);
        })->orWhere('status_aset', 'like', '%Rusak%');
    })->count();

    $daftarIdRiwayat = [];
    try {
        if (isset($riwayats) && method_exists($riwayats, 'count') && $riwayats->count() > 0) {
            $firstModel = $riwayats->first();
            if (is_object($firstModel) && method_exists($firstModel, 'newQuery')) {
                $pk = $firstModel->getKeyName();
                $daftarIdRiwayat = $firstModel->newQuery()->orderByDesc($pk)->pluck($pk)->map(fn($v) => (string) $v)->toArray();
            }
        }
        if (empty($daftarIdRiwayat)) {
            $riwayatClasses = [
                \App\Models\RiwayatAktivitas::class,
                \App\Models\Riwayat::class,
                \App\Models\ActivityLog::class,
                \App\Models\LogAktivitas::class,
            ];
            foreach ($riwayatClasses as $modelClass) {
                if (class_exists($modelClass)) {
                    $inst = new $modelClass;
                    $pk = $inst->getKeyName();
                    $daftarIdRiwayat = $modelClass::orderByDesc($pk)->pluck($pk)->map(fn($v) => (string) $v)->toArray();
                    break;
                }
            }
        }
        if (empty($daftarIdRiwayat)) {
            foreach (['riwayat_aktivitas', 'riwayats', 'riwayat', 'activity_logs', 'log_aktivitas'] as $tbl) {
                if (\Illuminate\Support\Facades\Schema::hasTable($tbl)) {
                    $cols = \Illuminate\Support\Facades\Schema::getColumnListing($tbl);
                    $pkCol = in_array('id', $cols) ? 'id' : (in_array('riwayat_id', $cols) ? 'riwayat_id' : ($cols[0] ?? 'id'));
                    $daftarIdRiwayat = \Illuminate\Support\Facades\DB::table($tbl)->orderByDesc($pkCol)->pluck($pkCol)->map(fn($v) => (string) $v)->toArray();
                    break;
                }
            }
        }
    } catch (\Throwable $e) {
        $daftarIdRiwayat = [];
    }

    $adaAksiBaru = session()->has('success');
@endphp

<sidebar>
    <div class="sidebar-brand">
        <div class="brand-logo">
            <img src="{{ asset('dmklogo.png') }}" alt="Logo DMK">
        </div>
        <div class="brand-text">
            <span class="sistem">Sistem</span>
            <span class="master-admin">{{ isset(Auth::user()->role) && strtolower(Auth::user()->role) !== 'master_admin' ? str_replace('_', ' ', Str::title(Auth::user()->role)) : 'Admin' }}</span>
        </div>
    </div>

    <div class="sidebar-menu">
        <div class="menu-section-title" data-section-group="utama">MENU UTAMA</div>
        <a href="{{ route('admin.dashboard') }}"
           id="link-sidebar-dashboard"
           data-menu-key="dashboard"
           data-menu-group="utama"
           data-init-hide="{{ empty($permissionsUserSaatIni['dashboard']['view']) ? '1' : '0' }}"
           class="menu-item {{ ($modulHalamanAktif === 'dashboard' && !request()->has('pengajuan')) ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
            Dashboard
        </a>

        <div class="menu-pengajuan-wrap {{ ($modulHalamanAktif === 'pengajuan' || request()->has('pengajuan')) ? 'open' : '' }}"
             id="wrap-menu-pengajuan"
             data-menu-key="pengajuan"
             data-menu-group="utama"
             data-init-hide="{{ (isset($permissionsUserSaatIni['pengajuan']) && empty($permissionsUserSaatIni['pengajuan']['view'])) ? '1' : '0' }}">
            <button type="button"
                    id="btn-sidebar-pengajuan"
                    class="menu-item menu-item-btn {{ ($modulHalamanAktif === 'pengajuan' || request()->has('pengajuan')) ? 'active' : '' }}"
                    onclick="toggleMenuPengajuanSidebar(event)">

                <svg viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 14h-3v3h-2v-3H8v-2h3v-3h2v3h3v2zm-3-7V3.5L18.5 9H13z"/></svg>
                <span>Pengajuan</span>
                <span id="badge-sidebar-pengajuan-total"
                      class="notif-badge badge-pengajuan-total {{ $totalPendingPengajuanSb > 0 ? '' : 'is-hidden' }}"
                      title="{{ $totalPendingPengajuanSb }} pengajuan menunggu verifikasi Admin">{{ $totalPendingPengajuanSb }}</span>
                <svg class="chevron-pengajuan {{ $totalPendingPengajuanSb > 0 ? 'has-badge' : '' }}" viewBox="0 0 24 24"><path d="M7.41 8.59L12 13.17l4.59-4.58L18 10l-6 6-6-6 1.41-1.41z"/></svg>
            </button>
            <div class="submenu-pengajuan" id="submenu-pengajuan-list">
                <div style="font-size: 10px; font-weight: 800; color: #64748b; padding: 6px 12px 2px; letter-spacing: 0.5px; text-transform: uppercase;">Pengajuan Data Aset</div>
                <button type="button"
                        class="submenu-pengajuan-btn {{ ($pendingPerJenisSb['perpindahan'] ?? 0) > 0 ? 'has-pending' : '' }}"
                        data-jenis="perpindahan"
                        data-subperm-key="pengajuan_perpindahan"
                        data-init-hide="{{ (isset($permissionsUserSaatIni['pengajuan_perpindahan']) && empty($permissionsUserSaatIni['pengajuan_perpindahan']['view'])) ? '1' : '0' }}"
                        onclick="pilihKategoriPengajuan('perpindahan')">
                    <span class="submenu-dot"></span>
                    <span>Pengajuan Perpindahan</span>
                    <span class="badge-sub-pengajuan {{ ($pendingPerJenisSb['perpindahan'] ?? 0) > 0 ? '' : 'is-hidden' }}" id="badge-sub-pengajuan-perpindahan">{{ $pendingPerJenisSb['perpindahan'] ?? 0 }}</span>
                </button>
                <button type="button"
                        class="submenu-pengajuan-btn {{ ($pendingPerJenisSb['peleburan'] ?? 0) > 0 ? 'has-pending' : '' }}"
                        data-jenis="peleburan"
                        data-subperm-key="pengajuan_peleburan"
                        data-init-hide="{{ (isset($permissionsUserSaatIni['pengajuan_peleburan']) && empty($permissionsUserSaatIni['pengajuan_peleburan']['view'])) ? '1' : '0' }}"
                        onclick="pilihKategoriPengajuan('peleburan')">
                    <span class="submenu-dot"></span>
                    <span>Pengajuan Peleburan</span>
                    <span class="badge-sub-pengajuan {{ ($pendingPerJenisSb['peleburan'] ?? 0) > 0 ? '' : 'is-hidden' }}" id="badge-sub-pengajuan-peleburan">{{ $pendingPerJenisSb['peleburan'] ?? 0 }}</span>
                </button>
                <button type="button"
                        class="submenu-pengajuan-btn {{ ($pendingPerJenisSb['servis'] ?? 0) > 0 ? 'has-pending' : '' }}"
                        data-jenis="servis"
                        data-subperm-key="pengajuan_servis"
                        data-init-hide="{{ (isset($permissionsUserSaatIni['pengajuan_servis']) && empty($permissionsUserSaatIni['pengajuan_servis']['view'])) ? '1' : '0' }}"
                        onclick="pilihKategoriPengajuan('servis')">
                    <span class="submenu-dot"></span>
                    <span>Pengajuan Servis</span>
                    <span class="badge-sub-pengajuan {{ ($pendingPerJenisSb['servis'] ?? 0) > 0 ? '' : 'is-hidden' }}" id="badge-sub-pengajuan-servis">{{ $pendingPerJenisSb['servis'] ?? 0 }}</span>
                </button>
                <button type="button"
                        class="submenu-pengajuan-btn {{ ($pendingPerJenisSb['lainnya_aset'] ?? 0) > 0 ? 'has-pending' : '' }}"
                        data-jenis="lainnya_aset"
                        data-subperm-key="pengajuan_lainnya_aset"
                        data-init-hide="{{ (isset($permissionsUserSaatIni['pengajuan_lainnya_aset']) && empty($permissionsUserSaatIni['pengajuan_lainnya_aset']['view'])) ? '1' : '0' }}"
                        onclick="pilihKategoriPengajuan('lainnya_aset')">
                    <span class="submenu-dot"></span>
                    <span>Pengajuan Lainnya</span>
                    <span class="badge-sub-pengajuan {{ ($pendingPerJenisSb['lainnya_aset'] ?? 0) > 0 ? '' : 'is-hidden' }}" id="badge-sub-pengajuan-lainnya_aset">{{ $pendingPerJenisSb['lainnya_aset'] ?? 0 }}</span>
                </button>

                <div style="font-size: 10px; font-weight: 800; color: #059669; padding: 8px 12px 2px; letter-spacing: 0.5px; text-transform: uppercase; border-top: 1px dashed #e2e8f0; margin-top: 4px;">Pengajuan Data Stok</div>
                <button type="button"
                        class="submenu-pengajuan-btn {{ ($pendingPerJenisSb['permintaan'] ?? 0) > 0 ? 'has-pending' : '' }}"
                        data-jenis="permintaan"
                        data-subperm-key="pengajuan_permintaan"
                        data-init-hide="{{ (isset($permissionsUserSaatIni['pengajuan_permintaan']) && empty($permissionsUserSaatIni['pengajuan_permintaan']['view'])) ? '1' : '0' }}"
                        onclick="pilihKategoriPengajuan('permintaan')">
                    <span class="submenu-dot"></span>
                    <span>Pengajuan Permintaan</span>
                    <span class="badge-sub-pengajuan {{ ($pendingPerJenisSb['permintaan'] ?? 0) > 0 ? '' : 'is-hidden' }}" id="badge-sub-pengajuan-permintaan">{{ $pendingPerJenisSb['permintaan'] ?? 0 }}</span>
                </button>
                <button type="button"
                        class="submenu-pengajuan-btn {{ ($pendingPerJenisSb['lainnya_stok'] ?? 0) > 0 ? 'has-pending' : '' }}"
                        data-jenis="lainnya_stok"
                        data-subperm-key="pengajuan_lainnya_stok"
                        data-init-hide="{{ (isset($permissionsUserSaatIni['pengajuan_lainnya_stok']) && empty($permissionsUserSaatIni['pengajuan_lainnya_stok']['view'])) ? '1' : '0' }}"
                        onclick="pilihKategoriPengajuan('lainnya_stok')">
                    <span class="submenu-dot"></span>
                    <span>Pengajuan Lainnya</span>
                    <span class="badge-sub-pengajuan {{ ($pendingPerJenisSb['lainnya_stok'] ?? 0) > 0 ? '' : 'is-hidden' }}" id="badge-sub-pengajuan-lainnya_stok">{{ $pendingPerJenisSb['lainnya_stok'] ?? 0 }}</span>
                </button>
            </div>
        </div>
        <a href="{{ $resolveAdminMenuUrl(['admin.notifikasi.index', 'admin.notifikasi'], 'notifikasi.index') }}"
           data-menu-key="notifikasi"
           data-menu-group="utama"
           data-init-hide="{{ empty($permissionsUserSaatIni['notifikasi']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'notifikasi' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
            <span>Notifikasi</span>
            @if($jumlahNotifSidebar > 0)
                <span class="notif-badge" title="{{ $jumlahNotifSidebar }} aset rusak atau mendekati jadwal servis">{{ $jumlahNotifSidebar }}</span>
            @endif
        </a>

        <div class="menu-section-title" data-section-group="aset">MANAJEMEN ASET</div>
        <a href="{{ $resolveAdminMenuUrl(['admin.aset.index', 'admin.data_aset.index'], 'aset.index') }}"
           data-menu-key="data_aset"
           data-menu-group="aset"
           data-init-hide="{{ empty($permissionsUserSaatIni['data_aset']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'data_aset' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M20 6h-4V4c0-1.1-.9-2-2-2h-4c-1.1 0-2 .9-2 2v2H4c-1.1 0-2 .9-2 2v11c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zM10 4h4v2h-4V4zm10 15H4V8h16v11z"/></svg>
            Data Aset
        </a>
        <a href="{{ $resolveAdminMenuUrl(['admin.stok.index'], 'stok.index') }}"
           data-menu-key="data_stok"
           data-menu-group="aset"
           data-init-hide="{{ empty($permissionsUserSaatIni['data_stok']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'data_stok' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M21 16.5c0 .38-.21.71-.53.88l-7.9 4.44a1.07 1.07 0 0 1-1.14 0l-7.9-4.44A1.006 1.006 0 0 1 3 16.5v-9c0-.38.21-.71.53-.88l7.9-4.44a1.07 1.07 0 0 1 1.14 0l7.9 4.44c.32.17.53.5.53.88v9zM12 4.15 6.04 7.5 12 10.85l5.96-3.35L12 4.15zM5 15.91l6 3.38v-6.71L5 9.21v6.7zm14 0v-6.7l-6 3.37v6.71l6-3.38z"/></svg>
            Data Stok
        </a>
        <a href="{{ $resolveAdminMenuUrl(['admin.barcode_aset.index', 'admin.barcode.index'], 'barcode_aset.index') }}"
           data-menu-key="barcode_aset"
           data-menu-group="aset"
           data-init-hide="{{ empty($permissionsUserSaatIni['barcode_aset']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'barcode_aset' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M2 5h2v14H2V5zm4 0h1v14H6V5zm3 0h3v14H9V5zm4 0h2v14h-2V5zm3 0h1v14h-1V5zm3 0h2v14h-2V5z"/></svg>
            Barcode Aset
        </a>
        <a href="{{ $resolveAdminMenuUrl(['admin.tracking_pengadaan.index'], 'tracking_pengadaan.index') }}"
           data-menu-key="tracking_pengadaan"
           data-menu-group="aset"
           data-init-hide="{{ empty($permissionsUserSaatIni['tracking_pengadaan']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'tracking_pengadaan' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-2 .9-2 2v14a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V9h14v11zM7 11h5v5H7v-5z"/></svg>
            Tracking Pengadaan
        </a>
        <a href="{{ $resolveAdminMenuUrl(['admin.pembayaran_kendaraan.index'], 'pembayaran_kendaraan.index') }}"
           data-menu-key="pembayaran_kendaraan"
           data-menu-group="aset"
           data-init-hide="{{ empty($permissionsUserSaatIni['pembayaran_kendaraan']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'pembayaran_kendaraan' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M18.92 6.01C18.72 5.42 18.16 5 17.5 5h-11c-.66 0-1.21.42-1.42 1.01L3 12v8c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1h12v1c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-8l-2.08-5.99zM6.5 16c-.83 0-1.5-.67-1.5-1.5S5.67 13 6.5 13s1.5.67 1.5 1.5S7.33 16 6.5 16zm11 0c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zM5 11l1.5-4.5h11L19 11H5z"/></svg>
            Pembayaran Kendaraan
        </a>

        <div class="menu-section-title" data-section-group="master">MASTER DATA</div>
        <a href="{{ $resolveAdminMenuUrl(['admin.kategori_aset.index', 'admin.kategori.index'], 'kategori_aset.index') }}"
           data-menu-key="kategori_aset"
           data-menu-group="master"
           data-init-hide="{{ empty($permissionsUserSaatIni['kategori_aset']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'kategori_aset' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
            Kategori Aset
        </a>

        <a href="{{ $resolveAdminMenuUrl(['admin.cabang.index'], 'cabang.index') }}"
           data-menu-key="cabang"
           data-menu-group="master"
           data-init-hide="{{ empty($permissionsUserSaatIni['cabang']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'cabang' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 0 1 0-5 2.5 2.5 0 0 1 0 5z"/></svg>
            Cabang
        </a>

        <div class="menu-section-title" data-section-group="laporan">LAPORAN & PEMANTAUAN</div>
        <a href="{{ $resolveAdminMenuUrl(['admin.laporan.index'], 'laporan.index') }}"
           data-menu-key="laporan"
           data-menu-group="laporan"
           data-init-hide="{{ empty($permissionsUserSaatIni['laporan']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'laporan' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/></svg>
            Laporan
        </a>
        <a href="{{ $resolveAdminMenuUrl(['admin.laporan_stok.index'], 'laporan_stok.index') }}"
           data-menu-key="laporan_data_stok"
           data-menu-group="laporan"
           data-init-hide="{{ empty($permissionsUserSaatIni['laporan_data_stok']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'laporan_data_stok' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4zm2 2H5V5h14v14.1zm0-16H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/></svg>
            Laporan Data Stok
        </a>
        <a href="{{ $resolveAdminMenuUrl(['admin.riwayat_aktivitas.index', 'admin.riwayat.index'], 'riwayat_aktivitas.index') }}"
           data-menu-key="riwayat_aktivitas"
           data-menu-group="laporan"
           data-init-hide="{{ empty($permissionsUserSaatIni['riwayat_aktivitas']['view']) ? '1' : '0' }}"
           class="menu-item {{ $modulHalamanAktif === 'riwayat_aktivitas' ? 'active' : '' }}">
            <svg viewBox="0 0 24 24"><path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/></svg>
            <span>Riwayat Aktivitas</span>
            <span id="badge-riwayat-sidebar" class="notif-badge" style="display: none;" title="Riwayat aktivitas baru belum dibaca">0</span>
        </a>
    </div>

    <div class="sidebar-user">
        <div class="user-avatar">{{ substr(Auth::user()->nama_lengkap ?? 'A', 0, 1) }}</div>
        <div class="user-info">
            <div class="user-name">{{ Auth::user()->nama_lengkap ?? 'Admin' }}</div>
            <div class="user-role">{{ isset(Auth::user()->role) ? str_replace('_', ' ', Str::title(Auth::user()->role)) : 'Admin' }}</div>
        </div>
        <div style="margin-left: auto;">
            <form action="{{ route('logout') }}" method="POST" style="margin: 0; display: flex;">
                @csrf
                <button type="submit" title="Logout" style="border: none; background: none; cursor: pointer; color: #dc2626; padding: 5px; display: flex; align-items: center; justify-content: center; transition: opacity 0.2s;">
                    <svg viewBox="0 0 24 24" fill="currentColor" style="width: 22px; height: 22px;">
                        <path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</sidebar>
@include('layouts.mobile')

<div id="global-page-nav-loader" class="nav-loading-overlay" aria-live="polite" aria-busy="true">
    <div class="nav-top-progress-track">
        <div id="nav-top-progress-bar" class="nav-top-progress-bar"></div>
    </div>
    <div class="nav-loading-card">
        <div class="nav-spinner-wrap">
            <div class="nav-spinner-ring"></div>
            <div class="nav-spinner-ring-inner"></div>
            <div class="nav-spinner-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path>
                </svg>
            </div>
        </div>
        <div>
            <div id="nav-loading-title" class="nav-loading-title">Memuat Data Halaman...</div>
            <div id="nav-loading-subtitle" class="nav-loading-subtitle" style="margin-top: 4px;">
                Sedang menyiapkan dan memuat data dari server, mohon tunggu...
            </div>
        </div>
        <div class="nav-network-pill">
            <span id="nav-network-dot" class="nav-network-dot"></span>
            <span id="nav-network-status">Menyesuaikan kecepatan jaringan...</span>
        </div>
    </div>
</div>

<input type="hidden" id="json-admin-daftar-id-riwayat" value="{{ json_encode($daftarIdRiwayat) }}">
<input type="hidden" id="json-admin-ada-aksi-baru" value="{{ json_encode($adaAksiBaru) }}">
<input type="hidden" id="json-admin-modul-aktif" value="{{ json_encode($modulHalamanAktif) }}">
<input type="hidden" id="json-admin-versi-perm" value="{{ json_encode($versiPermissionSaatIni) }}">
<input type="hidden" id="json-admin-perms-user" value="{{ json_encode($permissionsUserSaatIni) }}">
<input type="hidden" id="json-admin-url-pengajuan" value="{{ json_encode(url('/pengajuan')) }}">

<script>
(function () {
    var cek = function () {
        fetch("{{ route('cek_sesi') }}", { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { if (r.status === 401) { window.location.href = "{{ route('login') }}"; } })
            .catch(function () {});
    };
    setInterval(cek, 5000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) cek(); });
})();
</script>
<script>
    (function () {
        document.querySelectorAll('[data-init-hide="1"]').forEach(function (el) {
            el.style.display = 'none';
        });
        const STORAGE_KEY_RIWAYAT = 'riwayat_terbaca_auto_user_{{ Auth::id() ?? "guest" }}';
        const semuaIdRiwayatServer = JSON.parse(document.getElementById('json-admin-daftar-id-riwayat').value || '[]').map(String);
        const adaAksiBaruServer = JSON.parse(document.getElementById('json-admin-ada-aksi-baru').value || 'false');

        function inisialisasiJikaBelumAda() {
            try {
                const raw = localStorage.getItem(STORAGE_KEY_RIWAYAT);
                if (raw === null) {
                    const idAwal = adaAksiBaruServer && semuaIdRiwayatServer.length > 0
                        ? semuaIdRiwayatServer.slice(1)
                        : semuaIdRiwayatServer;
                    localStorage.setItem(STORAGE_KEY_RIWAYAT, JSON.stringify(idAwal));
                }
            } catch (e) {}
        }

        function ambilIdRiwayatDibaca() {
            inisialisasiJikaBelumAda();
            try {
                const raw = localStorage.getItem(STORAGE_KEY_RIWAYAT);
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed.map(String) : [];
            } catch (e) {
                return [];
            }
        }

        function simpanIdRiwayatDibaca(listId) {
            try {
                const unik = Array.from(new Set(listId.map(String)));
                localStorage.setItem(STORAGE_KEY_RIWAYAT, JSON.stringify(unik));
            } catch (e) {}
        }

        function ambilSemuaIdRiwayatAktif() {
            const setIds = new Set(semuaIdRiwayatServer);
            if (Array.isArray(window.__extraScopedRiwayatIds)) {
                window.__extraScopedRiwayatIds.forEach(function (id) {
                    if (id) setIds.add(String(id));
                });
            }
            document.querySelectorAll('tr[data-riwayat-id]').forEach(function (tr) {
                const id = tr.getAttribute('data-riwayat-id');
                if (id) setIds.add(String(id));
            });
            return Array.from(setIds);
        }

        window.hitungRiwayatBelumDibaca = function () {
            const semuaId = ambilSemuaIdRiwayatAktif();
            const sudahDibaca = new Set(ambilIdRiwayatDibaca());
            let belumDibaca = 0;

            semuaId.forEach(function (id) {
                if (!sudahDibaca.has(String(id))) {
                    belumDibaca++;
                }
            });

            const badge = document.getElementById('badge-riwayat-sidebar');
            if (badge) {
                if (belumDibaca > 0) {
                    badge.textContent = belumDibaca;
                    badge.style.display = 'inline-flex';
                    badge.title = belumDibaca + ' riwayat aktivitas baru belum dibaca';
                } else {
                    badge.textContent = '0';
                    badge.style.display = 'none';
                }
            }

            const badgeBtnBaca = document.getElementById('badge-btn-baca-semua');
            if (badgeBtnBaca) {
                if (belumDibaca > 0) {
                    badgeBtnBaca.textContent = String(belumDibaca);
                    badgeBtnBaca.style.display = 'inline-block';
                } else {
                    badgeBtnBaca.textContent = '0';
                    badgeBtnBaca.style.display = 'none';
                }
            }

            return belumDibaca;
        };

        window.apakahRiwayatSudahDibaca = function (id) {
            const sudahDibaca = new Set(ambilIdRiwayatDibaca());
            return sudahDibaca.has(String(id));
        };

        window.tandaiSatuRiwayatDibaca = function (id) {
            if (!id) return;
            const sudahDibaca = ambilIdRiwayatDibaca();
            const strId = String(id);
            if (!sudahDibaca.includes(strId)) {
                sudahDibaca.push(strId);
                simpanIdRiwayatDibaca(sudahDibaca);
            }
            window.hitungRiwayatBelumDibaca();
        };

        window.tandaiSemuaRiwayatDibaca = function (extraIds) {
            if (Array.isArray(extraIds)) {
                window.__extraScopedRiwayatIds = extraIds.map(String);
            }
            const semuaId = ambilSemuaIdRiwayatAktif();
            const sudahDibaca = ambilIdRiwayatDibaca();
            simpanIdRiwayatDibaca(sudahDibaca.concat(semuaId));
            window.hitungRiwayatBelumDibaca();
        };

        const MODUL_HALAMAN_AKTIF = JSON.parse(document.getElementById('json-admin-modul-aktif').value || '""');
        let currentVersion = JSON.parse(document.getElementById('json-admin-versi-perm').value || '0');
        let currentPerms = JSON.parse(document.getElementById('json-admin-perms-user').value || '{}');

        function tampilkanToastPerubahanAkses(pesan) {
            const lama = document.getElementById('perm-rt-toast-el');
            if (lama) lama.remove();

            const toast = document.createElement('div');
            toast.id = 'perm-rt-toast-el';
            toast.className = 'perm-rt-toast';
            toast.innerHTML = `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#38bdf8" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg><span>${pesan}</span>`;
            document.body.appendChild(toast);

            requestAnimationFrame(() => toast.classList.add('show'));
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 400);
            }, 4000);
        }

        function setElemenVisible(selectorList, visible) {
            selectorList.forEach(sel => {
                document.querySelectorAll(sel).forEach(el => {
                    el.style.display = visible ? '' : 'none';
                });
            });
        }

        function terapkanHakAksesKeLayar(perms, isRealtimeUpdate = false) {
            if (!perms) return;

            window.__adminCurrentPerms = perms;

            const subKeysPengajuan = ['pengajuan_perpindahan', 'pengajuan_peleburan', 'pengajuan_servis', 'pengajuan_lainnya_aset', 'pengajuan_permintaan', 'pengajuan_lainnya_stok'];
            let adaSubPengajuanBuka = false;

            subKeysPengajuan.forEach(sk => {
                const jenis = sk.replace('pengajuan_', '');
                const subAllowed = perms[sk] ? !!perms[sk].view : true;
                if (subAllowed) adaSubPengajuanBuka = true;

                document.querySelectorAll(`.submenu-pengajuan-btn[data-jenis="${jenis}"]`).forEach(btn => {
                    btn.style.display = subAllowed ? 'flex' : 'none';
                });
                document.querySelectorAll(`.btn-tab-pengajuan[data-tab-jenis="${jenis}"]`).forEach(btn => {
                    btn.style.display = subAllowed ? 'flex' : 'none';
                });
            });

            const mainPengajuanAllowed = (perms['pengajuan'] ? !!perms['pengajuan'].view : true) && adaSubPengajuanBuka;

            document.querySelectorAll('[data-menu-key]').forEach(link => {
                const key = link.getAttribute('data-menu-key');
                if (key === 'pengajuan') {
                    link.style.display = mainPengajuanAllowed ? 'flex' : 'none';
                } else {
                    const bolehLihat = perms[key] ? !!perms[key].view : true;
                    link.style.display = bolehLihat ? 'flex' : 'none';
                }
            });

            if (typeof window.sinkronkanStatusAksesPengajuan === 'function') {
                window.sinkronkanStatusAksesPengajuan(perms);
            }

            if (typeof window.sinkronkanPermissionPembayaranKendaraan === 'function') {
                window.sinkronkanPermissionPembayaranKendaraan(perms);
            }

            const panelPengajuan = document.getElementById('panel-utama-pengajuan');
            if (panelPengajuan && panelPengajuan.classList.contains('active')) {
                const kartuIsi = document.getElementById('kartu-isi-pengajuan');
                const currentActiveBtn = document.querySelector('.btn-tab-pengajuan.active');
                const currentJenis = currentActiveBtn ? currentActiveBtn.getAttribute('data-tab-jenis') : 'perpindahan';
                const currentSubKey = 'pengajuan_' + currentJenis;
                const isCurrentOpen = mainPengajuanAllowed && (perms[currentSubKey] ? !!perms[currentSubKey].view : true);
                const labelNamaMap = {
                    perpindahan: 'Pengajuan Perpindahan',
                    peleburan: 'Pengajuan Peleburan',
                    servis: 'Pengajuan Servis',
                    lainnya_aset: 'Pengajuan Lainnya (Data Aset)',
                    permintaan: 'Pengajuan Permintaan (Data Stok)',
                    lainnya_stok: 'Pengajuan Lainnya (Data Stok)'
                };
                const labelAktif = labelNamaMap[currentJenis] || 'Pengajuan';

                if (!isCurrentOpen && kartuIsi) {
                    kartuIsi.innerHTML = `
                        <div style="padding: 38px 20px; text-align: center;">
                            <div style="margin-bottom: 10px; color: #ef4444; display: flex; justify-content: center;"><svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg></div>
                            <h3 style="color: #0f172a; font-size: 19px; font-weight: 800; margin-bottom: 8px;">Hak Akses ${mainPengajuanAllowed ? labelAktif : 'Menu Pengajuan'} Dicabut</h3>
                            <p style="color: #64748b; font-size: 13px; max-width: 480px; margin: 0 auto 18px auto; line-height: 1.6;">
                                Master Admin telah menutup / menonaktifkan akses pada <strong>${mainPengajuanAllowed ? labelAktif : 'Menu Pengajuan Aset'}</strong> untuk role Anda secara real-time.
                            </p>
                            <a href="{{ route('admin.dashboard') }}" style="display: inline-block; background: #1a4f91; color: #fff; text-decoration: none; padding: 10px 22px; border-radius: 8px; font-size: 13px; font-weight: 700;">
                                Kembali ke Dashboard
                            </a>
                        </div>
                    `;
                } else if (isCurrentOpen && typeof window.tampilkanViewPengajuanDiMain === 'function') {
                    window.tampilkanViewPengajuanDiMain(currentJenis);
                }
            }

            ['utama', 'aset', 'master', 'laporan'].forEach(grup => {
                const header = document.querySelector(`.menu-section-title[data-section-group="${grup}"]`);
                const items = Array.from(document.querySelectorAll(`[data-menu-group="${grup}"]`));
                const adaYangTampil = items.some(it => it.style.display !== 'none');
                if (header) {
                    header.style.display = adaYangTampil ? 'block' : 'none';
                }
            });

            const pModul = perms[MODUL_HALAMAN_AKTIF] || { view: true, create: true, edit: true, delete: true, export: true };
            const bolehView = (MODUL_HALAMAN_AKTIF === 'pengajuan') ? mainPengajuanAllowed : !!pModul.view;
            const bolehCreate = bolehView && !!pModul.create;
            const bolehEdit = bolehView && !!pModul.edit;
            const bolehDelete = bolehView && !!pModul.delete;
            const bolehExport = bolehView && (pModul.export !== undefined ? !!pModul.export : true);

            let overlay = document.getElementById('perm-revoked-overlay');
            if (!bolehView) {
                if (!overlay) {
                    overlay = document.createElement('div');
                    overlay.id = 'perm-revoked-overlay';
                    overlay.className = 'perm-revoked-overlay';
                    overlay.innerHTML = `
                        <div class="perm-revoked-card">
                            <div style="margin-bottom: 12px; color: #ef4444; display: flex; justify-content: center;"><svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg></div>
                            <h2 style="color: #0f172a; font-size: 20px; font-weight: 800; margin-bottom: 8px;">Hak Akses Halaman Dicabut</h2>
                            <p style="color: #64748b; font-size: 13px; line-height: 1.6; margin-bottom: 22px;">
                                Master Admin telah menonaktifkan akses melihat pada modul ini untuk role Anda secara real-time.
                            </p>
                            <a href="{{ route('admin.dashboard') }}" style="display: inline-block; background: #1a4f91; color: #fff; text-decoration: none; padding: 10px 22px; border-radius: 8px; font-size: 13px; font-weight: 700;">
                                Kembali ke Dashboard
                            </a>
                        </div>
                    `;
                    document.body.appendChild(overlay);
                }
            } else if (overlay) {
                overlay.remove();
            }

            setElemenVisible([
                'button[onclick*="openSidebarTambah"]',
                'button[onclick*="openModalTambahStok"]',
                '#btn-laporan-stok-tambah',
                'button[onclick*="openModalTambahPermintaanStok"]',
                'button[onclick*="openModalImport"]',
                'button[onclick*="prosesGenerateSemua"]',
                '.btn-generate-semua-qr',
                '#btn-simpan-kategori',
                '#btn-simpan-aset',
                '#btn-simpan-status',
                '#btn-utama-pdf',
                '#btn-utama-excel',
                'button[onclick*="bukaModalPreviewLaporan"]',
                'button[onclick*="eksekusiCetakPdfResmi"]',
                'button[onclick*="eksekusiUnduhExcelResmi"]'
            ], bolehCreate);

            document.querySelectorAll('button[onclick*="prosesBuatQR"], .btn-create-single-qr').forEach(btn => {
                const txt = (btn.textContent || '').trim().toLowerCase();
                if (txt.includes('buat') || btn.classList.contains('btn-create-single-qr')) {
                    btn.style.display = bolehCreate ? '' : 'none';
                    let badgeReadonlyQr = btn.parentElement?.querySelector('.qr-readonly-placeholder');
                    if (!bolehCreate) {
                        if (!badgeReadonlyQr && btn.parentElement) {
                            badgeReadonlyQr = document.createElement('div');
                            badgeReadonlyQr.className = 'qr-readonly-placeholder';
                            badgeReadonlyQr.style.cssText = 'width:100%; padding:8px 12px; border-radius:8px; background:#f1f5f9; color:#64748b; font-size:12px; font-weight:600; text-align:center; border:1px dashed #cbd5e1;';
                            badgeReadonlyQr.textContent = 'Belum Ada QR (Akses Tambah Dibatasi)';
                            btn.parentElement.appendChild(badgeReadonlyQr);
                        }
                    } else if (badgeReadonlyQr) {
                        badgeReadonlyQr.remove();
                    }
                }
            });

            ['#form-kategori', '#form-aset', '#form-status-aset'].forEach(formSel => {
                const formEl = document.querySelector(formSel);
                if (formEl) {
                    const cardBox = formEl.closest('.card-box');
                    const layoutGrid = formEl.closest('.layout-grid');
                    if (cardBox) {
                        cardBox.style.display = bolehCreate ? '' : 'none';
                    }
                    if (layoutGrid) {
                        layoutGrid.style.gridTemplateColumns = bolehCreate ? '' : '1fr';
                    }
                }
            });

            document.querySelectorAll('main form[method="POST"], main form[method="post"]').forEach(formEl => {
                const actionUrl = (formEl.getAttribute('action') || '').toLowerCase();
                if (MODUL_HALAMAN_AKTIF === 'pengajuan' || actionUrl.includes('pengajuan') || actionUrl.includes('logout') || formEl.classList.contains('form-verifikasi-pengajuan') || formEl.classList.contains('chip-edit-form') || formEl.classList.contains('form-delete-kategori')) return;
                const methodInput = formEl.querySelector('input[name="_method"]');
                const methodVal = methodInput ? (methodInput.value || '').toUpperCase() : 'POST';

                if (methodVal === 'POST' && !actionUrl.includes('clear')) {
                    const parentGrid = formEl.closest('.layout-grid');
                    const parentCard = formEl.closest('.card-box');
                    if (parentGrid && parentCard) {
                        parentCard.style.display = bolehCreate ? '' : 'none';
                        parentGrid.style.gridTemplateColumns = bolehCreate ? '' : '1fr';
                    } else {
                        const btnSub = formEl.querySelector('button[type="submit"]');
                        if (btnSub) btnSub.style.display = bolehCreate ? '' : 'none';
                        formEl.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach(inp => {
                            if (!bolehCreate) {
                                if (!inp.disabled) {
                                    inp.setAttribute('data-perm-disabled', '1');
                                    inp.disabled = true;
                                }
                            } else if (inp.getAttribute('data-perm-disabled') === '1') {
                                inp.removeAttribute('data-perm-disabled');
                                inp.disabled = false;
                            }
                        });
                    }
                }
            });

            if (!bolehCreate) {
                const sbTambah = document.getElementById('sidebarTambahAset');
                if (sbTambah) sbTambah.classList.remove('show');
                const modalTambahStok = document.getElementById('modalTambahStok');
                if (modalTambahStok) modalTambahStok.classList.remove('show');
                const modalTambahPermintaan = document.getElementById('modalTambahPermintaanStok');
                if (modalTambahPermintaan) modalTambahPermintaan.classList.remove('show');
                const modalImp = document.getElementById('modalImportExcel');
                if (modalImp) modalImp.classList.remove('show');
                const modalPrevLap = document.getElementById('modalPreviewLaporan');
                if (modalPrevLap) {
                    modalPrevLap.classList.remove('show');
                    document.body.style.overflow = '';
                }
            }

            setElemenVisible([
                '#btn-export-excel-aset',
                '#btn-stok-export-excel',
                '#btn-laporan-stok-excel',
                '#btn-laporan-stok-pdf',
                '#btn-cetak-pdf-tracking',
                '#btn-export-csv-tracking',
                '#wrap-tombol-ekspor-kendaraan',
                '#btn-export-excel-kendaraan',
                '#btn-export-pdf-kendaraan',
                'a[href*="export"]',
                'button[onclick*="bukaModalPilihCabangExcel"]',
                'button[onclick*="unduhExcelDataStok"]',
                'button[onclick*="unduhExcelLaporanDataStok"]'
            ], bolehExport);

            if (!bolehExport) {
                const modalExpExcel = document.getElementById('modalExportExcel');
                if (modalExpExcel) modalExpExcel.classList.remove('show');
            }

            setElemenVisible([
                '.btn-edit-sm',
                'button[onclick*="enableInlineEdit"]',
                'button[onclick*="enableEditMode"]',
                'button[onclick*="prosesUpdateSemua"]',
                '.btn-update-semua-qr',
                '.btn-update-single-qr'
            ], bolehEdit);

            document.querySelectorAll('.card-footer button.btn-qr:not(.btn-lihat-qr)').forEach(btn => {
                const txt = (btn.textContent || '').trim().toLowerCase();
                if (txt.includes('update')) {
                    btn.style.display = bolehEdit ? '' : 'none';
                }
            });

            if (!bolehEdit) {
                document.querySelectorAll('.chip-wrapper.is-editing').forEach(w => w.classList.remove('is-editing'));
                if (typeof window.setViewMode === 'function' && document.getElementById('modalDetailAset')?.classList.contains('show')) {
                    window.setViewMode();
                }
                const modalEditStok = document.getElementById('modalEditStok');
                if (modalEditStok) modalEditStok.classList.remove('show');
            }

            setElemenVisible([
                '.btn-delete-sm',
                '.btn-hapus-checklist',
                '.col-checkbox-hapus',
                '.form-delete-kategori',
                'button[onclick*="submitHapusAset"]',
                'form[action*="clear"]',
                '.header-actions .btn-danger-soft'
            ], bolehDelete);

            document.querySelectorAll('main form').forEach(formEl => {
                if (formEl.id === 'form-delete-fisik') return;
                const methodInput = formEl.querySelector('input[name="_method"]');
                if (methodInput && (methodInput.value || '').toUpperCase() === 'DELETE') {
                    formEl.style.display = bolehDelete ? '' : 'none';
                }
            });

            document.querySelectorAll('.chip-actions').forEach(actEl => {
                actEl.style.display = (!bolehEdit && !bolehDelete) ? 'none' : '';
            });

            let dynStyle = document.getElementById('perm-dynamic-style');
            if (!dynStyle) {
                dynStyle = document.createElement('style');
                dynStyle.id = 'perm-dynamic-style';
                document.head.appendChild(dynStyle);
            }
            let cssRules = [];
            if (!bolehCreate) {
                cssRules.push(`
                    button[onclick*="openSidebarTambah"],
                    button[onclick*="openModalTambahStok"],
                    #btn-laporan-stok-tambah,
                    button[onclick*="openModalTambahPermintaanStok"],
                    button[onclick*="openModalImport"],
                    button[onclick*="prosesGenerateSemua"],
                    .btn-generate-semua-qr,
                    .btn-create-single-qr,
                    #btn-simpan-kategori,
                    #btn-simpan-aset,
                    #btn-simpan-status,
                    #btn-utama-pdf,
                    #btn-utama-excel,
                    button[onclick*="bukaModalPreviewLaporan"],
                    button[onclick*="eksekusiCetakPdfResmi"],
                    button[onclick*="eksekusiUnduhExcelResmi"] {
                        display: none !important;
                    }
                `);
            }
            if (!bolehEdit) {
                cssRules.push(`
                    .btn-edit-sm,
                    button[onclick*="enableInlineEdit"],
                    button[onclick*="enableEditMode"],
                    button[onclick*="prosesUpdateSemua"],
                    .btn-update-semua-qr,
                    .btn-update-single-qr,
                    .chip-edit-form {
                        display: none !important;
                    }
                `);
            }
            if (!bolehDelete) {
                cssRules.push(`
                    .btn-delete-sm,
                    .btn-hapus-checklist,
                    .col-checkbox-hapus,
                    .form-delete-kategori,
                    button[onclick*="submitHapusAset"],
                    .btn-hapus-lampiran,
                    form[action*="clear"],
                    .header-actions .btn-danger-soft {
                        display: none !important;
                    }
                `);
            }
            if (!bolehExport) {
                cssRules.push(`
                    #btn-export-excel-aset,
                    #btn-stok-export-excel,
                    #btn-laporan-stok-excel,
                    #btn-laporan-stok-pdf,
                    #btn-cetak-pdf-tracking,
                    #btn-export-csv-tracking,
                    #wrap-tombol-ekspor-kendaraan,
                    #btn-export-excel-kendaraan,
                    #btn-export-pdf-kendaraan,
                    a[href*="export"],
                    button[onclick*="bukaModalPilihCabangExcel"],
                    button[onclick*="unduhExcelDataStok"],
                    button[onclick*="unduhExcelLaporanDataStok"] {
                        display: none !important;
                    }
                `);
            }
            if (!bolehEdit && !bolehDelete) {
                cssRules.push(`
                    .chip-actions,
                    .chip-wrapper.active .chip-actions {
                        display: none !important;
                    }
                `);
            }
            dynStyle.textContent = cssRules.join('\n');

            const MODUL_CAPS = {
                dashboard: ['view'],
                pengajuan: ['view'],
                notifikasi: ['view'],
                data_aset: ['view', 'create', 'edit', 'delete', 'export'],
                data_stok: ['view', 'create', 'edit', 'delete', 'export'],
                barcode_aset: ['view', 'create', 'edit'],
                tracking_pengadaan: ['view', 'export'],
                pembayaran_kendaraan: ['view', 'edit', 'export'],
                kategori_aset: ['view', 'create', 'edit', 'delete'],
                cabang: ['view', 'create', 'edit', 'delete'],
                divisi: ['view', 'create', 'edit', 'delete'],
                jabatan: ['view', 'create', 'edit', 'delete'],
                lokasi: ['view', 'create', 'edit', 'delete'],
                laporan: ['view', 'create'],
                laporan_data_stok: ['view', 'create', 'export'],
                riwayat_aktivitas: ['view', 'delete']
            };
            const capsModulIni = MODUL_CAPS[MODUL_HALAMAN_AKTIF] || ['view'];
            const punyaAksiSelainView = capsModulIni.length > 1;
            const semuaAksiAktif = (!capsModulIni.includes('create') || bolehCreate)
                && (!capsModulIni.includes('edit') || bolehEdit)
                && (!capsModulIni.includes('delete') || bolehDelete)
                && (!capsModulIni.includes('export') || bolehExport);
            const semuaAksiMati = (!capsModulIni.includes('create') || !bolehCreate)
                && (!capsModulIni.includes('edit') || !bolehEdit)
                && (!capsModulIni.includes('delete') || !bolehDelete)
                && (!capsModulIni.includes('export') || !bolehExport);

            const mainEl = document.querySelector('main');
            let bannerEl = document.getElementById('admin-perm-status-banner');

            if (bolehView && punyaAksiSelainView && !semuaAksiAktif) {
                if (!bannerEl && mainEl) {
                    bannerEl = document.createElement('div');
                    bannerEl.id = 'admin-perm-status-banner';
                    bannerEl.className = 'perm-readonly-banner';
                    const headerEl = mainEl.querySelector('.main-header');
                    if (headerEl && headerEl.nextSibling) {
                        mainEl.insertBefore(bannerEl, headerEl.nextSibling);
                    } else {
                        mainEl.prepend(bannerEl);
                    }
                }
                if (bannerEl) {
                    if (semuaAksiMati) {
                        bannerEl.innerHTML = `
                            <span style="display:inline-flex; align-items:center; gap:6px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg><span><strong>Mode Hanya Lihat (Read-Only):</strong></span> Anda hanya memiliki akses melihat pada halaman ini. Fitur perubahan/aksi data dinonaktifkan oleh Master Admin.</span>
                            <span style="font-size: 11px; background: #fef3c7; border: 1px solid #f59e0b; padding: 3px 8px; border-radius: 999px; white-space: nowrap;">Read-Only</span>
                        `;
                    } else {
                        const izinAktif = ['Lihat'];
                        if (capsModulIni.includes('create') && bolehCreate) izinAktif.push(MODUL_HALAMAN_AKTIF === 'barcode_aset' ? 'Generate QR' : (MODUL_HALAMAN_AKTIF === 'laporan_data_stok' ? 'Catat Permintaan' : 'Tambah'));
                        if (capsModulIni.includes('edit') && bolehEdit) izinAktif.push(MODUL_HALAMAN_AKTIF === 'barcode_aset' ? 'Update QR' : (MODUL_HALAMAN_AKTIF === 'pembayaran_kendaraan' ? 'Isi & Ubah Jadwal' : 'Ubah'));
                        if (capsModulIni.includes('delete') && bolehDelete) izinAktif.push(MODUL_HALAMAN_AKTIF === 'riwayat_aktivitas' ? 'Bersihkan Log' : 'Hapus');
                        if (capsModulIni.includes('export') && bolehExport) izinAktif.push(MODUL_HALAMAN_AKTIF === 'tracking_pengadaan' ? 'Cetak PDF & CSV' : ((MODUL_HALAMAN_AKTIF === 'laporan_data_stok' || MODUL_HALAMAN_AKTIF === 'pembayaran_kendaraan') ? 'Ekspor Excel & PDF' : 'Ekspor Excel'));
                        bannerEl.innerHTML = `
                            <span style="display:inline-flex; align-items:center; gap:6px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg><span><strong>Hak Akses Dibatasi oleh Master Admin:</strong></span> Izin aktif Anda pada halaman ini adalah <strong>${izinAktif.join(' + ')}</strong>.</span>
                            <span style="font-size: 11px; background: #fef3c7; border: 1px solid #f59e0b; padding: 3px 8px; border-radius: 999px; white-space: nowrap;">Akses Terbatas</span>
                        `;
                    }
                }
            } else if (bannerEl) {
                bannerEl.remove();
            }

            if (isRealtimeUpdate) {
                tampilkanToastPerubahanAkses('Hak akses Anda baru saja diperbarui oleh Master Admin secara Real-Time!');
            }
        }

        window.__applyRealtimePermissions = function (nextPerms, nextVer) {
            if (!nextPerms || typeof nextPerms !== 'object') return;
            const verNum = nextVer || 0;
            const prevJson = JSON.stringify(currentPerms);
            const nextJson = JSON.stringify(nextPerms);
            if ((verNum && verNum !== currentVersion) || prevJson !== nextJson) {
                if (verNum) currentVersion = verNum;
                currentPerms = nextPerms;
                terapkanHakAksesKeLayar(currentPerms, true);
            }
        };

        window.__reapplyAdminPermissions = function () {
            if (currentPerms) {
                terapkanHakAksesKeLayar(currentPerms, false);
            }
        };

        window.perbaruiBadgePengajuanSidebar = function (ringkasan) {
            if (!ringkasan) return;
            const totalPending = Number(ringkasan.total_pending || 0);
            const perJenis = ringkasan.per_jenis || {};

            const badgeTotal = document.getElementById('badge-sidebar-pengajuan-total');
            const chevron = document.querySelector('#btn-sidebar-pengajuan .chevron-pengajuan');
            if (badgeTotal) {
                badgeTotal.textContent = String(totalPending);
                badgeTotal.classList.toggle('is-hidden', totalPending <= 0);
                badgeTotal.style.display = totalPending > 0 ? 'inline-flex' : 'none';
                badgeTotal.title = totalPending + ' pengajuan menunggu verifikasi Admin';
            }
            if (chevron) {
                chevron.classList.toggle('has-badge', totalPending > 0);
            }

            ['perpindahan', 'peleburan', 'servis', 'lainnya_aset', 'permintaan', 'lainnya_stok'].forEach(function (j) {
                const cnt = Number(perJenis[j] || 0);
                const subBadge = document.getElementById('badge-sub-pengajuan-' + j);
                if (subBadge) {
                    subBadge.textContent = String(cnt);
                    subBadge.classList.toggle('is-hidden', cnt <= 0);
                    subBadge.style.display = cnt > 0 ? 'inline-flex' : 'none';
                }
                document.querySelectorAll('.submenu-pengajuan-btn[data-jenis="' + j + '"]').forEach(function (btn) {
                    btn.classList.toggle('has-pending', cnt > 0);
                });
            });
        };

        let sedangCekPerm = false;
        async function cekPerubahanPermissionRealtime() {
            if (sedangCekPerm || document.hidden) return;
            sedangCekPerm = true;
            try {
                const liveVersionEndpoint = (document.getElementById('live-sync-version-url')?.value || '/_live-sync/version');
                const pollUrl = new URL(liveVersionEndpoint, window.location.origin);
                pollUrl.searchParams.set('scope', 'perm');
                pollUrl.searchParams.set('_check_permissions_rt', Date.now());

                const res = await fetch(pollUrl.toString(), {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'Cache-Control': 'no-cache'
                    }
                });

                if (res.ok) {
                    const data = await res.json();
                    if (data) {
                        if (data.pengajuan_pending) {
                            window.perbaruiBadgePengajuanSidebar(data.pengajuan_pending);
                        }
                        if (data.kendaraan_due && typeof window.perbaruiTopbarKendaraanDue === 'function') {
                            window.perbaruiTopbarKendaraanDue(data.kendaraan_due);
                        }
                        if (data.permissions) {
                            window.__applyRealtimePermissions(data.permissions, data.perm_updated_at || data.updated_at || 0);
                        }
                    }
                }
            } catch (e) {
            } finally {
                sedangCekPerm = false;
            }
        }

        const INFO_KATEGORI_PENGAJUAN = {
            perpindahan: {
                judul: 'Pengajuan Perpindahan (Data Aset)',
                ikon: '',
                deskripsi: 'Kelola mutasi dan perpindahan penempatan ruangan atau cabang aset inventaris.'
            },
            peleburan: {
                judul: 'Pengajuan Peleburan (Data Aset)',
                ikon: '',
                deskripsi: 'Ajukan penghapusan atau peleburan aset fisik yang sudah rusak berat / tidak layak pakai.'
            },
            servis: {
                judul: 'Pengajuan Servis (Data Aset)',
                ikon: '',
                deskripsi: 'Ajukan perbaikan dan perawatan berkala (maintenance) untuk aset yang bermasalah.'
            },
            lainnya_aset: {
                judul: 'Pengajuan Lainnya (Data Aset)',
                ikon: '',
                deskripsi: 'Kelola pengajuan khusus lainnya yang berkaitan dengan Data Aset.'
            },
            permintaan: {
                judul: 'Pengajuan Permintaan (Data Stok)',
                ikon: '',
                deskripsi: 'Kelola permohonan permintaan alokasi barang Data Stok dari cabang / user.'
            },
            lainnya_stok: {
                judul: 'Pengajuan Lainnya (Data Stok)',
                ikon: '',
                deskripsi: 'Kelola pengajuan khusus lainnya yang berkaitan dengan persediaan Data Stok.'
            }
        };

        function pastikanPanelUtamaPengajuanAda() {
            const mainEl = document.querySelector('main');
            if (!mainEl) return null;

            let panel = document.getElementById('panel-utama-pengajuan');
            if (!panel) {
                panel = document.createElement('div');
                panel.id = 'panel-utama-pengajuan';
                panel.className = 'pengajuan-view-container';
                panel.innerHTML = `
                    <header class="main-header" style="border-bottom: 2px solid var(--border-color); padding-bottom: 15px;">
                        <div class="header-title">
                            <h1 style="font-size: 25px; font-weight: 800; color: var(--primary-color);">Menu Pengajuan Aset &amp; Stok</h1>
                            <p style="font-size: 13px; color: var(--text-muted); font-weight: 500; margin-top: 5px;">
                                Pilih jenis pengajuan untuk Data Aset (Perpindahan, Peleburan, Servis, Lainnya) atau Data Stok (Permintaan, Lainnya).
                            </p>
                        </div>
                    </header>

                    <div class="pengajuan-top-buttons">
                        <button type="button" class="btn-tab-pengajuan active" data-tab-jenis="perpindahan" onclick="pilihKategoriPengajuan('perpindahan')">
                            <span>Pengajuan Perpindahan</span>
                        </button>
                        <button type="button" class="btn-tab-pengajuan" data-tab-jenis="peleburan" onclick="pilihKategoriPengajuan('peleburan')">
                            <span>Pengajuan Peleburan</span>
                        </button>
                        <button type="button" class="btn-tab-pengajuan" data-tab-jenis="servis" onclick="pilihKategoriPengajuan('servis')">
                            <span>Pengajuan Servis</span>
                        </button>
                        <button type="button" class="btn-tab-pengajuan" data-tab-jenis="lainnya_aset" onclick="pilihKategoriPengajuan('lainnya_aset')">
                            <span>Pengajuan Lainnya (Aset)</span>
                        </button>
                        <button type="button" class="btn-tab-pengajuan" data-tab-jenis="permintaan" onclick="pilihKategoriPengajuan('permintaan')">
                            <span>Pengajuan Permintaan (Stok)</span>
                        </button>
                        <button type="button" class="btn-tab-pengajuan" data-tab-jenis="lainnya_stok" onclick="pilihKategoriPengajuan('lainnya_stok')">
                            <span>Pengajuan Lainnya (Stok)</span>
                        </button>
                    </div>

                    <div class="pengajuan-content-card" id="kartu-isi-pengajuan">
                        <h2 id="judul-isi-pengajuan" style="font-size: 18px; font-weight: 800; color: var(--primary-color); margin-bottom: 6px;">
                            Pengajuan Perpindahan (Data Aset)
                        </h2>
                        <p id="deskripsi-isi-pengajuan" style="font-size: 13px; color: #64748b; margin-bottom: 16px;">
                            Kelola mutasi dan perpindahan penempatan ruangan atau cabang aset inventaris.
                        </p>
                        <div style="padding: 30px 20px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; text-align: center; color: #64748b; font-size: 13px; font-weight: 600;">
                            Silakan pilih atau kelola data pada kategori <strong id="label-kategori-aktif" style="color: var(--primary-color);">Pengajuan Perpindahan (Data Aset)</strong>.
                        </div>
                    </div>
                `;
                mainEl.prepend(panel);
            }
            return panel;
        }

        window.tampilkanViewPengajuanDiMain = function (jenis = 'perpindahan') {
            const mainEl = document.querySelector('main');
            if (!mainEl) return;

            const panel = pastikanPanelUtamaPengajuanAda();
            if (!panel) return;

            const listJenis = ['perpindahan', 'peleburan', 'servis', 'lainnya_aset', 'permintaan', 'lainnya_stok'];
            listJenis.forEach(j => {
                const sk = 'pengajuan_' + j;
                const boleh = currentPerms && currentPerms[sk] ? !!currentPerms[sk].view : true;
                document.querySelectorAll(`.btn-tab-pengajuan[data-tab-jenis="${j}"]`).forEach(b => {
                    b.style.display = boleh ? 'flex' : 'none';
                });
            });

            Array.from(mainEl.children).forEach(child => {
                if (child.id !== 'panel-utama-pengajuan' && child.id !== 'admin-perm-status-banner') {
                    if (!child.hasAttribute('data-original-display')) {
                        child.setAttribute('data-original-display', child.style.display || '');
                    }
                    child.style.display = 'none';
                }
            });

            panel.classList.add('active');

            document.querySelectorAll('sidebar .menu-item').forEach(el => el.classList.remove('active'));
            const btnPengajuan = document.getElementById('btn-sidebar-pengajuan');
            if (btnPengajuan) btnPengajuan.classList.add('active');

            const info = INFO_KATEGORI_PENGAJUAN[jenis] || INFO_KATEGORI_PENGAJUAN.perpindahan;

            document.querySelectorAll('.submenu-pengajuan-btn').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-jenis') === jenis);
            });
            document.querySelectorAll('.btn-tab-pengajuan').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-tab-jenis') === jenis);
            });

            const kartuIsi = document.getElementById('kartu-isi-pengajuan');
            const subKeyCek = 'pengajuan_' + jenis;
            const subDiizinkan = (!currentPerms || !currentPerms[subKeyCek]) ? true : !!currentPerms[subKeyCek].view;
            if (!subDiizinkan && kartuIsi) {
                kartuIsi.innerHTML = `
                    <div style="padding: 38px 20px; text-align: center;">
                        <div style="margin-bottom: 10px; color: #ef4444; display: flex; justify-content: center;"><svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg></div>
                        <h3 style="color: #0f172a; font-size: 19px; font-weight: 800; margin-bottom: 8px;">Hak Akses ${info.judul} Dicabut</h3>
                        <p style="color: #64748b; font-size: 13px; max-width: 480px; margin: 0 auto 18px auto; line-height: 1.6;">
                            Master Admin telah menutup / menonaktifkan akses pada <strong>${info.judul}</strong> untuk role Anda secara real-time.
                        </p>
                        <a href="{{ route('admin.dashboard') }}" style="display: inline-block; background: #1a4f91; color: #fff; text-decoration: none; padding: 10px 22px; border-radius: 8px; font-size: 13px; font-weight: 700;">
                            Kembali ke Dashboard
                        </a>
                    </div>
                `;
                return;
            }
            if (kartuIsi && !document.getElementById('judul-isi-pengajuan')) {
                kartuIsi.innerHTML = `
                    <h2 id="judul-isi-pengajuan" style="font-size: 18px; font-weight: 800; color: var(--primary-color); margin-bottom: 6px;"></h2>
                    <p id="deskripsi-isi-pengajuan" style="font-size: 13px; color: #64748b; margin-bottom: 16px;"></p>
                    <div style="padding: 30px 20px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; text-align: center; color: #64748b; font-size: 13px; font-weight: 600;">
                        Silakan pilih atau kelola data pada kategori <strong id="label-kategori-aktif" style="color: var(--primary-color);"></strong>.
                    </div>
                `;
            }
            const judulEl = document.getElementById('judul-isi-pengajuan');
            const deskEl = document.getElementById('deskripsi-isi-pengajuan');
            const labelAktifEl = document.getElementById('label-kategori-aktif');
            if (judulEl) judulEl.textContent = info.judul;
            if (deskEl) deskEl.textContent = info.deskripsi;
            if (labelAktifEl) labelAktifEl.textContent = info.judul;
        };

        const URL_HALAMAN_PENGAJUAN = JSON.parse(document.getElementById('json-admin-url-pengajuan').value || '""');

        let sedangPindahHalaman = false;
        let sedangUnloadHalaman = false;
        let sedangUnduhFileSampai = 0;
        let jumlahRequestDataAktif = 0;
        let timerProgresJaringan = null;
        let timerTahapKoneksi = null;
        let waktuMulaiNavigasi = 0;

        function apakahLinkUnduhanFile(linkEl, rawHref, targetUrl) {
            if (!linkEl) return false;
            if (linkEl.hasAttribute('download') || linkEl.hasAttribute('data-no-loader')) return true;

            const hrefLower = String(rawHref || '').toLowerCase();
            if (
                hrefLower.includes('download-lampiran') ||
                hrefLower.includes('view-lampiran') ||
                hrefLower.includes('download-foto-barang') ||
                hrefLower.includes('view-foto-barang') ||
                hrefLower.includes('template-import') ||
                hrefLower.includes('export-excel')
            ) {
                return true;
            }

            if (targetUrl) {
                const exportParam = (targetUrl.searchParams.get('export') || '').toLowerCase();
                if (exportParam === 'csv' || exportParam === 'excel' || exportParam === 'xlsx') {
                    return true;
                }
                const pathLower = targetUrl.pathname.toLowerCase();
                if (pathLower.includes('template-import') || pathLower.includes('export-excel')) {
                    return true;
                }
            }

            return false;
        }

        function deteksiInfoKoneksiJaringan() {
            const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
            if (conn) {
                const tipe = (conn.effectiveType || '').toUpperCase();
                const rtt = typeof conn.rtt === 'number' && conn.rtt > 0 ? `${conn.rtt} ms` : '';
                if (tipe || rtt) {
                    return `Jaringan ${tipe || 'Aktif'}${rtt ? ' • Ping ' + rtt : ''}`;
                }
            }
            return 'Menunggu respons jaringan server...';
        }

        function apakahRequestHarusTampilkanLoader(urlInput, methodInput) {
            const strUrl = String(urlInput || '');
            const method = String(methodInput || 'GET').toUpperCase();

            if (
                strUrl.includes('_check_permissions_rt') ||
                strUrl.includes('_poll_pengajuan_rt') ||
                strUrl.includes('/pengajuan/') ||
                strUrl.includes('_poll_pembayaran_kendaraan_rt') ||
                strUrl.includes('/pembayaran-kendaraan/') ||
                strUrl.includes('_perm_sync=') ||
                strUrl.includes('_poll_riwayat_realtime') ||
                strUrl.includes('_riwayat_realtime=') ||
                strUrl.includes('poll_requests') ||
                strUrl.includes('_notif_reset_action') ||
                strUrl.includes('_login_lock_action') ||
                strUrl.includes('_cache_lampiran_info') ||
                strUrl.includes('_sync_lampiran_meta') ||
                strUrl.includes('view-lampiran') ||
                strUrl.includes('view-foto-barang') ||
                strUrl.includes('download-foto-barang') ||
                strUrl.includes('barcode-c39') ||
                strUrl.includes('generate-qr') ||
                strUrl.includes('_log_cetak_laporan') ||
                strUrl.includes('_roles_action=save_permissions') ||
                strUrl.includes('_live-sync') ||
                strUrl.includes('_live_sync_page') ||
                strUrl.includes('export-cabang') ||
                strUrl.includes('export-excel') ||
                strUrl.includes('export-pdf')
            ) {
                return false;
            }

            if (method !== 'GET') {
                return true;
            }

            return strUrl.includes('_bulk_delete_aset') || strUrl.includes('_clear_riwayat_scoped');
        }

        window.tampilkanLoadingPindahHalaman = function (judulKustom, subjudulKustom) {
            const overlay = document.getElementById('global-page-nav-loader');
            if (!overlay) return;

            sedangPindahHalaman = true;
            waktuMulaiNavigasi = Date.now();

            const titleEl = document.getElementById('nav-loading-title');
            const subEl = document.getElementById('nav-loading-subtitle');
            const netStatusEl = document.getElementById('nav-network-status');
            const netDotEl = document.getElementById('nav-network-dot');
            const barEl = document.getElementById('nav-top-progress-bar');

            if (titleEl) titleEl.textContent = judulKustom || 'Memuat Data Halaman...';
            if (subEl) subEl.textContent = subjudulKustom || 'Sedang menyiapkan dan memuat data dari server, mohon tunggu...';
            if (netStatusEl) netStatusEl.textContent = deteksiInfoKoneksiJaringan();
            if (netDotEl) netDotEl.style.background = '#10b981';

            overlay.classList.add('active');
            document.body.style.cursor = 'wait';

            let progresSaatIni = 18;
            if (barEl) barEl.style.width = progresSaatIni + '%';

            if (timerProgresJaringan) clearInterval(timerProgresJaringan);
            timerProgresJaringan = setInterval(function () {
                const durasiMs = Date.now() - waktuMulaiNavigasi;
                const sisa = 92 - progresSaatIni;
                if (sisa > 0.5) {
                    progresSaatIni += Math.max(0.4, sisa * 0.08);
                    if (barEl) barEl.style.width = progresSaatIni.toFixed(1) + '%';
                }

                if (durasiMs > 4500) {
                    if (titleEl) titleEl.textContent = 'Koneksi Jaringan Sedang Lambat...';
                    if (subEl) subEl.textContent = 'Permintaan Anda sedang diproses oleh server. Halaman akan terbuka otomatis begitu data selesai dimuat.';
                    if (netStatusEl) netStatusEl.textContent = `Waktu tunggu: ${(durasiMs / 1000).toFixed(1)} dtk • Mohon tetap tunggu`;
                    if (netDotEl) netDotEl.style.background = '#f59e0b';
                } else if (durasiMs > 1600) {
                    if (subEl) subEl.textContent = 'Sedang memuat data halaman dari server sesuai kecepatan jaringan Anda...';
                    if (netStatusEl) netStatusEl.textContent = `Memuat data (${(durasiMs / 1000).toFixed(1)} dtk)...`;
                }
            }, 150);
        };

        window.sembunyikanLoadingPindahHalaman = function () {
            sedangUnloadHalaman = false;
            sedangPindahHalaman = false;
            if (timerProgresJaringan) {
                clearInterval(timerProgresJaringan);
                timerProgresJaringan = null;
            }
            if (timerTahapKoneksi) {
                clearTimeout(timerTahapKoneksi);
                timerTahapKoneksi = null;
            }
            const barEl = document.getElementById('nav-top-progress-bar');
            if (barEl) barEl.style.width = '100%';

            const overlay = document.getElementById('global-page-nav-loader');
            if (overlay) {
                overlay.classList.remove('active');
            }
            document.body.style.cursor = '';
        };

        if (document.readyState === 'loading') {
            window.tampilkanLoadingPindahHalaman('Memuat Data Halaman...', 'Sedang menyiapkan dan memuat data dari server, mohon tunggu...');
        }

        if (typeof window.fetch === 'function') {
            const fetchAsli = window.fetch.bind(window);
            window.fetch = function (input, init) {
                const urlTarget = typeof input === 'string' ? input : (input && input.url ? input.url : '');
                const methodTarget = (init && init.method) ? init.method : (input && input.method ? input.method : 'GET');
                const gunakanLoader = apakahRequestHarusTampilkanLoader(urlTarget, methodTarget);

                if (gunakanLoader) {
                    jumlahRequestDataAktif++;
                    if (!sedangPindahHalaman) {
                        window.tampilkanLoadingPindahHalaman('Memuat Data...', 'Sedang memproses dan memuat data dari server, mohon tunggu...');
                    }
                }

                return fetchAsli(input, init).finally(function () {
                    if (gunakanLoader) {
                        jumlahRequestDataAktif = Math.max(0, jumlahRequestDataAktif - 1);
                        setTimeout(function () {
                            if (jumlahRequestDataAktif === 0 && !sedangUnloadHalaman) {
                                window.sembunyikanLoadingPindahHalaman();
                            }
                        }, 80);
                    }
                });
            };
        }

        if (typeof window.XMLHttpRequest === 'function') {
            const openAsli = XMLHttpRequest.prototype.open;
            const sendAsli = XMLHttpRequest.prototype.send;

            XMLHttpRequest.prototype.open = function (method, url) {
                this._methodTargetLoader = String(method || 'GET');
                this._urlTargetLoader = String(url || '');
                return openAsli.apply(this, arguments);
            };

            XMLHttpRequest.prototype.send = function () {
                const gunakanLoader = apakahRequestHarusTampilkanLoader(this._urlTargetLoader, this._methodTargetLoader);
                if (gunakanLoader) {
                    jumlahRequestDataAktif++;
                    if (!sedangPindahHalaman) {
                        window.tampilkanLoadingPindahHalaman('Memuat Data...', 'Sedang memproses dan memuat data dari server, mohon tunggu...');
                    }
                    this.addEventListener('loadend', function () {
                        jumlahRequestDataAktif = Math.max(0, jumlahRequestDataAktif - 1);
                        setTimeout(function () {
                            if (jumlahRequestDataAktif === 0 && !sedangUnloadHalaman) {
                                window.sembunyikanLoadingPindahHalaman();
                            }
                        }, 80);
                    }, { once: true });
                }
                return sendAsli.apply(this, arguments);
            };
        }

        ['click', 'dblclick', 'submit'].forEach(function (evtName) {
            window.addEventListener(evtName, function (e) {
                if (sedangPindahHalaman) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (typeof e.stopImmediatePropagation === 'function') {
                        e.stopImmediatePropagation();
                    }
                    return false;
                }
            }, true);
        });

        window.addEventListener('keydown', function (e) {
            if (sedangPindahHalaman && (e.key === 'Enter' || e.key === ' ')) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }, true);

        document.addEventListener('click', function (e) {
            if (sedangPindahHalaman || e.defaultPrevented) return;
            if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

            const linkEl = e.target.closest('a[href]');
            if (!linkEl) return;

            const rawHref = (linkEl.getAttribute('href') || '').trim();
            if (!rawHref || rawHref === '#' || rawHref.toLowerCase().startsWith('javascript:')) return;
            if (linkEl.getAttribute('target') === '_blank') return;

            let targetUrl;
            try {
                targetUrl = new URL(linkEl.href, window.location.origin);
            } catch (err) {
                return;
            }

            if (apakahLinkUnduhanFile(linkEl, rawHref, targetUrl)) {
                sedangUnduhFileSampai = Date.now() + 2500;
                return;
            }

            if (targetUrl.origin !== window.location.origin) return;

            if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search && targetUrl.hash !== '') {
                return;
            }

            sedangUnduhFileSampai = 0;

            const teksMenu = (linkEl.textContent || '').replace(/\s+/g, ' ').trim();
            const judulLoad = teksMenu && teksMenu.length < 35
                ? `Membuka ${teksMenu}...`
                : 'Memuat Halaman...';

            sedangUnloadHalaman = true;
            window.tampilkanLoadingPindahHalaman(judulLoad);
        }, false);

        document.addEventListener('submit', function (e) {
            if (sedangPindahHalaman || e.defaultPrevented) return;
            const formEl = e.target;
            if (!formEl || formEl.tagName !== 'FORM') return;
            if (formEl.getAttribute('target') === '_blank') return;

            const idForm = formEl.id || '';
            if (idForm === 'form-tambah-role' || idForm === 'form-clear-riwayat') return;

            setTimeout(function () {
                if (!e.defaultPrevented && !sedangPindahHalaman) {
                    sedangUnloadHalaman = true;
                    window.tampilkanLoadingPindahHalaman('Memproses & Memuat Data...', 'Mohon tunggu, permintaan sedang diproses oleh server.');
                }
            }, 0);
        }, false);

        window.addEventListener('beforeunload', function () {
            if (Date.now() < sedangUnduhFileSampai) return;
            sedangUnloadHalaman = true;
            if (!sedangPindahHalaman) {
                window.tampilkanLoadingPindahHalaman('Memuat Data Halaman...', 'Sedang memuat data dari server, mohon tunggu...');
            }
        });

        window.addEventListener('pageshow', function () {
            window.sembunyikanLoadingPindahHalaman();
        });

        window.addEventListener('load', function () {
            window.sembunyikanLoadingPindahHalaman();
        });

        window.toggleMenuPengajuanSidebar = function (e) {
            if (e) e.preventDefault();
            if (sedangPindahHalaman) return;
            const sedangDiHalamanPengajuan = window.location.pathname.toLowerCase().includes('/pengajuan');
            if (!sedangDiHalamanPengajuan) {
                sedangUnloadHalaman = true;
                window.tampilkanLoadingPindahHalaman('Membuka Menu Pengajuan...');
                window.location.href = URL_HALAMAN_PENGAJUAN;
                return;
            }
            const wrap = document.getElementById('wrap-menu-pengajuan');
            if (!wrap) return;
            wrap.classList.toggle('open');
        };

        window.pilihKategoriPengajuan = function (jenis) {
            if (sedangPindahHalaman) return;
            const targetJenis = jenis || 'perpindahan';
            const sedangDiHalamanPengajuan = window.location.pathname.toLowerCase().includes('/pengajuan');
            if (sedangDiHalamanPengajuan && typeof window.bukaTabPengajuan === 'function') {
                window.bukaTabPengajuan(targetJenis, true);
                return;
            }
            sedangUnloadHalaman = true;
            window.tampilkanLoadingPindahHalaman('Membuka Halaman Pengajuan...');
            window.location.href = URL_HALAMAN_PENGAJUAN + '?jenis=' + encodeURIComponent(targetJenis);
        };

        document.addEventListener('DOMContentLoaded', function () {
            window.sembunyikanLoadingPindahHalaman();
            window.hitungRiwayatBelumDibaca();
            terapkanHakAksesKeLayar(currentPerms, false);
            setInterval(cekPerubahanPermissionRealtime, 1500);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) cekPerubahanPermissionRealtime();
            });
            window.addEventListener('focus', cekPerubahanPermissionRealtime);

            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('pengajuan')) {
                window.pilihKategoriPengajuan(urlParams.get('pengajuan') || 'perpindahan');
            }
        });
    })();
</script>
@include('layouts.kendaraan_due_topbar')
@include('layouts.realtime_sync')
