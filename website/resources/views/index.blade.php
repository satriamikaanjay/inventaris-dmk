@php
    $lockFilePath = storage_path('app/admin_login_locks.json');
    $resetReqFilePath = storage_path('app/password_reset_requests.json');

    $rawClientId = trim((string) (request('client_lock_id') ?: request()->cookie('admin_login_client_id') ?: old('client_lock_id', '')));
    $clientKey = preg_replace('/[^a-zA-Z0-9_\-]/', '', $rawClientId);
    $serverIpKey = 'ip_' . md5((string) request()->ip());
    if ($clientKey === '') {
        $clientKey = $serverIpKey;
    }
    $clientKey = substr($clientKey, 0, 80);

    $allLocks = [
        'failed_count' => 0,
        'is_blocked'   => false,
        'last_email'   => '',
        'blocked_at'   => null,
        'updated_at'   => 0,
        'clients'      => [],
    ];

    if (is_file($lockFilePath)) {
        $decodedLock = json_decode((string) file_get_contents($lockFilePath), true);
        if (is_array($decodedLock)) {
            $allLocks = array_merge($allLocks, $decodedLock);
            if (!isset($allLocks['clients']) || !is_array($allLocks['clients'])) {
                $allLocks['clients'] = [];
            }
        }
    }

    $defaultClientLock = [
        'failed_count' => 0,
        'is_blocked'   => false,
        'last_email'   => '',
        'blocked_at'   => null,
        'updated_at'   => 0,
    ];

    $flashedLock = session('login_client_lock_state');
    if (is_array($flashedLock)) {
        $lockData = array_merge($defaultClientLock, $flashedLock);
    } elseif (isset($allLocks['clients'][$clientKey]) && is_array($allLocks['clients'][$clientKey])) {
        $lockData = array_merge($defaultClientLock, $allLocks['clients'][$clientKey]);
    } else {
        $lockData = $defaultClientLock;
    }

    if (
        $serverIpKey !== $clientKey
        && isset($allLocks['clients'][$serverIpKey])
        && is_array($allLocks['clients'][$serverIpKey])
    ) {
        $ipLockRow = array_merge($defaultClientLock, $allLocks['clients'][$serverIpKey]);
        if (!empty($ipLockRow['is_blocked']) && empty($lockData['is_blocked'])) {
            $lockData = $ipLockRow;
        }
    }

    $sinkronkanGlobalLock = function (array &$locksArr): void {
        $anyBlocked = false;
        $maxFailed = 0;
        $lastEmail = '';
        $blockedAt = null;
        foreach ($locksArr['clients'] ?? [] as $cData) {
            if (!is_array($cData)) {
                continue;
            }
            $fc = (int) ($cData['failed_count'] ?? 0);
            if ($fc > $maxFailed) {
                $maxFailed = $fc;
            }
            if (!empty($cData['is_blocked']) || $fc >= 3) {
                $anyBlocked = true;
                if (!empty($cData['last_email'])) {
                    $lastEmail = (string) $cData['last_email'];
                }
                if (!empty($cData['blocked_at'])) {
                    $blockedAt = (string) $cData['blocked_at'];
                }
            } elseif ($lastEmail === '' && !empty($cData['last_email'])) {
                $lastEmail = (string) $cData['last_email'];
            }
        }
        $locksArr['failed_count'] = $maxFailed;
        $locksArr['is_blocked'] = $anyBlocked;
        $locksArr['last_email'] = $lastEmail;
        $locksArr['blocked_at'] = $anyBlocked ? $blockedAt : null;
        $locksArr['updated_at'] = round(microtime(true) * 1000);
    };

    if (request()->has('_login_lock_action')) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $act = (string) request('_login_lock_action');

        if ($act === 'status') {
            $safeLock = [
                'failed_count' => (int) ($lockData['failed_count'] ?? 0),
                'is_blocked'   => !empty($lockData['is_blocked']),
                'blocked_at'   => $lockData['blocked_at'] ?? null,
                'updated_at'   => $lockData['updated_at'] ?? 0,
            ];
            $userAksesAktifNow = true;
            $rolesFileCheck = storage_path('app/roles_permissions.json');
            clearstatcache(true, $rolesFileCheck);
            if (is_file($rolesFileCheck)) {
                $decRolesCheck = json_decode((string) @file_get_contents($rolesFileCheck), true);
                if (is_array($decRolesCheck) && isset($decRolesCheck['roles']['user']['permissions']['dashboard']['view'])) {
                    $userAksesAktifNow = !empty($decRolesCheck['roles']['user']['permissions']['dashboard']['view']);
                }
            }
            echo json_encode([
                'success'          => true,
                'lock'             => $safeLock,
                'user_akses_aktif' => $userAksesAktifNow,
            ]);
            exit;
        }

        if ($act === 'record_fail') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Pencatatan gagal login hanya diproses melalui autentikasi server.']);
            exit;
        }

        if ($act === 'request_password_reset') {
            if (!request()->ajax() || !hash_equals((string) csrf_token(), (string) request('_token', ''))) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Permintaan tidak valid atau token keamanan kedaluwarsa. Silakan muat ulang halaman.']);
                exit;
            }
            $resetThrottleKey = 'pwd_reset_req|' . request()->ip();
            if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($resetThrottleKey, 5)) {
                echo json_encode(['success' => false, 'message' => 'Terlalu banyak permintaan reset. Silakan tunggu beberapa menit sebelum mengirim ulang.']);
                exit;
            }
            \Illuminate\Support\Facades\RateLimiter::hit($resetThrottleKey, 600);

            $emailReq = substr(strip_tags(trim((string) request('email', ''))), 0, 150);
            $catatanReq = substr(strip_tags(trim((string) request('catatan', ''))), 0, 500);
            $roleTargetReq = strtolower(trim((string) request('role_target', 'admin')));

            if ($emailReq === '') {
                echo json_encode(['success' => false, 'message' => 'Email atau username wajib diisi.']);
                exit;
            }

            if ($roleTargetReq === 'master_admin' || $roleTargetReq === 'masteradmin') {
                $masterResetPath = storage_path('app/master_reset_requests.json');
                $masterReqs = [];
                if (is_file($masterResetPath)) {
                    $decM = json_decode((string) @file_get_contents($masterResetPath), true);
                    if (is_array($decM)) {
                        $masterReqs = $decM;
                    }
                }
                array_unshift($masterReqs, [
                    'id'                => 'mrst_' . round(microtime(true) * 1000),
                    'email_or_username' => $emailReq,
                    'catatan'           => $catatanReq !== '' ? $catatanReq : 'Permintaan reset password Master Admin karena salah/lupa kata sandi.',
                    'ip'                => (string) request()->ip(),
                    'status'            => 'Menunggu',
                    'created_at'        => date('Y-m-d H:i:s'),
                    'resolved_at'       => null,
                ]);
                if (count($masterReqs) > 50) {
                    $masterReqs = array_slice($masterReqs, 0, 50);
                }
                @file_put_contents($masterResetPath, json_encode($masterReqs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                echo json_encode([
                    'success'     => true,
                    'role_target' => 'master_admin',
                    'message'     => 'Permintaan reset password Master Admin berhasil dikirim ke Developer Console.',
                ]);
                exit;
            }

            $namaUserTerdaftar = 'Admin';
            $idUserTerdaftar = null;
            $emailTerdaftar = $emailReq;
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
                    $qUser = \Illuminate\Support\Facades\DB::table('users')->where('email', $emailReq);
                    if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'nama_lengkap')) {
                        $qUser->orWhere('nama_lengkap', $emailReq);
                    }
                    $uRow = $qUser->first();
                    if ($uRow) {
                        $namaUserTerdaftar = $uRow->nama_lengkap ?? ($uRow->name ?? 'Admin');
                        $idUserTerdaftar = $uRow->users_id ?? ($uRow->id ?? null);
                        if (!empty($uRow->email)) {
                            $emailTerdaftar = $uRow->email;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }

            $daftarReq = [];
            if (is_file($resetReqFilePath)) {
                $decReq = json_decode((string) file_get_contents($resetReqFilePath), true);
                if (is_array($decReq)) {
                    $daftarReq = $decReq;
                }
            }

            $idBaru = 'rst_' . round(microtime(true) * 1000);
            $itemReqBaru = [
                'id'         => $idBaru,
                'user_id'    => $idUserTerdaftar,
                'nama'       => $namaUserTerdaftar,
                'email'      => $emailTerdaftar,
                'catatan'    => $catatanReq !== '' ? $catatanReq : 'Meminta peresetan password/username & pembukaan blokir akun Admin.',
                'is_blocked' => !empty($lockData['is_blocked']),
                'gagal_ke'   => (int) ($lockData['failed_count'] ?? 0),
                'status'     => 'pending',
                'created_at' => now()->format('d M Y, H:i'),
                'timestamp'  => round(microtime(true) * 1000),
            ];

            array_unshift($daftarReq, $itemReqBaru);
            try {
                file_put_contents($resetReqFilePath, json_encode($daftarReq, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
            } catch (\Throwable $e) {
            }

            if (class_exists(\App\Models\RiwayatAktivitas::class)) {
                try {
                    $riwayat = new \App\Models\RiwayatAktivitas();
                    $tbl = $riwayat->getTable();
                    $dataLog = [];
                    if (\Illuminate\Support\Facades\Schema::hasColumn($tbl, 'user_id')) {
                        $dataLog['user_id'] = $idUserTerdaftar;
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn($tbl, 'aktivitas')) {
                        $dataLog['aktivitas'] = 'Mengajukan permintaan reset password Admin ke Master Admin (' . $emailReq . ').';
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn($tbl, 'modul')) {
                        $dataLog['modul'] = 'Autentikasi Sistem';
                    }
                    if (\Illuminate\Support\Facades\Schema::hasColumn($tbl, 'status')) {
                        $dataLog['status'] = 'Peringatan';
                    }
                    $riwayat->forceFill($dataLog)->save();
                } catch (\Throwable $e) {
                }
            }

            echo json_encode([
                'success' => true,
                'message' => 'Permintaan reset password berhasil dikirim ke Notifikasi Master Admin!',
                'request' => $itemReqBaru,
            ]);
            exit;
        }

        if ($act === 'reset_lock') {
            $isAuthMaster = \Illuminate\Support\Facades\Auth::check() && in_array(
                strtolower(str_replace([' ', '-'], '_', trim((string) (\Illuminate\Support\Facades\Auth::user()->role ?? '')))),
                ['master_admin', 'masteradmin'],
                true
            );
            if (!$isAuthMaster) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Hanya Master Admin yang berwenang membuka blokir.']);
                exit;
            }
            $lockData = $defaultClientLock;
            $lockData['updated_at'] = round(microtime(true) * 1000);
            unset($allLocks['clients'][$clientKey]);
            $sinkronkanGlobalLock($allLocks);
            try {
                file_put_contents($lockFilePath, json_encode($allLocks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
            } catch (\Throwable $e) {
            }
            echo json_encode(['success' => true, 'lock' => $lockData]);
            exit;
        }

        echo json_encode(['success' => false]);
        exit;
    }

    $adaErrorLoginServer = $errors->any();
    $oldRoleLogin = old('login_as', '');
    $sudahDicatatMiddleware = (bool) session('login_attempt_recorded', false);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Inventaris DMK</title>
    <link rel="icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" />
    <style>
        :root {
            --dmk-navy: #0f2942;
            --dmk-blue: #1b64b2;
            --dmk-blue-hover: #154e8e;
            --dmk-cyan: #38bdf8;
            --dmk-red: #d9232a;
            --dmk-red-hover: #b91c1c;
            --dmk-text: #1e293b;
            --dmk-muted: #64748b;
            --dmk-border: #d1d5db;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background-color: #ffffff;
            color: var(--dmk-text);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Layout Split 2 Kolom seperti Referensi */
        .split-layout {
            display: grid;
            grid-template-columns: 40% 60%;
            min-height: 100vh;
            width: 100%;
        }

        /* Kolom Kiri (Putih) */
        .left-panel {
            background-color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 48px 36px;
            position: relative;
            z-index: 2;
        }

        .left-content {
            width: 100%;
            max-width: 320px;
        }

        .brand-logo-wrap {
            margin-bottom: 42px;
        }

        .brand-logo {
            height: 40px;
            width: auto;
            object-fit: contain;
            display: block;
        }

        .login-heading-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .selamat-datang-kembali {
            font-size: 24px;
            font-weight: 800;
            color: #1e293b;
            letter-spacing: -0.4px;
        }

        .masuk-ke-akun-desc {
            font-size: 12.5px;
            color: #94a3b8;
            font-weight: 500;
        }

        /* Button Login Admin / Master Admin */
        .role-toggle {
            display: inline-flex;
            width: 100%;
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 3px;
            gap: 4px;
            margin-bottom: 18px;
        }

        .role-btn {
            flex: 1;
            padding: 8px 10px;
            border: none;
            border-radius: 4px;
            background-color: transparent;
            color: #64748b;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .role-btn:hover:not(.active) {
            color: #1e293b;
        }

        .role-btn.active {
            background-color: var(--dmk-navy);
            color: #ffffff;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .form-input {
            width: 100%;
            height: 44px;
            padding: 10px 14px;
            border: 1px solid var(--dmk-border);
            border-radius: 4px;
            background-color: #ffffff;
            color: var(--dmk-text);
            font-size: 13.5px;
            outline: none;
            transition: border-color 0.15s ease;
        }

        .form-input::placeholder {
            color: #9ca3af;
        }

        .form-input:focus {
            border-color: var(--dmk-blue);
        }

        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-wrapper .form-input {
            padding-right: 40px;
        }

        .toggle-password-btn {
            position: absolute;
            right: 10px;
            background: none;
            border: none;
            cursor: pointer;
            color: #9ca3af;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
        }

        .toggle-password-btn:hover {
            color: var(--dmk-navy);
        }

        .form-options {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
            margin-top: 4px;
            margin-bottom: 20px;
        }

        .lupa-password {
            color: #9ca3af;
            font-size: 12.5px;
            text-decoration: underline;
            text-underline-offset: 3px;
            transition: color 0.15s ease;
        }

        .lupa-password:hover {
            color: var(--dmk-navy);
        }

        .ingat-saya {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 12.5px;
            color: #64748b;
            cursor: pointer;
        }

        .ingat-saya input[type="checkbox"] {
            accent-color: var(--dmk-navy);
            width: 14px;
            height: 14px;
            cursor: pointer;
        }

        /* Tombol Login Compact Berwarna Biru */
        .submit-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 132px;
            padding: 11px 26px;
            background-color: var(--dmk-blue);
            color: #ffffff;
            border: none;
            border-radius: 5px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 28px;
            transition: background-color 0.15s ease;
        }

        .submit-btn:hover:not(:disabled) {
            background-color: var(--dmk-blue-hover);
        }

        .submit-btn:disabled {
            background-color: #94a3b8;
            cursor: not-allowed;
        }

        /* Tulisan Biasa Pengingat Username & Password */
        .password-hint-text {
            margin-top: 7px;
            font-size: 12px;
            color: #64748b;
            font-weight: 400;
            line-height: 1.4;
        }

        /* 3 Baris Fitur dengan Ikon di Bawah Tombol Login */
        .feature-checklist {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .feature-check-item {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: 12.5px;
            color: #6b7280;
            font-weight: 500;
        }

        .feature-check-item svg {
            width: 18px;
            height: 18px;
            color: #6b7280;
            flex-shrink: 0;
        }

        /* Tombol Call Center WhatsApp di Bagian Bawah */
        .call-center-wrap {
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid #e2e8f0;
        }

        .call-center-caption {
            font-size: 11.5px;
            color: #64748b;
            margin-bottom: 8px;
            display: block;
        }

        .btn-call-center-wa {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 10px 14px;
            background-color: #f8fafc;
            color: #0f2942;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            font-size: 12.5px;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .btn-call-center-wa:hover {
            background-color: #ecfdf5;
            border-color: #16a34a;
            color: #15803d;
        }

        .btn-call-center-wa svg {
            width: 16px;
            height: 16px;
            color: #16a34a;
            flex-shrink: 0;
        }

        /* Kolom Kanan (Solid Deep Navy + Ornamen Geometris Piksel) */
        .right-panel {
            background-color: var(--dmk-navy);
            color: #ffffff;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 64px;
            overflow: visible;
        }

        .hero-text-box {
            max-width: 440px;
            position: relative;
            z-index: 3;
        }

        .hero-headline {
            font-size: 44px;
            font-weight: 800;
            line-height: 1.18;
            letter-spacing: -0.8px;
            color: #ffffff;
            margin-bottom: 24px;
        }

        .hero-description {
            font-size: 15.5px;
            line-height: 1.65;
            color: #cbd5e1;
            font-weight: 400;
        }

        /* Ornamen Piksel & Geometris Solid (Persis Konsep Gambar) */
        .deco-seam-pixels {
            position: absolute;
            top: 18%;
            left: -36px;
            width: 72px;
            height: 90px;
            z-index: 4;
            pointer-events: none;
        }

        .deco-seam-dot {
            position: absolute;
            bottom: 10%;
            left: -44px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: var(--dmk-navy);
            z-index: 4;
            pointer-events: none;
        }

        .deco-left-bottom-block {
            position: absolute;
            bottom: 0;
            left: -145px;
            width: 90px;
            height: 75px;
            z-index: 1;
            pointer-events: none;
        }

        .deco-top-center {
            position: absolute;
            top: 0;
            left: 11%;
            width: 72px;
            height: 72px;
            z-index: 2;
            pointer-events: none;
        }

        .deco-top-right {
            position: absolute;
            top: 0;
            right: 0;
            width: 140px;
            height: 120px;
            z-index: 2;
            pointer-events: none;
        }

        .deco-bottom-right-plus {
            position: absolute;
            bottom: 13%;
            right: 9%;
            width: 36px;
            height: 36px;
            z-index: 2;
            pointer-events: none;
        }

        .deco-bottom-block {
            position: absolute;
            bottom: 0;
            right: 26%;
            width: 96px;
            height: 72px;
            z-index: 2;
            pointer-events: none;
        }

        .deco-float-top {
            position: absolute;
            top: -70px;
            left: -70px;
            width: 60px;
            height: 60px;
            pointer-events: none;
        }

        .deco-float-bottom {
            position: absolute;
            bottom: -95px;
            left: -80px;
            width: 80px;
            height: 80px;
            pointer-events: none;
        }

        .toast-notification {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            background-color: var(--dmk-red);
            border-bottom: 1px solid #991b1b;
            color: #ffffff;
            padding: 9px 18px;
            border-radius: 0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.12);
            font-size: 12.5px;
            font-weight: 600;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            transform: translateY(-100%);
            transition: transform 0.3s ease;
        }

        .toast-notification.show {
            transform: translateY(0);
        }

        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2.5px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 0.9s linear infinite;
            margin-right: 8px;
            vertical-align: middle;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @media screen and (max-width: 960px) {
            .split-layout {
                grid-template-columns: 1fr;
            }

            .right-panel {
                padding: 56px 28px;
                overflow: hidden;
            }

            .deco-seam-pixels,
            .deco-seam-dot,
            .deco-left-bottom-block {
                display: none;
            }

            .hero-headline {
                font-size: 32px;
            }
        }

        @media screen and (max-width: 640px) {
            .left-panel {
                padding: 36px 22px;
            }
        }

        .password-attempt-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: 8px;
            padding: 7px 11px;
            border-radius: 8px;
            font-size: 11.5px;
            font-weight: 700;
            transition: all 0.25s ease;
        }
        .attempt-safe {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            color: #0369a1;
        }
        .attempt-warn {
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            color: #b45309;
        }
        .attempt-danger {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }
        .attempt-badge-pill {
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 800;
            white-space: nowrap;
        }
        .attempt-safe .attempt-badge-pill { background: #e0f2fe; color: #0284c7; }
        .attempt-warn .attempt-badge-pill { background: #fef3c7; color: #d97706; }
        .attempt-danger .attempt-badge-pill { background: #fee2e2; color: #dc2626; }

        .admin-blocked-box {
            display: none;
            background-color: #fef2f2;
            border: 2px solid #ef4444;
            border-radius: 12px;
            padding: 13px 15px;
            margin-bottom: 1.1rem;
            color: #991b1b;
            animation: shake-lock 0.4s ease-in-out;
        }
        .admin-blocked-box.show {
            display: block;
        }
        .user-blocked-banner {
            margin-bottom: 14px;
            padding: 10px 12px;
            border-radius: 6px;
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #b91c1c;
            font-size: 12.5px;
            font-weight: 600;
            display: none;
            align-items: center;
            gap: 8px;
        }
        .user-blocked-banner.show {
            display: flex;
        }
        .admin-blocked-header {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 800;
            color: #dc2626;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .admin-blocked-desc {
            font-size: 11.5px;
            line-height: 1.45;
            color: #7f1d1d;
            font-weight: 500;
        }
        .admin-blocked-contact {
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed #fca5a5;
            font-size: 11.5px;
            font-weight: 700;
            color: #b91c1c;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 6px;
        }
        .form-input:disabled {
            background-color: #f1f5f9 !important;
            color: #94a3b8 !important;
            cursor: not-allowed !important;
            border-color: #cbd5e1 !important;
        }
        .submit-btn.blocked-btn {
            background-color: #dc2626 !important;
            color: #fff !important;
            cursor: not-allowed !important;
            opacity: 0.9 !important;
        }
        @keyframes shake-lock {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-5px); }
            40%, 80% { transform: translateX(5px); }
        }

        .reset-modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(13, 38, 66, 0.65);
            backdrop-filter: blur(3px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.25s ease;
            padding: 16px;
        }
        .reset-modal-backdrop.show {
            opacity: 1;
            visibility: visible;
        }
        .reset-modal-card {
            background: #ffffff;
            color: #0f172a;
            width: 100%;
            max-width: 420px;
            border-radius: 16px;
            padding: 24px 26px;
            box-shadow: 0 20px 45px rgba(9, 29, 58, 0.28);
            transform: translateY(15px) scale(0.97);
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            border-top: 5px solid var(--dmk-blue);
        }
        .reset-modal-backdrop.show .reset-modal-card {
            transform: translateY(0) scale(1);
        }
        .reset-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 12px;
        }
        .reset-modal-title {
            font-size: 17px;
            font-weight: 800;
            color: #0d2642;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .reset-modal-close {
            background: #f1f5f9;
            border: none;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            font-size: 18px;
            font-weight: 700;
            color: #64748b;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .reset-modal-close:hover {
            background: #fee2e2;
            color: #dc2626;
        }
        .reset-modal-desc {
            font-size: 12.5px;
            color: #475569;
            line-height: 1.5;
            margin-bottom: 16px;
        }
        .reset-modal-textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid rgba(0,0,0,0.2);
            border-radius: 10px;
            font-size: 13px;
            outline: none;
            resize: vertical;
            min-height: 75px;
            font-family: inherit;
        }
        .reset-modal-textarea:focus {
            border-color: #008ce2;
        }
        .reset-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 16px;
        }
        .btn-batal-reset {
            padding: 10px 16px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-kirim-reset {
            padding: 10px 18px;
            border-radius: 10px;
            border: none;
            background: var(--dmk-blue);
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-kirim-reset:hover {
            background: var(--dmk-blue-dark);
        }
        .reset-success-alert {
            display: none;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-left: 4px solid #10b981;
            color: #065f46;
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 600;
            line-height: 1.45;
            margin-bottom: 14px;
        }
        .reset-success-alert.show {
            display: block;
        }

        .login-auth-overlay {
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(13, 38, 66, 0.68);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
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

        .login-auth-overlay.active {
            opacity: 1;
            visibility: visible;
            pointer-events: all !important;
        }

        .login-top-progress-track {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: rgba(255, 255, 255, 0.16);
            overflow: hidden;
            z-index: 2147483647;
        }

        .login-top-progress-bar {
            height: 100%;
            width: 0%;
            background-color: var(--dmk-blue);
            box-shadow: 0 0 12px rgba(27, 100, 178, 0.85);
            transition: width 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .login-auth-card {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #e2e8f0;
            border-top: 4px solid var(--dmk-blue);
            border-radius: 18px;
            padding: 30px 34px;
            max-width: 395px;
            width: calc(100% - 32px);
            text-align: center;
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.35);
            transform: scale(0.94) translateY(8px);
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 14px;
            pointer-events: none;
        }

        .login-auth-overlay.active .login-auth-card {
            transform: scale(1) translateY(0);
        }

        .login-spinner-wrap {
            position: relative;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-spinner-ring {
            position: absolute;
            inset: 0;
            border-radius: 50%;
            border: 4px solid #e0f2fe;
            border-top-color: #008ce2;
            border-right-color: #38bdf8;
            animation: loginSpinRing 0.75s linear infinite;
        }

        .login-spinner-ring-inner {
            position: absolute;
            inset: 9px;
            border-radius: 50%;
            border: 3px solid transparent;
            border-bottom-color: #10b981;
            animation: loginSpinRingReverse 1.1s linear infinite;
        }

        .login-spinner-icon {
            color: #008ce2;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        @keyframes loginSpinRing {
            to { transform: rotate(360deg); }
        }

        @keyframes loginSpinRingReverse {
            to { transform: rotate(-360deg); }
        }

        .login-auth-title {
            font-size: 16px;
            font-weight: 800;
            color: #0d2642;
            letter-spacing: -0.2px;
        }

        .login-auth-subtitle {
            font-size: 12.5px;
            font-weight: 500;
            color: #64748b;
            line-height: 1.5;
        }

        .login-network-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 13px;
            border-radius: 999px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            margin-top: 2px;
        }

        .login-network-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            animation: loginPulseDot 1.2s ease-in-out infinite;
        }

        @keyframes loginPulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.8); }
        }

    </style>
</head>
<body>
    <div class="split-layout">
        <!-- Kolom Kiri (Form Login Putih) -->
        <section class="left-panel">
            <div class="left-content">
                <div class="brand-logo-wrap">
                    <img src="{{ asset('dmklogo.png') }}" alt="Logo DMK" class="brand-logo">
                </div>

                <div class="login-heading-row">
                    <h1 class="selamat-datang-kembali">Log in</h1>
                    <span class="masuk-ke-akun-desc">Sistem Inventaris</span>
                </div>

                <div class="role-toggle">
                    <button type="button" class="role-btn" id="btn-admin">Admin</button>
                    <button type="button" class="role-btn active" id="btn-master">Master Admin</button>
                </div>

                <form class="login-form" action="{{ route('login.proses') }}" method="POST" id="form-login" autocomplete="on">
                    @csrf
                    <input type="hidden" name="login_as" id="login_as" value="master_admin">
                    <input type="hidden" name="client_lock_id" id="client_lock_id" value="">
                    <div style="position:absolute; left:-9999px; top:-9999px; opacity:0; height:0; width:0; overflow:hidden;" aria-hidden="true">
                        <label for="website_trap">Security Verification</label>
                        <input type="text" name="website_trap" id="website_trap" value="" tabindex="-1" autocomplete="off">
                    </div>

                    @if ($errors->any())
                        <div id="error-toast" class="toast-notification">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    @php
                        $__userAksesAktif = true;
                        $__rolesFileLogin = storage_path('app/roles_permissions.json');
                        if (is_file($__rolesFileLogin)) {
                            $__decRolesLogin = json_decode((string) file_get_contents($__rolesFileLogin), true);
                            if (is_array($__decRolesLogin) && isset($__decRolesLogin['roles']['user']['permissions']['dashboard']['view'])) {
                                $__userAksesAktif = !empty($__decRolesLogin['roles']['user']['permissions']['dashboard']['view']);
                            }
                        }
                    @endphp
                    <div id="box-user-diblokir-master" class="user-blocked-banner {{ !$__userAksesAktif ? 'show' : '' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>
                        <span>Akses user diblokir oleh master admin</span>
                    </div>

                    <div id="admin-blocked-box" class="admin-blocked-box">
                        <div class="admin-blocked-header">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <span>Akses Login Admin Terblokir (3/3 Gagal)</span>
                        </div>
                        <div class="admin-blocked-desc">
                            Anda telah salah memasukkan username/email atau kata sandi sebanyak <strong>3 kali berturut-turut</strong>. Akses login Admin dikunci sementara demi keamanan.
                        </div>
                        <div class="admin-blocked-contact">
                            <span style="display:inline-flex; align-items:center; gap:5px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg><span>Hubungi <strong>Master Admin</strong> untuk reset password/username</span></span>
                            <button type="button" onclick="bukaModalLupaPassword()" style="background:#dc2626; color:#fff; border:none; padding:4px 10px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer;">
                                Ajukan Reset ke Master Admin
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <input type="text" name="email" id="email-input" class="form-input" placeholder="Email atau username" value="{{ old('email') }}" maxlength="150" autocomplete="username" required>
                    </div>

                    <div class="form-group">
                        <div class="password-wrapper">
                            <input type="password" name="password" id="password-input" class="form-input" placeholder="Password" maxlength="100" autocomplete="current-password" required>
                            <button type="button" class="toggle-password-btn" id="toggle-password" tabindex="-1">
                                <svg id="eye-icon" viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg id="eye-off-icon" viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                            </button>
                        </div>

                        <p id="label-sisa-password-admin" class="password-hint-text">
                            Pastikan ingat username dan password Anda
                        </p>
                    </div>

                    <div class="form-options">
                        <a href="javascript:void(0)" onclick="bukaModalLupaPassword()" class="lupa-password" id="btn-lupa-password">Lupa password akun Anda?</a>
                        <label class="ingat-saya">
                            <input type="checkbox" name="remember" id="remember-checkbox" value="1" {{ old('remember') ? 'checked' : '' }}> Ingat saya
                        </label>
                    </div>

                    @if (config('services.turnstile.site_key'))
                        <div id="turnstile-guard-box" style="margin-bottom: 16px;">
                            <div class="cf-turnstile"
                                 data-sitekey="{{ config('services.turnstile.site_key') }}"
                                 data-theme="light"
                                 data-size="flexible"
                                 data-callback="onTurnstileSuccess"
                                 data-expired-callback="onTurnstileExpired"
                                 data-error-callback="onTurnstileError"></div>
                            <div id="turnstile-error-hint" style="display:none; margin-top: 6px; font-size: 11.5px; font-weight: 600; color: #dc2626;">
                                Selesaikan verifikasi Cloudflare di atas terlebih dahulu sebelum masuk.
                            </div>
                        </div>
                    @endif

                    <button type="submit" class="submit-btn" id="btn-submit">
                        <span id="btn-text">Log in</span>
                    </button>
                </form>

                <!-- 3 Poin Fitur di Bawah Tombol seperti Konsep Gambar -->
                <div class="feature-checklist">
                    <div class="feature-check-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"></circle>
                            <polyline points="12 7 12 12 15 15"></polyline>
                        </svg>
                        <span>Pantau jadwal pajak &amp; KIR kendaraan</span>
                    </div>
                    <div class="feature-check-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                        </svg>
                        <span>Kelola inventaris aset &amp; stok multi-cabang</span>
                    </div>
                    <div class="feature-check-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <path d="M9 12l2 2 4-4"></path>
                        </svg>
                        <span>Persetujuan pengajuan &amp; laporan terpusat</span>
                    </div>
                </div>

                @php
                    $__noWaCallCenter = preg_replace('/[^0-9]/', '', (string) env('CALL_CENTER_WA', '6281234567890'));
                    if (str_starts_with($__noWaCallCenter, '0')) {
                        $__noWaCallCenter = '62' . substr($__noWaCallCenter, 1);
                    }
                    $__pesanWaLaporan = rawurlencode('Halo Call Center Sistem Inventaris DMK, saya ingin melaporkan kendala/masalah pada web:');
                    $__urlWaCallCenter = 'https://wa.me/' . ($__noWaCallCenter ?: '6281234567890') . '?text=' . $__pesanWaLaporan;
                @endphp
                <div class="call-center-wrap">
                    <span class="call-center-caption">Mengalami kendala pada website?</span>
                    <a href="{{ $__urlWaCallCenter }}" target="_blank" rel="noopener noreferrer" class="btn-call-center-wa" id="btn-call-center-wa">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                        </svg>
                        <span>Hubungi Call Center (WhatsApp)</span>
                    </a>
                </div>
            </div>
        </section>

        <!-- Kolom Kanan (Solid Deep Navy + Ornamen Piksel Geometris) -->
        <section class="right-panel">
            <!-- Piksel di Batas Tengah Kiri -->
            <svg class="deco-seam-pixels" viewBox="0 0 72 90" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="0" y="0" width="18" height="18" fill="#0f2942"/>
                <rect x="18" y="18" width="18" height="18" fill="#0f2942"/>
                <rect x="0" y="36" width="36" height="18" fill="#0f2942"/>
                <rect x="18" y="54" width="18" height="18" fill="#0f2942"/>
            </svg>

            <!-- Titik Bulat di Kiri Bawah Batas -->
            <div class="deco-seam-dot"></div>

            <!-- Blok Piksel Halus di Sudut Kiri Bawah Area Putih -->
            <svg class="deco-left-bottom-block" viewBox="0 0 90 75" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="0" y="0" width="54" height="54" fill="#f1f5f9"/>
                <rect x="54" y="54" width="36" height="21" fill="#0f2942"/>
                <rect x="0" y="54" width="18" height="21" fill="#0f2942"/>
            </svg>

            <!-- Piksel Atas Tengah -->
            <svg class="deco-top-center" viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="18" y="0" width="18" height="36" fill="#1b64b2"/>
                <rect x="36" y="18" width="36" height="18" fill="#1b64b2"/>
                <rect x="0" y="36" width="36" height="18" fill="#1b64b2"/>
            </svg>

            <!-- Piksel Sudut Kanan Atas -->
            <svg class="deco-top-right" viewBox="0 0 140 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="0" y="32" width="28" height="28" fill="#38bdf8"/>
                <rect x="84" y="0" width="28" height="84" fill="#38bdf8"/>
                <rect x="56" y="28" width="84" height="28" fill="#38bdf8"/>
                <rect x="24" y="92" width="8" height="18" fill="#ffffff"/>
                <rect x="24" y="102" width="18" height="8" fill="#ffffff"/>
            </svg>

            <!-- Teks Utama di Tengah Kolom Kanan -->
            <div class="hero-text-box">
                <!-- Aksen Garis Diagonal & Diamond di Kiri Atas Judul -->
                <svg class="deco-float-top" viewBox="0 0 60 60" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="38" y="2" width="11" height="11" transform="rotate(45 38 2)" fill="#38bdf8"/>
                    <rect x="36" y="24" width="34" height="8" transform="rotate(-45 12 48)" fill="#ffffff"/>
                </svg>

                <h2 class="hero-headline">
                    Manajemen Aset<br>
                    &amp; Inventaris<br>
                    Operasional<br>
                    Secara Terpadu
                </h2>

                <p class="hero-description">
                    Sistem Inventaris PT. Dian Mega Kurnia membantu tim mendata, memantau, dan melacak aset cabang, stok barang, serta jadwal kendaraan agar tidak ada yang terlewat.
                </p>

                <!-- Aksen Bintang & Garis Diagonal di Kiri Bawah Deskripsi -->
                <svg class="deco-float-bottom" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M46 6 L50 18 L62 22 L50 26 L46 38 L42 26 L30 22 L42 18 Z" fill="#ffffff"/>
                    <rect x="8" y="42" width="52" height="9" transform="rotate(32 8 42)" fill="#38bdf8"/>
                </svg>
            </div>

            <!-- Piksel Plus Putih di Kanan Bawah -->
            <svg class="deco-bottom-right-plus" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="12" y="0" width="12" height="36" fill="#ffffff"/>
                <rect x="0" y="12" width="36" height="12" fill="#ffffff"/>
                <rect x="24" y="0" width="6" height="6" fill="#ffffff"/>
            </svg>

            <!-- Blok Piksel di Tepi Bawah -->
            <svg class="deco-bottom-block" viewBox="0 0 96 72" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="16" y="0" width="64" height="56" fill="#1b64b2"/>
                <rect x="0" y="56" width="96" height="16" fill="#1b64b2"/>
            </svg>
        </section>
    </div>

    <div id="login-auth-loader" class="login-auth-overlay" aria-live="polite" aria-busy="true">
        <div class="login-top-progress-track">
            <div id="login-top-progress-bar" class="login-top-progress-bar"></div>
        </div>
        <div class="login-auth-card">
            <div class="login-spinner-wrap">
                <div class="login-spinner-ring"></div>
                <div class="login-spinner-ring-inner"></div>
                <div class="login-spinner-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        <path d="M9 12l2 2 4-4"></path>
                    </svg>
                </div>
            </div>
            <div>
                <div id="login-auth-title" class="login-auth-title">Memverifikasi Data Login...</div>
                <div id="login-auth-subtitle" class="login-auth-subtitle" style="margin-top: 4px;">
                    Sedang mengecek email dan kata sandi ke server, mohon tunggu dan jangan klik berulang.
                </div>
            </div>
            <div class="login-network-pill">
                <span id="login-network-dot" class="login-network-dot"></span>
                <span id="login-network-status">Menyesuaikan kecepatan jaringan...</span>
            </div>
        </div>
    </div>

    <div class="reset-modal-backdrop" id="modalLupaPassword">
        <div class="reset-modal-card">
            <div class="reset-modal-header">
                <div class="reset-modal-title">
                    <span style="display:inline-flex; align-items:center; gap:7px;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#008ce2" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"></path></svg><span id="judul-modal-reset">Permintaan Reset Password / Username</span></span>
                </div>
                <button type="button" class="reset-modal-close" onclick="tutupModalLupaPassword()" title="Tutup">&times;</button>
            </div>
            <p class="reset-modal-desc" id="desc-modal-reset">
                Permintaan peresetan password/username dan pembukaan blokir akun Admin akan dikirimkan langsung ke menu <strong>Notifikasi Master Admin</strong>.
            </p>

            <div id="reset-success-alert" class="reset-success-alert"></div>

            <div id="info-reset-developer-master" style="display: none; background: #fffbeb; border: 1px solid #fde68a; border-left: 4px solid #f59e0b; color: #92400e; padding: 12px 14px; border-radius: 10px; font-size: 12.5px; line-height: 1.5; margin-bottom: 14px;">
                Untuk akun <strong>Master Admin</strong>, peresetan password dilakukan dengan menghubungi pihak <strong>Developer</strong>. <em>(Fitur integrasi sisi Developer saat ini sedang dalam tahap perancangan)</em>.
                <div class="reset-modal-actions" style="margin-top: 12px;">
                    <button type="button" class="btn-batal-reset" onclick="tutupModalLupaPassword()">Tutup</button>
                </div>
            </div>

            <form id="form-request-reset" onsubmit="kirimPermintaanResetKeMasterAdmin(event)">
                <div class="form-group" style="margin-bottom: 12px;">
                    <label class="form-label">Email / Username Akun Admin <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="reset_email_input" class="form-input" placeholder="Masukkan email atau username akun Admin Anda..." required>
                </div>
                <div class="form-group" style="margin-bottom: 6px;">
                    <label class="form-label">Pesan / Keterangan untuk Master Admin <span style="font-weight: 400; color: #64748b; font-size: 11px;">(Opsional)</span></label>
                    <textarea id="reset_catatan_input" class="reset-modal-textarea" placeholder="Contoh: Mohon bantuannya untuk mereset password/username akun Admin saya karena lupa sandi / terblokir 3 kali."></textarea>
                </div>
                <div class="reset-modal-actions">
                    <button type="button" class="btn-batal-reset" onclick="tutupModalLupaPassword()">Tutup</button>
                    <button type="submit" class="btn-kirim-reset" id="btn-submit-reset-req">
                        <span style="display:inline-flex; align-items:center; gap:6px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg><span>Minta Reset ke Master Admin</span></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <input type="hidden" id="json-server-lock-init" value="{{ json_encode($lockData) }}">
    <input type="hidden" id="json-ada-error-login-server" value="{{ json_encode($adaErrorLoginServer) }}">
    <input type="hidden" id="json-old-role-server" value="{{ json_encode($oldRoleLogin) }}">
    <input type="hidden" id="json-attempt-recorded-middleware" value="{{ json_encode($sudahDicatatMiddleware) }}">

    <script>
        const MAX_ADMIN_ATTEMPTS = 3;
        const STORAGE_KEY_CLIENT_ID = 'admin_login_client_id';
        const STORAGE_KEY_COUNT = 'admin_login_failed_count';
        const STORAGE_KEY_BLOCKED = 'admin_login_is_blocked';
        const STORAGE_KEY_REMEMBER = 'login_remember_checked';
        const STORAGE_KEY_REMEMBER_EMAIL = 'login_remembered_email';
        const STORAGE_KEY_REMEMBER_ROLE = 'login_remembered_role';
        const SESSION_KEY_LAST_ROLE = 'login_last_selected_role';
        const SESSION_KEY_PENDING_ADMIN = 'login_pending_admin_attempt';

        function ensureClientLockId() {
            let cid = '';
            try {
                cid = localStorage.getItem(STORAGE_KEY_CLIENT_ID) || '';
                if (!cid) {
                    cid = 'cid_' + Math.random().toString(36).slice(2, 12) + '_' + Date.now();
                    localStorage.setItem(STORAGE_KEY_CLIENT_ID, cid);
                }
                document.cookie = 'admin_login_client_id=' + encodeURIComponent(cid) + '; path=/; max-age=31536000; SameSite=Lax';
            } catch (e) {
                cid = 'cid_fallback';
            }
            const hiddenCid = document.getElementById('client_lock_id');
            if (hiddenCid) hiddenCid.value = cid;
            return cid;
        }

        const CURRENT_CLIENT_LOCK_ID = ensureClientLockId();

        const SERVER_LOCK_INIT = JSON.parse(document.getElementById('json-server-lock-init').value || 'null');
        const ADA_ERROR_LOGIN_SERVER = JSON.parse(document.getElementById('json-ada-error-login-server').value || 'false');
        const OLD_ROLE_SERVER = JSON.parse(document.getElementById('json-old-role-server').value || '"admin"');
        const SUDAH_DICATAT_MIDDLEWARE = JSON.parse(document.getElementById('json-attempt-recorded-middleware').value || 'false');

        const btnAdmin = document.getElementById('btn-admin');
        const btnMaster = document.getElementById('btn-master');
        const hiddenRole = document.getElementById('login_as');
        const emailInput = document.getElementById('email-input');
        const passwordInput = document.getElementById('password-input');
        const rememberCheckbox = document.getElementById('remember-checkbox');
        const formLogin = document.getElementById('form-login');
        const btnSubmit = document.getElementById('btn-submit');
        const btnText = document.getElementById('btn-text');
        const blockedBox = document.getElementById('admin-blocked-box');
        const labelSisaWrap = document.getElementById('label-sisa-password-admin');
        const teksSisaEl = document.getElementById('teks-sisa-password');
        const badgeSisaEl = document.getElementById('badge-sisa-password');
        const footerNote = document.querySelector('.halaman-ini-diperuntukkan');

        let serverLockState = SERVER_LOCK_INIT || { failed_count: 0, is_blocked: false };

        function getFailedCount() {
            const localCount = parseInt(localStorage.getItem(STORAGE_KEY_COUNT) || '0', 10) || 0;
            const srvCount = parseInt(serverLockState.failed_count || 0, 10) || 0;
            return Math.max(localCount, srvCount);
        }

        function isBlockedAdmin() {
            return localStorage.getItem(STORAGE_KEY_BLOCKED) === '1'
                || !!serverLockState.is_blocked
                || getFailedCount() >= MAX_ADMIN_ATTEMPTS;
        }

        function syncLockStateFromServerObj(lockObj) {
            if (!lockObj) return;
            serverLockState = lockObj;
            const srvCount = parseInt(lockObj.failed_count || 0, 10) || 0;
            localStorage.setItem(STORAGE_KEY_COUNT, String(srvCount));
            if (lockObj.is_blocked || srvCount >= MAX_ADMIN_ATTEMPTS) {
                localStorage.setItem(STORAGE_KEY_BLOCKED, '1');
            } else {
                localStorage.removeItem(STORAGE_KEY_BLOCKED);
            }
        }

        function perbaruiLabelSisaKesempatan() {
            if (!labelSisaWrap) return;
            labelSisaWrap.style.display = 'block';
            labelSisaWrap.className = 'password-hint-text';
            labelSisaWrap.textContent = 'Pastikan ingat username dan password Anda';
        }

        function perbaruiTampilanFormBerdasarkanRole() {
            const isRoleAdmin = (hiddenRole.value === 'admin');
            const count = getFailedCount();
            const terblokir = isBlockedAdmin();

            perbaruiLabelSisaKesempatan(isRoleAdmin, count, terblokir);

            if (footerNote) {
                footerNote.textContent = isRoleAdmin
                    ? 'Halaman login khusus Admin. Maksimal 3 kali percobaan gagal sebelum akses dikunci otomatis.'
                    : 'Halaman ini diperuntukkan bagi Master Admin dengan hak akses penuh terhadap pengelolaan sistem inventaris.';
            }

            if (isRoleAdmin) {
                if (terblokir) {
                    blockedBox.classList.add('show');
                    emailInput.disabled = true;
                    passwordInput.disabled = true;
                    btnSubmit.disabled = true;
                    btnSubmit.classList.add('blocked-btn');
                    btnText.textContent = 'Terblokir — Hubungi Master Admin';
                } else {
                    blockedBox.classList.remove('show');
                    emailInput.disabled = false;
                    passwordInput.disabled = false;
                    btnSubmit.disabled = false;
                    btnSubmit.classList.remove('blocked-btn');
                    btnText.textContent = 'Log in';
                }
            } else {
                blockedBox.classList.remove('show');
                emailInput.disabled = false;
                passwordInput.disabled = false;
                btnSubmit.disabled = false;
                btnSubmit.classList.remove('blocked-btn');
                btnText.textContent = 'Log in';
            }
        }

        function pilihTabRole(roleValue) {
            if (roleValue === 'admin') {
                btnAdmin.classList.add('active');
                btnMaster.classList.remove('active');
                hiddenRole.value = 'admin';
            } else {
                btnMaster.classList.add('active');
                btnAdmin.classList.remove('active');
                hiddenRole.value = 'master_admin';
            }
            sessionStorage.setItem(SESSION_KEY_LAST_ROLE, hiddenRole.value);
            perbaruiTampilanFormBerdasarkanRole();
        }

        btnAdmin.addEventListener('click', function() {
            pilihTabRole('admin');
        });

        btnMaster.addEventListener('click', function() {
            pilihTabRole('master_admin');
        });

        function bukaModalLupaPassword() {
            const modal = document.getElementById('modalLupaPassword');
            const resetEmail = document.getElementById('reset_email_input');
            const resetCatatan = document.getElementById('reset_catatan_input');
            const alertBox = document.getElementById('reset-success-alert');
            const formReqReset = document.getElementById('form-request-reset');
            const infoDevMaster = document.getElementById('info-reset-developer-master');
            const descModalReset = document.getElementById('desc-modal-reset');
            const isRoleAdmin = (hiddenRole.value === 'admin');

            if (alertBox) {
                alertBox.classList.remove('show');
                alertBox.innerHTML = '';
            }

            if (!isRoleAdmin) {
                if (formReqReset) formReqReset.style.display = 'block';
                if (infoDevMaster) infoDevMaster.style.display = 'none';
                if (descModalReset) {
                    descModalReset.innerHTML = 'Permintaan peresetan password dan pembukaan blokir akun <strong>Master Admin</strong> akan dikirimkan langsung ke <strong>Developer Console</strong>.';
                }
                if (resetEmail && emailInput && emailInput.value.trim() !== '') {
                    resetEmail.value = emailInput.value.trim();
                }
                if (resetCatatan && !resetCatatan.value.trim()) {
                    resetCatatan.value = 'Saya salah memasukkan kata sandi / lupa password Master Admin. Mohon bantuan Developer untuk reset password.';
                }
                modal.classList.add('show');
                return;
            }

            if (formReqReset) formReqReset.style.display = 'block';
            if (infoDevMaster) infoDevMaster.style.display = 'none';
            if (descModalReset) {
                descModalReset.innerHTML = 'Permintaan peresetan password/username dan pembukaan blokir akun Admin akan dikirimkan langsung ke menu <strong>Notifikasi Master Admin</strong>.';
            }

            if (resetEmail && emailInput && emailInput.value.trim() !== '') {
                resetEmail.value = emailInput.value.trim();
            } else if (resetEmail && !resetEmail.value && serverLockState.last_email) {
                resetEmail.value = serverLockState.last_email;
            }
            if (resetCatatan && isBlockedAdmin() && !resetCatatan.value.trim()) {
                resetCatatan.value = 'Akun Admin saya terblokir karena salah memasukkan username/password 3 kali berturut-turut. Mohon bantuan Master Admin untuk mereset password/username dan membuka blokir.';
            }

            modal.classList.add('show');
        }

        function tutupModalLupaPassword() {
            document.getElementById('modalLupaPassword').classList.remove('show');
        }

        window.addEventListener('click', function(e) {
            const modal = document.getElementById('modalLupaPassword');
            if (e.target === modal) {
                tutupModalLupaPassword();
            }
        });

        async function kirimPermintaanResetKeMasterAdmin(e) {
            e.preventDefault();
            const resetEmail = document.getElementById('reset_email_input');
            const resetCatatan = document.getElementById('reset_catatan_input');
            const btnKirim = document.getElementById('btn-submit-reset-req');
            const alertBox = document.getElementById('reset-success-alert');

            const emailVal = (resetEmail.value || '').trim();
            if (!emailVal) return;

            btnKirim.disabled = true;
            btnKirim.innerHTML = '<span class="spinner" style="width:14px;height:14px;border-width:2px;"></span> Mengirim...';

            try {
                const params = new URLSearchParams({
                    _login_lock_action: 'request_password_reset',
                    _token: '{{ csrf_token() }}',
                    role_target: hiddenRole ? hiddenRole.value : 'admin',
                    client_lock_id: CURRENT_CLIENT_LOCK_ID,
                    email: emailVal,
                    catatan: (resetCatatan.value || '').trim()
                });

                const res = await fetch(`${window.location.pathname}?${params.toString()}`, {
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Cache-Control': 'no-cache' }
                });

                const data = await res.json();
                if (data && data.success) {
                    const targetText = data.role_target === 'master_admin'
                        ? 'Developer akan melihat permintaan ini di <strong>Developer Console</strong>.'
                        : 'Master Admin akan melihat permintaan ini di menu <strong>Notifikasi</strong>.';
                    alertBox.innerHTML = `<strong>Terkirim!</strong> ${data.message} ${targetText}`;
                    alertBox.classList.add('show');
                    resetCatatan.value = '';
                } else {
                    alertBox.innerHTML = `${data.message || 'Gagal mengirim permintaan.'}`;
                    alertBox.classList.add('show');
                }
            } catch (err) {
                alertBox.innerHTML = 'Terjadi kesalahan koneksi saat menghubungi server.';
                alertBox.classList.add('show');
            } finally {
                btnKirim.disabled = false;
                btnKirim.innerHTML = '<span style="display:inline-flex; align-items:center; gap:6px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg><span>Minta Reset ke Master Admin</span></span>';
            }
        }

        document.addEventListener('DOMContentLoaded', async function() {
            ensureClientLockId();

            const savedRemember = localStorage.getItem(STORAGE_KEY_REMEMBER) === '1';
            const savedEmail = localStorage.getItem(STORAGE_KEY_REMEMBER_EMAIL) || '';
            const savedRememberRole = localStorage.getItem(STORAGE_KEY_REMEMBER_ROLE) || '';

            if (savedRemember) {
                if (rememberCheckbox && !ADA_ERROR_LOGIN_SERVER) {
                    rememberCheckbox.checked = true;
                }
                if (emailInput && !emailInput.value.trim() && savedEmail) {
                    emailInput.value = savedEmail;
                }
            }

            if (rememberCheckbox) {
                rememberCheckbox.addEventListener('change', function() {
                    if (!rememberCheckbox.checked) {
                        localStorage.removeItem(STORAGE_KEY_REMEMBER);
                        localStorage.removeItem(STORAGE_KEY_REMEMBER_EMAIL);
                        localStorage.removeItem(STORAGE_KEY_REMEMBER_ROLE);
                    }
                });
            }

            if (!SERVER_LOCK_INIT.is_blocked && (SERVER_LOCK_INIT.failed_count || 0) === 0) {
                localStorage.removeItem(STORAGE_KEY_COUNT);
                localStorage.removeItem(STORAGE_KEY_BLOCKED);
            } else {
                syncLockStateFromServerObj(SERVER_LOCK_INIT);
            }

            const pendingAdminAttempt = sessionStorage.getItem(SESSION_KEY_PENDING_ADMIN) === '1';
            const savedRole = OLD_ROLE_SERVER || sessionStorage.getItem(SESSION_KEY_LAST_ROLE) || savedRememberRole || 'admin';

            if (ADA_ERROR_LOGIN_SERVER && (pendingAdminAttempt || savedRole === 'admin')) {
                sessionStorage.removeItem(SESSION_KEY_PENDING_ADMIN);

                if (SUDAH_DICATAT_MIDDLEWARE) {
                    syncLockStateFromServerObj(SERVER_LOCK_INIT);
                } else {
                    const nextCount = getFailedCount() + 1;
                    localStorage.setItem(STORAGE_KEY_COUNT, String(nextCount));
                    if (nextCount >= MAX_ADMIN_ATTEMPTS) {
                        localStorage.setItem(STORAGE_KEY_BLOCKED, '1');
                    }
                }

                pilihTabRole('admin');
            } else {
                sessionStorage.removeItem(SESSION_KEY_PENDING_ADMIN);
                pilihTabRole(savedRole);
            }

            try {
                const initRes = await fetch(`{{ url()->current() }}?_login_lock_action=status&client_lock_id=${encodeURIComponent(CURRENT_CLIENT_LOCK_ID)}&_t=${Date.now()}`, {
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Cache-Control': 'no-cache' }
                });
                if (initRes.ok) {
                    const initData = await initRes.json();
                    if (initData && typeof initData.user_akses_aktif === 'boolean') {
                        const boxUser = document.getElementById('box-user-diblokir-master');
                        if (boxUser) boxUser.classList.toggle('show', !initData.user_akses_aktif);
                    }
                    if (initData && initData.lock) {
                        syncLockStateFromServerObj(initData.lock);
                        perbaruiTampilanFormBerdasarkanRole();
                    }
                }
            } catch (e) {}

            setInterval(async () => {
                if (document.hidden) return;
                try {
                    const res = await fetch(`{{ url()->current() }}?_login_lock_action=status&client_lock_id=${encodeURIComponent(CURRENT_CLIENT_LOCK_ID)}&_t=${Date.now()}`, {
                        method: 'GET',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Cache-Control': 'no-cache' }
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (data && typeof data.user_akses_aktif === 'boolean') {
                            const boxUser = document.getElementById('box-user-diblokir-master');
                            if (boxUser) boxUser.classList.toggle('show', !data.user_akses_aktif);
                        }
                        if (data && data.lock) {
                            const prevCount = getFailedCount();
                            const wasBlocked = isBlockedAdmin();
                            syncLockStateFromServerObj(data.lock);
                            if (wasBlocked !== isBlockedAdmin() || prevCount !== getFailedCount()) {
                                perbaruiTampilanFormBerdasarkanRole();
                            }
                        }
                    }
                } catch (e) {}
            }, 3000);
        });

        const errorToast = document.getElementById('error-toast');
        if (errorToast) {
            setTimeout(() => {
                errorToast.classList.add('show');
            }, 100);

            setTimeout(() => {
                errorToast.classList.remove('show');
            }, 3500);
        }

        let sedangProsesLogin = false;
        let timerProgresLogin = null;
        let waktuMulaiLogin = 0;

        function deteksiInfoJaringanLogin() {
            const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
            if (conn) {
                const tipe = (conn.effectiveType || '').toUpperCase();
                const rtt = typeof conn.rtt === 'number' && conn.rtt > 0 ? `${conn.rtt} ms` : '';
                if (tipe || rtt) {
                    return `Jaringan ${tipe || 'Aktif'}${rtt ? ' • Ping ' + rtt : ''}`;
                }
            }
            return 'Menghubungkan ke server autentikasi...';
        }

        function tampilkanLoadingProsesLogin(roleTarget) {
            const overlay = document.getElementById('login-auth-loader');
            if (!overlay) return;

            sedangProsesLogin = true;
            waktuMulaiLogin = Date.now();

            const labelRole = roleTarget === 'admin' ? 'Admin' : 'Master Admin';
            const titleEl = document.getElementById('login-auth-title');
            const subEl = document.getElementById('login-auth-subtitle');
            const netStatusEl = document.getElementById('login-network-status');
            const netDotEl = document.getElementById('login-network-dot');
            const barEl = document.getElementById('login-top-progress-bar');

            if (titleEl) titleEl.textContent = `Memverifikasi Akun ${labelRole}...`;
            if (subEl) subEl.textContent = 'Sedang mengecek email dan kata sandi ke server, mohon tunggu dan jangan klik berulang.';
            if (netStatusEl) netStatusEl.textContent = deteksiInfoJaringanLogin();
            if (netDotEl) netDotEl.style.background = '#10b981';

            overlay.classList.add('active');
            document.body.style.cursor = 'wait';

            let progres = 14;
            if (barEl) barEl.style.width = progres + '%';

            if (timerProgresLogin) clearInterval(timerProgresLogin);
            timerProgresLogin = setInterval(function () {
                const durasiMs = Date.now() - waktuMulaiLogin;
                const sisa = 92 - progres;
                if (sisa > 0.5) {
                    progres += Math.max(0.4, sisa * 0.09);
                    if (barEl) barEl.style.width = progres.toFixed(1) + '%';
                }

                if (durasiMs > 4200) {
                    if (titleEl) titleEl.textContent = 'Koneksi Jaringan Sedang Lambat...';
                    if (subEl) subEl.textContent = 'Server masih memverifikasi data login Anda. Halaman akan otomatis berpindah setelah pengecekan selesai.';
                    if (netStatusEl) netStatusEl.textContent = `Waktu tunggu: ${(durasiMs / 1000).toFixed(1)} dtk • Mohon tetap tunggu`;
                    if (netDotEl) netDotEl.style.background = '#f59e0b';
                } else if (durasiMs > 1500) {
                    if (subEl) subEl.textContent = 'Mengecek kecocokan kredensial dan menyiapkan sesi halaman sesuai kecepatan jaringan...';
                    if (netStatusEl) netStatusEl.textContent = `Memverifikasi (${(durasiMs / 1000).toFixed(1)} dtk)...`;
                }
            }, 140);
        }

        function sembunyikanLoadingProsesLogin() {
            sedangProsesLogin = false;
            if (timerProgresLogin) {
                clearInterval(timerProgresLogin);
                timerProgresLogin = null;
            }
            const barEl = document.getElementById('login-top-progress-bar');
            if (barEl) barEl.style.width = '100%';
            const overlay = document.getElementById('login-auth-loader');
            if (overlay) overlay.classList.remove('active');
            document.body.style.cursor = '';
        }

        ['click', 'dblclick', 'submit'].forEach(function (evtName) {
            window.addEventListener(evtName, function (e) {
                if (sedangProsesLogin) {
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
            if (sedangProsesLogin && (e.key === 'Enter' || e.key === ' ')) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }, true);

        window.addEventListener('pageshow', function () {
            sembunyikanLoadingProsesLogin();
        });

        formLogin.addEventListener('submit', function(e) {
            if (sedangProsesLogin) {
                e.preventDefault();
                return false;
            }

            if (hiddenRole.value === 'admin' && isBlockedAdmin()) {
                e.preventDefault();
                perbaruiTampilanFormBerdasarkanRole();
                return false;
            }

            const turnstileBox = document.getElementById('turnstile-guard-box');
            if (turnstileBox) {
                const tokenField = formLogin.querySelector('input[name="cf-turnstile-response"]');
                const tokenVal = tokenField ? (tokenField.value || '').trim() : '';
                if (!tokenVal) {
                    e.preventDefault();
                    const hint = document.getElementById('turnstile-error-hint');
                    if (hint) hint.style.display = 'block';
                    return false;
                }
            }

            ensureClientLockId();

            if (rememberCheckbox && rememberCheckbox.checked) {
                localStorage.setItem(STORAGE_KEY_REMEMBER, '1');
                if (emailInput && emailInput.value.trim() !== '') {
                    localStorage.setItem(STORAGE_KEY_REMEMBER_EMAIL, emailInput.value.trim());
                }
                localStorage.setItem(STORAGE_KEY_REMEMBER_ROLE, hiddenRole.value);
            } else {
                localStorage.removeItem(STORAGE_KEY_REMEMBER);
                localStorage.removeItem(STORAGE_KEY_REMEMBER_EMAIL);
                localStorage.removeItem(STORAGE_KEY_REMEMBER_ROLE);
            }

            if (hiddenRole.value === 'admin') {
                sessionStorage.setItem(SESSION_KEY_PENDING_ADMIN, '1');
                sessionStorage.setItem(SESSION_KEY_LAST_ROLE, 'admin');
            } else {
                sessionStorage.removeItem(SESSION_KEY_PENDING_ADMIN);
                sessionStorage.setItem(SESSION_KEY_LAST_ROLE, 'master_admin');
            }

            btnSubmit.disabled = true;
            btnText.innerHTML = '<span class="spinner"></span> Memproses...';

            tampilkanLoadingProsesLogin(hiddenRole.value);
        });

        const togglePasswordBtn = document.getElementById('toggle-password');
        const eyeIcon = document.getElementById('eye-icon');
        const eyeOffIcon = document.getElementById('eye-off-icon');

        togglePasswordBtn.addEventListener('click', function () {
            const currentType = passwordInput.getAttribute('type');
            const newType = currentType === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', newType);

            if (newType === 'text') {
                eyeIcon.style.display = 'none';
                eyeOffIcon.style.display = 'block';
            } else {
                eyeIcon.style.display = 'block';
                eyeOffIcon.style.display = 'none';
            }
        });

        function onTurnstileSuccess() {
            const hint = document.getElementById('turnstile-error-hint');
            if (hint) hint.style.display = 'none';
        }

        function onTurnstileExpired() {}

        function onTurnstileError() {}
    </script>
    @if (config('services.turnstile.site_key'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
</body>
</html>
