@php

    if (request()->has('_bulk_delete_aset')) {
        $__rawIds = (string) request('ids', '');
        $__rawList = array_values(array_filter(array_map('trim', explode(',', $__rawIds)), fn($v) => $v !== ''));
        $__selectAllBulk = filter_var(request('select_all', false), FILTER_VALIDATE_BOOLEAN);
        $__rawExcluded = (string) request('excluded_ids', '');
        $__excludedList = array_values(array_filter(array_map('trim', explode(',', $__rawExcluded)), fn($v) => $v !== ''));
        $__idsHapus = \App\Models\DetailAset::resolveIdsUntukBulkDelete(
            $__rawList,
            $__selectAllBulk,
            $__excludedList,
            request('search'),
            request('filter_tipe'),
            request()->only(['filter_cabang', 'filter_tahun', 'filter_bulan'])
        );

        if (empty($__idsHapus)) {
            if (request()->ajax() || request()->wantsJson()) {
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Pilih aset yang mau dihapus',
                ]);
                exit;
            }
            session()->flash('error', 'Pilih aset yang mau dihapus');
        } else {
            try {
                $__hasilHapus = \App\Models\DetailAset::hapusMassalDanBersihkan($__idsHapus);
                $__jmlTerhapus = (int) ($__hasilHapus['deleted'] ?? 0);
                $__kodeList = is_array($__hasilHapus['kodes'] ?? null) ? $__hasilHapus['kodes'] : [];
                $__infoCleanup = \App\Models\DetailAset::formatRingkasanPembersihan($__hasilHapus['cleanup'] ?? []);

                if ($__jmlTerhapus > 0 && class_exists(\App\Models\RiwayatAktivitas::class)) {
                    try {
                        $__ringkasanKode = !empty($__kodeList) ? (' [' . implode(', ', array_slice($__kodeList, 0, 5)) . (count($__kodeList) > 5 ? ', ...' : '') . ']') : '';
                        $__logDel = new \App\Models\RiwayatAktivitas();
                        $__tblLogDel = $__logDel->getTable();
                        $__payloadDel = [];
                        if (\Illuminate\Support\Facades\Schema::hasColumn($__tblLogDel, 'user_id')) {
                            $__payloadDel['user_id'] = \Illuminate\Support\Facades\Auth::id();
                        }
                        if (\Illuminate\Support\Facades\Schema::hasColumn($__tblLogDel, 'aktivitas')) {
                            $__payloadDel['aktivitas'] = 'Menghapus ' . $__jmlTerhapus . ' data aset melalui checklist' . $__ringkasanKode . $__infoCleanup;
                        }
                        if (\Illuminate\Support\Facades\Schema::hasColumn($__tblLogDel, 'modul')) {
                            $__payloadDel['modul'] = 'Data Aset';
                        }
                        if (\Illuminate\Support\Facades\Schema::hasColumn($__tblLogDel, 'status')) {
                            $__payloadDel['status'] = 'Peringatan';
                        }
                        $__logDel->forceFill($__payloadDel)->save();
                    } catch (\Throwable $e) {
                    }
                }

                $__pesanSuksesBulk = $__jmlTerhapus . ' data aset yang dipilih berhasil dihapus permanen.' . $__infoCleanup;
                session()->flash('success', $__pesanSuksesBulk);

                if (request()->ajax() || request()->wantsJson()) {
                    while (ob_get_level() > 0) {
                        ob_end_clean();
                    }
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'success' => true,
                        'deleted' => $__jmlTerhapus,
                        'cleanup' => $__hasilHapus['cleanup'] ?? [],
                        'message' => $__pesanSuksesBulk,
                    ]);
                    exit;
                }
            } catch (\Throwable $e) {
                if (request()->ajax() || request()->wantsJson()) {
                    while (ob_get_level() > 0) {
                        ob_end_clean();
                    }
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'success' => false,
                        'message' => 'Gagal menghapus data aset yang dipilih.',
                    ]);
                    exit;
                }
            }
        }
    }

    $__lampiranMetaPath = storage_path('app/lampiran_aset_meta.json');
    $__lampiranMetaData = [
        'files'          => [],
        'pending_edits'  => [],
        'pending_tambah' => [],
    ];
    if (is_file($__lampiranMetaPath)) {
        $__decodedMeta = json_decode((string) file_get_contents($__lampiranMetaPath), true);
        if (is_array($__decodedMeta)) {
            $__lampiranMetaData['files'] = is_array($__decodedMeta['files'] ?? null) ? $__decodedMeta['files'] : [];
            $__lampiranMetaData['pending_edits'] = is_array($__decodedMeta['pending_edits'] ?? null) ? $__decodedMeta['pending_edits'] : [];
            $__lampiranMetaData['pending_tambah'] = is_array($__decodedMeta['pending_tambah'] ?? null) ? $__decodedMeta['pending_tambah'] : [];
        }
    }

    $__formatBytesPhp = function ($bytes) {
        $b = (int) $bytes;
        if ($b <= 0) {
            return '';
        }
        if ($b >= 1048576) {
            return number_format($b / 1048576, 2, ',', '.') . ' MB';
        }
        return number_format(max($b / 1024, 0.1), 1, ',', '.') . ' KB';
    };

    $__formatTglIndoPhp = function ($timestamp) {
        $bulanIndo = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $ts = is_numeric($timestamp) ? (int) $timestamp : strtotime((string) $timestamp);
        if (!$ts || $ts <= 0) {
            $ts = time();
        }
        $d = date('d', $ts);
        $m = $bulanIndo[(int) date('n', $ts)] ?? date('M', $ts);
        $y = date('Y', $ts);
        return $d . ' ' . $m . ' ' . $y;
    };

    $__fileDiskIndex = [];
    try {
        $__scanRoots = array_filter([
            storage_path('app'),
            public_path('storage'),
            public_path('lampiran'),
            public_path('lampiran_aset'),
            public_path('uploads'),
        ], fn($dir) => is_string($dir) && is_dir($dir));

        foreach ($__scanRoots as $__rootDir) {
            $__iter = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($__rootDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($__iter as $__fInfo) {
                if ($__fInfo->isFile()) {
                    $__bName = $__fInfo->getFilename();
                    if (!isset($__fileDiskIndex[$__bName])) {
                        $__fileDiskIndex[$__bName] = [
                            'path'  => $__fInfo->getPathname(),
                            'size'  => (int) $__fInfo->getSize(),
                            'mtime' => (int) $__fInfo->getMTime(),
                        ];
                    }
                }
            }
        }
    } catch (\Throwable $e) {
    }

    if (request()->has('_cache_lampiran_info')) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $__fnCache = trim((string) request('filename', ''));
        $__szBytes = (int) request('size_bytes', 0);
        $__szText  = trim((string) request('size_text', ''));
        $__tglText = trim((string) request('tgl_upload', ''));

        if ($__fnCache !== '') {
            $__existing = $__lampiranMetaData['files'][$__fnCache] ?? [];
            if ($__szBytes > 0) {
                $__existing['size_bytes'] = $__szBytes;
                $__existing['size'] = $__szText !== '' ? $__szText : $__formatBytesPhp($__szBytes);
            }
            if ($__tglText !== '' && empty($__existing['tgl'])) {
                $__existing['tgl'] = $__tglText;
            }
            $__lampiranMetaData['files'][$__fnCache] = $__existing;
            file_put_contents($__lampiranMetaPath, json_encode($__lampiranMetaData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true]);
        exit;
    }

    if (request()->has('_sync_lampiran_meta')) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $__rawPayload = (string) request('payload', '');
        if ($__rawPayload === '') {
            $__rawPayload = (string) request()->getContent();
        }
        $__payload = json_decode($__rawPayload, true);
        if (!is_array($__payload)) {
            $__payload = request()->all();
        }

        $__modeSync   = (string) ($__payload['mode'] ?? 'edit');
        $__asetIdSync = trim((string) ($__payload['aset_id'] ?? ''));
        $__kodeSync   = trim((string) ($__payload['kode_aset'] ?? ''));
        $__hapusList  = is_array($__payload['hapus_list'] ?? null) ? $__payload['hapus_list'] : [];
        $__newFiles   = is_array($__payload['new_files'] ?? null) ? $__payload['new_files'] : [];
        $__devDate    = trim((string) ($__payload['device_date'] ?? $__formatTglIndoPhp(time())));

        if ($__modeSync === 'edit' && $__asetIdSync !== '') {
            $__beforeFiles = [];
            try {
                $__modelInst = new \App\Models\DetailAset();
                $__tblAset = $__modelInst->getTable();
                $__pkAset = $__modelInst->getKeyName();
                $__rowDb = \Illuminate\Support\Facades\DB::table($__tblAset)->where($__pkAset, $__asetIdSync)->first();
                if (!$__rowDb && \Illuminate\Support\Facades\Schema::hasColumn($__tblAset, 'id')) {
                    $__rowDb = \Illuminate\Support\Facades\DB::table($__tblAset)->where('id', $__asetIdSync)->first();
                    $__pkAset = 'id';
                }
                if ($__rowDb) {
                    $__currLamp = [];
                    if (!empty($__rowDb->lampiran) && $__rowDb->lampiran !== 'null') {
                        $__parsed = json_decode((string) $__rowDb->lampiran, true);
                        if (is_array($__parsed)) {
                            $__currLamp = $__parsed;
                        }
                    }

                    if (!empty($__hapusList)) {
                        $__hapusNorm = array_map(fn($v) => strtolower(trim((string) $v)), $__hapusList);
                        $__hapusBase = array_map(fn($v) => strtolower(basename(trim((string) $v))), $__hapusList);

                        $__currLamp = array_values(array_filter($__currLamp, function ($itemPath) use ($__hapusNorm, $__hapusBase) {
                            $pNorm = strtolower(trim((string) $itemPath));
                            $bNorm = strtolower(basename($pNorm));
                            return !in_array($pNorm, $__hapusNorm, true) && !in_array($bNorm, $__hapusBase, true);
                        }));

                        \Illuminate\Support\Facades\DB::table($__tblAset)
                            ->where($__pkAset, $__asetIdSync)
                            ->update([
                                'lampiran' => count($__currLamp) > 0 ? json_encode(array_values($__currLamp)) : null,
                            ]);
                    }

                    $__beforeFiles = array_map(fn($p) => basename((string) $p), $__currLamp);
                }
            } catch (\Throwable $e) {
            }

            $__lampiranMetaData['pending_edits'][$__asetIdSync] = [
                'hapus_list'   => $__hapusList,
                'before_files' => $__beforeFiles,
                'new_files'    => $__newFiles,
                'device_date'  => $__devDate,
                'timestamp'    => time(),
            ];
        } else {
            $__lampiranMetaData['pending_tambah'][] = [
                'kode_aset'   => $__kodeSync,
                'new_files'   => $__newFiles,
                'device_date' => $__devDate,
                'timestamp'   => time(),
            ];
        }

        foreach ($__newFiles as $__nf) {
            $__origName = trim((string) ($__nf['name'] ?? ''));
            if ($__origName !== '') {
                $__lampiranMetaData['files'][$__origName] = [
                    'tgl'        => (string) ($__nf['tgl_upload'] ?? $__devDate),
                    'size'       => (string) ($__nf['size_text'] ?? $__formatBytesPhp($__nf['size_bytes'] ?? 0)),
                    'size_bytes' => (int) ($__nf['size_bytes'] ?? 0),
                ];
            }
        }

        file_put_contents($__lampiranMetaPath, json_encode($__lampiranMetaData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true]);
        exit;
    }

    $__metaDirty = false;
    try {
        $__modelInst = new \App\Models\DetailAset();
        $__tblAset = $__modelInst->getTable();
        $__pkAset = $__modelInst->getKeyName();

        if (!empty($__lampiranMetaData['pending_edits'])) {
            foreach ($__lampiranMetaData['pending_edits'] as $__editAsetId => $__editData) {
                if ((time() - (int) ($__editData['timestamp'] ?? 0)) > 300) {
                    unset($__lampiranMetaData['pending_edits'][$__editAsetId]);
                    $__metaDirty = true;
                    continue;
                }

                $__rowDb = \Illuminate\Support\Facades\DB::table($__tblAset)->where($__pkAset, $__editAsetId)->first();
                if (!$__rowDb && \Illuminate\Support\Facades\Schema::hasColumn($__tblAset, 'id')) {
                    $__rowDb = \Illuminate\Support\Facades\DB::table($__tblAset)->where('id', $__editAsetId)->first();
                    $__pkAset = 'id';
                }

                if ($__rowDb) {
                    $__currLamp = [];
                    if (!empty($__rowDb->lampiran) && $__rowDb->lampiran !== 'null') {
                        $__parsed = json_decode((string) $__rowDb->lampiran, true);
                        if (is_array($__parsed)) {
                            $__currLamp = $__parsed;
                        }
                    }

                    $__hapusList = is_array($__editData['hapus_list'] ?? null) ? $__editData['hapus_list'] : [];
                    if (!empty($__hapusList)) {
                        $__hapusNorm = array_map(fn($v) => strtolower(trim((string) $v)), $__hapusList);
                        $__hapusBase = array_map(fn($v) => strtolower(basename(trim((string) $v))), $__hapusList);

                        $__filteredLamp = array_values(array_filter($__currLamp, function ($itemPath) use ($__hapusNorm, $__hapusBase) {
                            $pNorm = strtolower(trim((string) $itemPath));
                            $bNorm = strtolower(basename($pNorm));
                            return !in_array($pNorm, $__hapusNorm, true) && !in_array($bNorm, $__hapusBase, true);
                        }));

                        if (count($__filteredLamp) !== count($__currLamp)) {
                            $__currLamp = $__filteredLamp;
                            \Illuminate\Support\Facades\DB::table($__tblAset)
                                ->where($__pkAset, $__editAsetId)
                                ->update([
                                    'lampiran' => count($__currLamp) > 0 ? json_encode(array_values($__currLamp)) : null,
                                ]);
                        }

                        foreach ($__hapusBase as $__hb) {
                            unset($__lampiranMetaData['files'][$__hb]);
                        }
                    }

                    $__beforeFiles = is_array($__editData['before_files'] ?? null) ? $__editData['before_files'] : [];
                    $__newFilesMeta = array_values(is_array($__editData['new_files'] ?? null) ? $__editData['new_files'] : []);
                    $__devDateEdit = (string) ($__editData['device_date'] ?? $__formatTglIndoPhp(time()));

                    $__addedIdx = 0;
                    foreach ($__currLamp as $__fPath) {
                        $__bName = basename((string) $__fPath);
                        $__matchedNf = null;
                        foreach ($__newFilesMeta as $__nfCandidate) {
                            $__orig = (string) ($__nfCandidate['name'] ?? '');
                            if ($__orig !== '' && (str_ends_with(strtolower($__bName), strtolower($__orig)) || strtolower($__bName) === strtolower($__orig))) {
                                $__matchedNf = $__nfCandidate;
                                break;
                            }
                        }
                        if (!in_array($__bName, $__beforeFiles, true) || $__matchedNf !== null) {
                            if (!$__matchedNf && isset($__newFilesMeta[$__addedIdx])) {
                                $__matchedNf = $__newFilesMeta[$__addedIdx];
                            }
                            $__addedIdx++;

                            $__szBytes = (int) ($__matchedNf['size_bytes'] ?? ($__fileDiskIndex[$__bName]['size'] ?? 0));
                            $__szText  = (string) ($__matchedNf['size_text'] ?? ($__szBytes > 0 ? $__formatBytesPhp($__szBytes) : ''));
                            $__tglUp   = (string) ($__matchedNf['tgl_upload'] ?? $__devDateEdit);

                            $__lampiranMetaData['files'][$__bName] = [
                                'tgl'        => $__tglUp,
                                'size'       => $__szText,
                                'size_bytes' => $__szBytes,
                            ];
                        }
                    }

                    if (isset($detailAsets)) {
                        foreach ($detailAsets as $__itemAset) {
                            $__idItem = (string) ($__itemAset->aset_id ?? $__itemAset->id ?? '');
                            if ($__idItem === (string) $__editAsetId) {
                                $__itemAset->lampiran = count($__currLamp) > 0 ? json_encode(array_values($__currLamp)) : null;
                            }
                        }
                    }
                }

                unset($__lampiranMetaData['pending_edits'][$__editAsetId]);
                $__metaDirty = true;
            }
        }

        if (!empty($__lampiranMetaData['pending_tambah'])) {
            foreach ($__lampiranMetaData['pending_tambah'] as $__idxT => $__tambahData) {
                if ((time() - (int) ($__tambahData['timestamp'] ?? 0)) > 300) {
                    unset($__lampiranMetaData['pending_tambah'][$__idxT]);
                    $__metaDirty = true;
                    continue;
                }
                $__kodeT = trim((string) ($__tambahData['kode_aset'] ?? ''));
                $__rowBaru = null;
                if ($__kodeT !== '') {
                    $__rowBaru = \Illuminate\Support\Facades\DB::table($__tblAset)->where('kode_aset', $__kodeT)->orderByDesc($__pkAset)->first();
                }
                if (!$__rowBaru) {
                    $__rowBaru = \Illuminate\Support\Facades\DB::table($__tblAset)->orderByDesc($__pkAset)->first();
                }
                if ($__rowBaru && !empty($__rowBaru->lampiran) && $__rowBaru->lampiran !== 'null') {
                    $__parsedBaru = json_decode((string) $__rowBaru->lampiran, true);
                    if (is_array($__parsedBaru)) {
                        $__newFilesMeta = array_values(is_array($__tambahData['new_files'] ?? null) ? $__tambahData['new_files'] : []);
                        $__devDateT = (string) ($__tambahData['device_date'] ?? $__formatTglIndoPhp(time()));
                        foreach ($__parsedBaru as $__iB => $__fPathB) {
                            $__bNameB = basename((string) $__fPathB);
                            $__matchedNf = $__newFilesMeta[$__iB] ?? null;
                            foreach ($__newFilesMeta as $__nfC) {
                                $__orig = (string) ($__nfC['name'] ?? '');
                                if ($__orig !== '' && str_ends_with(strtolower($__bNameB), strtolower($__orig))) {
                                    $__matchedNf = $__nfC;
                                    break;
                                }
                            }
                            $__szBytes = (int) ($__matchedNf['size_bytes'] ?? ($__fileDiskIndex[$__bNameB]['size'] ?? 0));
                            $__szText  = (string) ($__matchedNf['size_text'] ?? ($__szBytes > 0 ? $__formatBytesPhp($__szBytes) : ''));
                            $__tglUp   = (string) ($__matchedNf['tgl_upload'] ?? $__devDateT);

                            $__lampiranMetaData['files'][$__bNameB] = [
                                'tgl'        => $__tglUp,
                                'size'       => $__szText,
                                'size_bytes' => $__szBytes,
                            ];
                        }
                    }
                }
                unset($__lampiranMetaData['pending_tambah'][$__idxT]);
                $__metaDirty = true;
            }
            $__lampiranMetaData['pending_tambah'] = array_values($__lampiranMetaData['pending_tambah']);
        }

        if (isset($detailAsets)) {
            foreach ($detailAsets as $__dItem) {
                if (empty($__dItem->lampiran) || $__dItem->lampiran === 'null') {
                    continue;
                }
                $__fList = is_string($__dItem->lampiran) ? json_decode($__dItem->lampiran, true) : $__dItem->lampiran;
                if (!is_array($__fList)) {
                    continue;
                }
                foreach ($__fList as $__fPath) {
                    $__bName = basename((string) $__fPath);
                    $__curMeta = $__lampiranMetaData['files'][$__bName] ?? [];

                    if (empty($__curMeta['size']) && isset($__fileDiskIndex[$__bName]) && $__fileDiskIndex[$__bName]['size'] > 0) {
                        $__curMeta['size_bytes'] = $__fileDiskIndex[$__bName]['size'];
                        $__curMeta['size'] = $__formatBytesPhp($__fileDiskIndex[$__bName]['size']);
                        $__metaDirty = true;
                    }

                    if (empty($__curMeta['tgl'])) {
                        if (preg_match('/^(\d{10})[_\-]/', $__bName, $__mTs)) {
                            $__curMeta['tgl'] = $__formatTglIndoPhp((int) $__mTs[1]);
                            $__metaDirty = true;
                        } elseif (isset($__fileDiskIndex[$__bName]) && $__fileDiskIndex[$__bName]['mtime'] > 0) {
                            $__curMeta['tgl'] = $__formatTglIndoPhp($__fileDiskIndex[$__bName]['mtime']);
                            $__metaDirty = true;
                        } elseif (session()->has('success')) {
                            $__curMeta['tgl'] = $__formatTglIndoPhp(time());
                            $__metaDirty = true;
                        }
                    }

                    if (!empty($__curMeta)) {
                        $__lampiranMetaData['files'][$__bName] = $__curMeta;
                    }
                }
            }
        }

        if ($__metaDirty) {
            file_put_contents($__lampiranMetaPath, json_encode($__lampiranMetaData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    } catch (\Throwable $e) {
    }

@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Aset - Sistem Master Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" />

    <style>
        :root {
            --primary-color: #1a4f91;
            --secondary-color: #10b981;
            --danger-color: #ef4444;
            --bg-light: #f8fafc;
            --text-color: #000;
            --text-muted: rgba(0, 0, 0, 0.45);
            --border-color: rgba(0, 0, 0, 0.15);
            --sidebar-width: 270px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-light); color: var(--text-color); display: flex; min-height: 100vh; overflow-x: hidden; }

        main { margin-left: var(--sidebar-width); flex-grow: 1; padding: 25px; display: flex; flex-direction: column; gap: 25px; width: calc(100% - var(--sidebar-width)); }

        .main-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--border-color); padding-bottom: 15px; }
        .header-title h1 { font-size: 26px; font-weight: 700; color: var(--primary-color); }
        .header-title p { font-size: 14px; color: var(--text-muted); font-weight: 500; margin-top: 5px; }

        .btn { padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; border: 1px solid var(--border-color); display: inline-flex; align-items: center; justify-content: center; gap: 6px; transition: 0.2s; }
        .btn-primary { background: var(--primary-color); color: #fff; border: none; padding: 10px 20px; }
        .btn-secondary { background: #64748b; color: #fff; border: none; padding: 10px 20px; }
        .btn-danger,
        .btn-hapus-checklist {
            background: #dc2626 !important;
            color: #ffffff !important;
            border: 1px solid #b91c1c !important;
            padding: 10px 18px;
            font-weight: 700 !important;
            box-shadow: 0 3px 8px rgba(220, 38, 38, 0.22);
        }
        .btn-danger:hover,
        .btn-hapus-checklist:hover {
            background: #b91c1c !important;
            color: #ffffff !important;
            opacity: 1 !important;
        }
        .btn-danger span,
        .btn-danger svg,
        .btn-hapus-checklist span,
        .btn-hapus-checklist svg {
            color: #ffffff !important;
        }

        .aset-checkbox {
            width: 18px;
            height: 18px;
            accent-color: #dc2626;
            cursor: pointer;
            vertical-align: middle;
        }
        .data-table tr.row-checked td {
            background-color: #fee2e2 !important;
            color: #0f172a !important;
        }
        @keyframes pulseCheckboxCol {
            0%, 100% { transform: scale(1); box-shadow: none; }
            50% { transform: scale(1.22); box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.3); }
        }
        .aset-checkbox.highlight-warning {
            animation: pulseCheckboxCol 0.45s ease-in-out 2;
            outline: 2px solid #dc2626;
        }
        .btn:hover { opacity: 0.9; }

        .card-box { background: #fff; padding: 25px; border-radius: 15px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05); border: 1px solid var(--border-color); margin-bottom: 20px; }

        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group label { font-size: 12px; font-weight: 600; color: #1e293b; }
        .form-group input, .form-group select { padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; outline: none; background: #fff; transition: 0.2s; color: var(--text-color); }
        .form-group input:focus, .form-group select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(26, 79, 145, 0.1); }

        .form-group input:disabled, .form-group select:disabled { background-color: #f1f5f9; color: #64748b; cursor: not-allowed; border-color: #e2e8f0; opacity: 1; -webkit-text-fill-color: #334155; }

        .modal-backdrop { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.6); display: flex; justify-content: center; align-items: center; z-index: 9999; opacity: 0; visibility: hidden; transition: all 0.3s ease-in-out; backdrop-filter: blur(2px); }
        .modal-backdrop.show { opacity: 1; visibility: visible; }
        .modal-container { background: #f8fafc; width: 95%; max-width: 950px; max-height: 92vh; border-radius: 16px; display: flex; flex-direction: column; transform: scale(0.95); transition: 0.3s; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25); overflow: hidden; }
        .modal-backdrop.show .modal-container { transform: scale(1); }
        .modal-header { padding: 18px 25px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; background: #fff; }
        .modal-header h3 { font-size: 18px; color: var(--primary-color); font-weight: 700; }
        .btn-close-modal { background: transparent; border: none; font-size: 24px; font-weight: bold; cursor: pointer; color: var(--text-muted); }
        .btn-close-modal:hover { color: var(--danger-color); }
        .modal-body { padding: 25px; overflow-y: auto; flex-grow: 1; display: flex; flex-direction: column; gap: 20px; }
        .modal-footer { padding: 15px 25px; background: #fff; border-top: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; }

        .sidebar-form-backdrop { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 10000; opacity: 0; visibility: hidden; transition: all 0.3s ease; backdrop-filter: blur(2px); }
        .sidebar-form-backdrop.show { opacity: 1; visibility: visible; }
        .sidebar-form-panel { position: fixed; top: 0; right: -550px; width: 100%; max-width: 500px; height: 100vh; background: #f8fafc; display: flex; flex-direction: column; transition: right 0.4s cubic-bezier(0.16, 1, 0.3, 1); z-index: 10001; box-shadow: -5px 0 30px rgba(0,0,0,0.15); }
        .sidebar-form-backdrop.show .sidebar-form-panel { right: 0; }
        .sidebar-header { padding: 20px 25px; background: #fff; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; }
        .sidebar-header h3 { font-size: 18px; color: var(--primary-color); font-weight: 700; }
        .sidebar-body { padding: 20px; overflow-y: auto; flex-grow: 1; display: flex; flex-direction: column; gap: 20px; }
        .sidebar-footer { padding: 15px 25px; background: #fff; border-top: 1px solid var(--border-color); display: flex; justify-content: flex-end; gap: 10px; }

        .step-box { background: #fff; border: 1px solid var(--border-color); border-radius: 12px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .step-header { display: flex; align-items: center; gap: 10px; border-bottom: 1px dashed #cbd5e1; padding-bottom: 12px; margin-bottom: 15px; }
        .step-number { background: var(--primary-color); color: #fff; width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold; }
        .step-title { font-size: 14px; font-weight: 700; color: #1e293b; }
        .grid-1 { display: grid; grid-template-columns: 1fr; gap: 12px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }

        .preview-banner { background: linear-gradient(135deg, #1e3a8a, #1a4f91); color: #fff; padding: 15px 20px; border-radius: 12px; display: grid; grid-template-columns: 1fr; gap: 15px; border: 2px solid #3b82f6; }
        .preview-banner label { color: #93c5fd !important; font-size: 11px !important; text-transform: uppercase; letter-spacing: 0.5px; }
        .preview-banner input { background: rgba(255, 255, 255, 0.15) !important; border: 1px solid rgba(255, 255, 255, 0.4) !important; color: #fff !important; font-size: 16px !important; font-weight: 800 !important; }

        .table-container { width: 100%; overflow-x: auto; max-height: 65vh; overflow-y: auto; border: 1px solid var(--border-color); border-radius: 10px; position: relative; }
        .data-table { width: 100%; border-collapse: collapse; min-width: 3300px; }
        .data-table th {
            position: sticky; top: 0; z-index: 10;
            font-size: 12px; color: var(--text-muted); text-align: left; padding: 12px 15px;
            background: #f8fafc;
            white-space: nowrap; border-bottom: 1px solid var(--border-color);
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .data-table th.aksi-col { position: sticky; top: 0; right: 0; z-index: 20; background: #f8fafc; }
        .data-table td { font-size: 13px; padding: 12px 15px; border-bottom: 1px solid rgba(0, 0, 0, 0.05); white-space: nowrap; }
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .toast-popup { position: fixed; top: 30px; right: -100%; max-width: min(92vw, 560px); line-height: 1.45; padding: 14px 20px; border-radius: 10px; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.28); font-size: 14px; font-weight: 700; z-index: 99999; display: flex; align-items: center; gap: 10px; transition: right 0.45s cubic-bezier(0.16, 1, 0.3, 1); }
        .toast-popup.show { right: 30px; }
        .toast-success { background-color: #059669 !important; color: #ffffff !important; border: 1px solid #047857 !important; border-left: 5px solid #064e3b !important; }
        .toast-success span, .toast-success svg { color: #ffffff !important; }
        .toast-warning { background-color: #d97706 !important; color: #ffffff !important; border: 1px solid #b45309 !important; border-left: 5px solid #78350f !important; }
        .toast-warning span, .toast-warning svg { color: #ffffff !important; }
        .toast-error { background-color: #dc2626 !important; color: #ffffff !important; border: 1px solid #b91c1c !important; border-left: 5px solid #7f1d1d !important; }
        .toast-error span, .toast-error svg { color: #ffffff !important; }

        .click-tooltip-container { position: relative; display: inline-flex; cursor: pointer; outline: none; }
        .click-tooltip-text { visibility: hidden; opacity: 0; width: max-content; background-color: #1e293b; color: #fff; text-align: center; border-radius: 6px; padding: 6px 12px; position: absolute; z-index: 999; bottom: 135%; left: 50%; transform: translateX(-50%); transition: all 0.2s ease-in-out; font-size: 11px; font-weight: 600; box-shadow: 0 4px 10px rgba(0,0,0,0.15); pointer-events: none; }
        .click-tooltip-text::after { content: ""; position: absolute; top: 100%; left: 50%; margin-left: -5px; border-width: 5px; border-style: solid; border-color: #1e293b transparent transparent transparent; }
        .click-tooltip-container:focus .click-tooltip-text { visibility: visible; opacity: 1; bottom: 150%; }

        .aset-toolbar { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .aset-search-wrap { position: relative; flex: 1 1 320px; max-width: 480px; }
        .aset-search-wrap input { width: 100%; padding: 9px 14px 9px 36px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 13px; outline: none; font-family: inherit; }
        .aset-search-wrap input:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(26, 79, 145, 0.1); }
        .aset-search-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: var(--text-muted); pointer-events: none; }
        .aset-suggest { display: none; position: absolute; top: calc(100% + 6px); left: 0; right: 0; background: #fff; border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12); max-height: 340px; overflow-y: auto; z-index: 50; }
        .aset-suggest.show { display: block; }
        .sg-item { display: flex; align-items: center; gap: 10px; padding: 9px 14px; cursor: pointer; font-size: 13px; border-bottom: 1px solid rgba(0, 0, 0, 0.04); }
        .sg-item:last-child { border-bottom: none; }
        .sg-item:hover, .sg-item.aktif { background: #eef4fb; }
        .sg-kolom { font-size: 11px; font-weight: 700; color: var(--primary-color); background: rgba(26, 79, 145, 0.08); padding: 2px 8px; border-radius: 6px; white-space: nowrap; }
        .sg-teks { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .sg-teks mark { background: #fde68a; color: inherit; border-radius: 2px; padding: 0 1px; }
        .sg-jumlah { font-size: 11px; color: var(--text-muted); white-space: nowrap; }
        .sg-kosong { padding: 14px; font-size: 13px; color: var(--text-muted); text-align: center; }
        .aset-chips { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 12px; }
        .aset-chips:empty { display: none; }
        .aset-chip { display: inline-flex; align-items: center; gap: 6px; background: rgba(26, 79, 145, 0.08); color: var(--primary-color); border: 1px solid rgba(26, 79, 145, 0.25); padding: 4px 6px 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .aset-chip button { border: none; background: transparent; color: inherit; cursor: pointer; font-size: 16px; line-height: 1; padding: 0 5px; border-radius: 50%; }
        .aset-chip button:hover { background: rgba(26, 79, 145, 0.15); }
        .aset-chip-hapus { font-size: 12px; color: #ef4444; background: none; border: none; cursor: pointer; font-weight: 600; }
        .aset-info { font-size: 12px; color: var(--text-muted); margin-top: 10px; }
        .hidden.sm\:flex-1 { display: flex !important; justify-content: space-between; align-items: center; margin-top: 20px; }
        .hidden.sm\:flex-1 p { font-size: 13px; color: var(--text-muted); margin: 0; }
        .hidden.sm\:flex-1 nav { display: inline-flex; border-radius: 6px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .hidden.sm\:flex-1 nav a, .hidden.sm\:flex-1 nav span { padding: 8px 14px; border: 1px solid var(--border-color); background: #fff; color: var(--text-color); text-decoration: none; font-size: 13px; margin-left: -1px; display: inline-flex; align-items: center; justify-content: center; }
        .hidden.sm\:flex-1 nav a:hover { background: #f8fafc; color: var(--primary-color); }
        .hidden.sm\:flex-1 nav span[aria-current="page"] > span { background: var(--primary-color); color: #fff; border-color: var(--primary-color); }
        .hidden.sm\:flex-1 svg { width: 16px; height: 16px; }
        .flex.justify-between.flex-1 { display: none; }
        .custom-pagination-wrap nav > div:first-child {
            display: none !important;
        }

        .custom-pagination-wrap nav > div:last-child {
            display: flex !important;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            width: 100%;
        }

        .custom-pagination-wrap nav p {
            font-size: 13px !important;
            color: var(--text-muted) !important;
            margin: 0 !important;
        }
        .custom-pagination-wrap nav p span {
            font-weight: 800 !important;
            color: var(--primary-color) !important;
        }

        .custom-pagination-wrap nav > div:last-child > div:last-child > span {
            display: inline-flex !important;
            border-radius: 8px !important;
            border: 1px solid var(--border-color) !important;
            background: #fff !important;
            overflow: hidden !important;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05) !important;
        }

        .custom-pagination-wrap nav span > a,
        .custom-pagination-wrap nav span > span {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            min-width: 38px !important;
            padding: 8px 12px !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            color: #475569 !important;
            text-decoration: none !important;
            background: #fff !important;
            border-right: 1px solid var(--border-color) !important;
            cursor: pointer !important;
            transition: all 0.2s !important;
            margin: 0 !important;
            border-top: none !important;
            border-bottom: none !important;
            border-left: none !important;
        }

        .custom-pagination-wrap nav span > *:last-child {
            border-right: none !important;
        }

        .custom-pagination-wrap nav span > a:hover {
            background: #f1f5f9 !important;
            color: var(--primary-color) !important;
        }

        .custom-pagination-wrap nav span[aria-current="page"] > span {
            background: var(--primary-color) !important;
            color: #fff !important;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.1) !important;
        }

        .custom-pagination-wrap nav span[aria-disabled="true"] > span {
            color: #cbd5e1 !important;
            background: #f8fafc !important;
            cursor: not-allowed !important;
        }

        .custom-pagination-wrap nav svg {
            width: 16px !important;
            height: 16px !important;
        }

        .main-header {
            position: fixed !important;
            top: 0 !important;
            left: var(--sidebar-width, 270px) !important;
            right: 0 !important;
            width: calc(100% - var(--sidebar-width, 270px)) !important;
            background: rgba(255, 255, 255, 0.98) !important;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 18px 25px !important;
            margin: 0 !important;
            border-bottom: 2px solid var(--border-color) !important;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06) !important;
            z-index: 95 !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            flex-wrap: wrap;
            gap: 12px;
        }

        main {
            padding-top: 108px !important;
        }

        @media (max-width: 768px) {
            .main-header {
                left: 0 !important;
                width: 100% !important;
                padding: 14px 18px !important;
            }
        }
    </style>
</head>

<body>

    @php

    $itemModelClass = null;
    if (isset($items) && $items->isNotEmpty() && is_object($items->first())) {
        $itemModelClass = get_class($items->first());
    } else {
        $candidateClasses = [
            \App\Models\Item::class,
            \App\Models\MasterAset::class,
            \App\Models\Aset::class,
            \App\Models\MasterItem::class,
        ];
        foreach ($candidateClasses as $candidateClass) {
            if (class_exists($candidateClass)) {
                $itemModelClass = $candidateClass;
                break;
            }
        }
    }

    if ($itemModelClass) {
        $items = $itemModelClass::orderBy('kategori_id', 'asc')
            ->orderByRaw('CAST(urutan AS UNSIGNED) ASC')
            ->orderBy('id', 'asc')
            ->get();
    }

    $katKodeMap = [];
    if (isset($kategoris)) {
        foreach ($kategoris as $k) {
            $katKodeMap[$k->id] = rtrim(trim((string) $k->kode_kategori), '.');
        }
    }

    if (session()->has('success') && class_exists(\App\Models\RiwayatAktivitas::class)) {
        try {
            $pesanSuksesAset = trim((string) session('success'));
            $uidAset = \Illuminate\Support\Facades\Auth::id();
            $baruTercatat = \App\Models\RiwayatAktivitas::where('user_id', $uidAset)
                ->where('created_at', '>=', now()->subSeconds(5))
                ->exists();

            if (!$baruTercatat && $pesanSuksesAset !== '') {
                $teksLogAset = $pesanSuksesAset;
                $statusLogAset = 'Berhasil';
                if (stripos($pesanSuksesAset, 'hapus') !== false) {
                    $teksLogAset = 'Menghapus data aset fisik (' . $pesanSuksesAset . ')';
                    $statusLogAset = 'Peringatan';
                } elseif (stripos($pesanSuksesAset, 'perbarui') !== false || stripos($pesanSuksesAset, 'ubah') !== false || stripos($pesanSuksesAset, 'update') !== false || stripos($pesanSuksesAset, 'edit') !== false) {
                    $teksLogAset = 'Memperbarui data aset fisik (' . $pesanSuksesAset . ')';
                    $statusLogAset = 'Informasi';
                } elseif (stripos($pesanSuksesAset, 'tambah') === false && stripos($pesanSuksesAset, 'buat') === false) {
                    $teksLogAset = 'Menambah / mengubah data aset fisik: ' . $pesanSuksesAset;
                }

                $logAset = new \App\Models\RiwayatAktivitas();
                $tblRiwayatAset = $logAset->getTable();
                $payloadAset = [];
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblRiwayatAset, 'user_id')) {
                    $payloadAset['user_id'] = $uidAset;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblRiwayatAset, 'aktivitas')) {
                    $payloadAset['aktivitas'] = $teksLogAset;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblRiwayatAset, 'modul')) {
                    $payloadAset['modul'] = 'Data Aset';
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($tblRiwayatAset, 'status')) {
                    $payloadAset['status'] = $statusLogAset;
                }
                $logAset->forceFill($payloadAset)->save();
            }
        } catch (\Throwable $e) {
        }
    }

    $totalAset = \App\Models\DetailAset::count();
    $seriItemCounts = \App\Models\DetailAset::selectRaw('item_id, COUNT(*) as total')
        ->whereNotNull('item_id')
        ->groupBy('item_id')
        ->pluck('total', 'item_id')
        ->all();

    $seriItemData = [];
    if (isset($items)) {
        foreach ($items as $item) {
            $seriItemData[$item->id] = (int) ($seriItemCounts[$item->id] ?? 0);
        }
    }

    try {
        $__instTipe = new \App\Models\DetailAset();
        $__tblTipe = $__instTipe->getTable();
        if (\Illuminate\Support\Facades\Schema::hasColumn($__tblTipe, 'status_berjalan')) {
            $__colTipe = \Illuminate\Support\Facades\DB::select("SHOW COLUMNS FROM `{$__tblTipe}` LIKE 'status_berjalan'");
            if (!empty($__colTipe) && isset($__colTipe[0]->Type)) {
                $__typeStr = strtolower((string) $__colTipe[0]->Type);
                if (str_contains($__typeStr, 'enum') && !str_contains($__typeStr, 'tidak terpakai')) {
                    \Illuminate\Support\Facades\DB::statement("ALTER TABLE `{$__tblTipe}` MODIFY COLUMN `status_berjalan` VARCHAR(100) NULL DEFAULT 'Aset Tidak Berjalan'");
                }
            }
        }
    } catch (\Throwable $e) {
    }

    if (request()->filled('filter_tipe') && in_array(strtolower(trim((string) request('filter_tipe'))), ['aset tidak terpakai', 'aset tidak dipakai'], true)) {
        try {
            $__perluFilterUlang = false;
            if (isset($detailAsets) && count($detailAsets) > 0) {
                foreach ($detailAsets as $__cekRow) {
                    if (!in_array(strtolower(trim((string) ($__cekRow->status_berjalan ?? ''))), ['aset tidak terpakai', 'aset tidak dipakai'], true)) {
                        $__perluFilterUlang = true;
                        break;
                    }
                }
            } else {
                $__perluFilterUlang = true;
            }

            if ($__perluFilterUlang) {
                $__qFilterTipe = \App\Models\DetailAset::with(['kategori', 'item', 'cabang'])
                    ->whereRaw('LOWER(TRIM(status_berjalan)) IN (?, ?)', ['aset tidak terpakai', 'aset tidak dipakai']);

                if (request()->filled('search')) {
                    $__kw = trim((string) request('search'));
                    $__qFilterTipe->where(function ($subQ) use ($__kw) {
                        $subQ->where('kode_aset', 'like', "%{$__kw}%")
                            ->orWhere('merk', 'like', "%{$__kw}%")
                            ->orWhere('nomor_seri', 'like', "%{$__kw}%")
                            ->orWhere('lokasi_saat_ini', 'like', "%{$__kw}%")
                            ->orWhere('Ruangan', 'like', "%{$__kw}%")
                            ->orWhere('penanggung_jawab', 'like', "%{$__kw}%")
                            ->orWhereHas('item', fn($qI) => $qI->where('nama_aset', 'like', "%{$__kw}%"))
                            ->orWhereHas('cabang', fn($qC) => $qC->where('nama_cabang', 'like', "%{$__kw}%"))
                            ->orWhereHas('kategori', fn($qK) => $qK->where('nama_kategori', 'like', "%{$__kw}%"));
                    });
                }

                $detailAsets = (request('sort') === 'terlama' ? $__qFilterTipe->oldest('aset_id') : $__qFilterTipe->latest('aset_id'))->paginate(100)->withQueryString();
            }
        } catch (\Throwable $e) {
        }
    }

    $urutanPerCabang = [];
    foreach (\App\Models\DetailAset::select('cabang_id', 'kode_aset')->get() as $barisAset) {
        $akhir = str_contains((string) $barisAset->kode_aset, '/') ? (int) substr(strrchr($barisAset->kode_aset, '/'), 1) : 0;
        $urutanPerCabang[$barisAset->cabang_id] = max($urutanPerCabang[$barisAset->cabang_id] ?? 0, $akhir);
    }
    @endphp

    <input type="hidden" id="json-total-aset" value="{{ $totalAset }}">
    <input type="hidden" id="json-total-terfilter" value="{{ isset($detailAsets) && method_exists($detailAsets, 'total') ? $detailAsets->total() : count($detailAsets ?? []) }}">
    <input type="hidden" id="json-bulk-delete-url" value="{{ (\Illuminate\Support\Facades\Auth::check() && strtolower(trim((string) (\Illuminate\Support\Facades\Auth::user()->role ?? ''))) === 'admin') ? route('admin.detailaset.bulkDelete') : route('detailaset.bulkDelete') }}">
    <input type="hidden" id="json-urutan-cabang" value="{{ json_encode($urutanPerCabang) }}">
    <input type="hidden" id="json-seri-item" value="{{ json_encode($seriItemData) }}">
    <input type="hidden" id="json-meta-lampiran" value="{{ json_encode($__lampiranMetaData['files'] ?? []) }}">

    @php
    if (request('panel') === 'admin') {
        session(['active_sidebar_panel' => 'admin']);
    } elseif (request('panel') === 'master') {
        session(['active_sidebar_panel' => 'masteradmin']);
    }
    $__gunakanAdminSidebar = (\Illuminate\Support\Facades\Auth::check() && strtolower((string) (\Illuminate\Support\Facades\Auth::user()->role ?? '')) === 'admin')
        || session('active_sidebar_panel') === 'admin';
@endphp
@if($__gunakanAdminSidebar)
    @include('layouts.adminsidebar')
@else
    @include('layouts.mastersidebar')
@endif

    <main>
        <header class="main-header">
            <div class="header-title">
                <h1>Data Aset Inventaris</h1>
                <p>Pusat pencatatan perangkat dan fasilitas kantor.</p>
            </div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                <button type="button" id="btn-hapus-checklist" class="btn btn-danger btn-hapus-checklist btn-delete-sm" onclick="prosesHapusAsetChecklist()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                    <span id="teks-btn-hapus-checklist">Hapus Aset</span>
                </button>
                <button type="button" id="btn-export-excel-aset" class="btn" onclick="bukaModalPilihCabangExcel()" style="background: #1F573F; color: #ffffff; border: none;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line><line x1="10" y1="9" x2="8" y2="9"></line></svg>
                    <span>Export Excel</span>
                </button>
                <button type="button" class="btn btn-secondary" onclick="openModalImport()" style="background: var(--primary-color); color: #ffffff;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    <span>Import dari Excel</span>
                </button>
                <button type="button" class="btn btn-primary" onclick="openSidebarTambah()" style="background: var(--secondary-color); color: #ffffff;">
                    <span>+ Tambah Data Fisik Aset Baru</span>
                </button>
            </div>
        </header>

        @if(session('success'))
        <div id="toast-success" class="toast-popup toast-success show"><span>{{ session('success') }}</span></div>
        @endif
        @if(session('warning'))
        <div id="toast-warning" class="toast-popup toast-warning show"><span>{{ session('warning') }}</span></div>
        @endif
        @if(session('error'))
        <div id="toast-error-flash" class="toast-popup toast-error show"><span>{{ session('error') }}</span></div>
        @elseif($errors->any())
        <div id="toast-error" class="toast-popup toast-error show"><span>{{ $errors->first() }}</span></div>
        @endif

        <div class="sidebar-form-backdrop" id="sidebarTambahAset">
            <div class="sidebar-form-panel" id="sidebarPanel">
                <div class="sidebar-header">
                    <h3>+ Tambah Aset Baru</h3>
                    <button type="button" class="btn-close-modal" onclick="closeSidebarTambah()">&times;</button>
                </div>

                <form action="{{ route('detailaset.store') }}" method="POST" id="form-tambah-fisik" enctype="multipart/form-data" style="display: flex; flex-direction: column; height: 100%; overflow: hidden;">
                    @csrf
                    <div class="sidebar-body">
                        <div class="preview-banner">
                            <div class="form-group">
                                <label>Kode Aset Final (Otomatis)</label>
                                <input type="text" id="hasil_kode_final" name="kode_aset" readonly required>
                            </div>
                            <div class="form-group">
                                <label>Nomor Seri (Tidak digunakan)</label>
                                <input type="text" id="hasil_seri_final" name="nomor_seri" readonly disabled placeholder="Dikosongkan" style="background:#f1f5f9;cursor:not-allowed;">
                            </div>
                        </div>

                        @php
                            $daftarRuanganTersedia = \App\Models\DetailAset::whereNotNull('Ruangan')
                                ->where('Ruangan', '!=', '')
                                ->where('Ruangan', '!=', '-')
                                ->distinct()
                                ->orderBy('Ruangan')
                                ->pluck('Ruangan');
                        @endphp
                        <datalist id="daftar_ruangan_aset">
                            @foreach($daftarRuanganTersedia as $namaRg)
                                <option value="{{ $namaRg }}"></option>
                            @endforeach
                        </datalist>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">1</div>
                                <div class="step-title">Klasifikasi, Cabang & Ruangan</div>
                            </div>
                            <div class="grid-1">
                                <div class="form-group">
                                    <label>Pilih Kategori Master <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <select id="pilih_kategori" name="kategori_id" required onchange="filterAsetByKategori(); kalkulasiUrutanOtomatis(); updateAutoGenerate(); sinkronkanPilihanTipeAset('tambah', null, true);">
                                        <option value="">-- Pilih Kategori --</option>
                                        @foreach($kategoris as $kat)
                                        <option value="{{ $kat->id }}" data-kode="{{ $kat->kode_kategori }}">{{ $kat->nama_kategori }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Pilih Nama Aset Master <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
                                        <input type="text" id="search_pilih_aset" placeholder="Cari nama aset atau kode..." autocomplete="off" oninput="filterAsetByKategori(true)" style="flex:1;padding:7px 11px;border:1px solid #cbd5e1;border-radius:7px;font-size:12.5px;">
                                        <span id="info_search_pilih_aset" style="font-size:11px;color:var(--text-muted);white-space:nowrap;"></span>
                                    </div>
                                    <select id="pilih_aset" name="item_id" required onchange="kalkulasiUrutanOtomatis(); updateAutoGenerate(); sinkronkanPilihanTipeAset('tambah', null, true);">
                                        <option value="">-- Pilih Nama Aset --</option>
                                        @foreach($items as $item)
                                        @php
                                            $kodePrefix = $katKodeMap[$item->kategori_id] ?? '';
                                            $urutanPad = str_pad($item->urutan ?? 1, 2, '0', STR_PAD_LEFT);
                                            $labelAset = ($kodePrefix !== '' ? $kodePrefix . '.' . $urutanPad . ' - ' : '') . $item->nama_aset;
                                        @endphp
                                        <option value="{{ $item->id }}" data-kategori="{{ $item->kategori_id }}" data-serial="{{ $item->awal_serial }}" data-urutan="{{ $item->urutan ?? 1 }}">{{ $labelAset }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Pilih Cabang <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <select id="pilih_cabang" name="cabang_id" required onchange="kalkulasiUrutanOtomatis(); updateAutoGenerate()">
                                        <option value="">-- Pilih Cabang --</option>
                                        @if(isset($cabangs))
                                            @foreach($cabangs as $cabang)
                                            <option value="{{ $cabang->id }}">{{ $cabang->nama_cabang }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Ruangan / Penempatan Ruangan <span style="color: var(--primary-color); font-weight: 700; font-size: 11px;">(Pilih atau ketik ruangan; kosongkan / isi '-' jika tanpa ruangan)</span></label>
                                    <input type="text" id="input_ruangan_tambah" name="Ruangan" list="daftar_ruangan_aset" placeholder="Contoh: R. Direktur, Lt 1, Gudang, Lobby (Kosongkan jika tanpa ruangan)" autocomplete="off" oninput="sinkronkanPilihanTipeAset('tambah', null, true)">
                                </div>
                            </div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">2</div>
                                <div class="step-title">Pengaturan Format Kode</div>
                            </div>
                            <div class="grid-1">
                                <div class="form-group">
                                    <label>Tanggal Pembuatan Kode <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <input type="date" id="input_tanggal_kode" required onchange="updateAutoGenerate()">
                                    <span style="font-size: 11px; color: var(--text-muted);">Format otomatis di dalam kode: HariBulanTahun (DDMMYYYY)</span>
                                </div>
                            </div>
                            <div class="grid-2" style="margin-top: 12px;">
                                <div class="form-group"><label>Urut Kode <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label><input type="text" id="input_urut_kode" value="1" oninput="updateAutoGenerate()"></div>
                                <div class="form-group"><label>Urut Seri (Tidak digunakan)</label><input type="text" id="input_urut_seri" value="" readonly disabled placeholder="Dikosongkan" style="background:#f1f5f9;cursor:not-allowed;"></div>
                            </div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">3</div>
                                <div class="step-title">Data Pengadaan & Spesifikasi</div>
                            </div>
                            <div class="grid-2">
                                <div class="form-group"><label>Merk / Brand <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" name="merk" placeholder="Contoh: Dell, Acer"></div>
                                <div class="form-group"><label>Unit/Jumlah <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label><input type="number" id="tambah_unit" name="unit" value="1" min="1" readonly required style="background:#f1f5f9;cursor:not-allowed;"><span style="font-size: 11px; color: var(--text-muted);">Otomatis terisi 1 unit (ditotal otomatis per aset &amp; cabang setelah disimpan).</span></div>
                                <div class="form-group"><label>Tgl Pengadaan <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label><input type="date" name="tanggal_pengadaan" id="input_tanggal_pengadaan" required></div>
                                <div class="form-group"><label>Harga Beli (Rp) <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="number" name="harga_beli" placeholder="0"></div>
                            </div>
                            <div class="grid-1" style="margin-top: 12px;">
                                <div class="form-group"><label>Vendor Pengadaan <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" name="vendor_pengadaan" placeholder="Nama Supplier"></div>
                                <div class="form-group"><label>No. Berita Acara <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" name="no_berita_acara" placeholder="No Dokumen"></div>
                            </div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">4</div>
                                <div class="step-title">Operasional & Status</div>
                            </div>
                            <div class="grid-2">
                                <div class="form-group">
                                    <label>Lokasi Spesifik Saat Ini <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label>
                                    <input type="text" id="input_lokasi_tambah" name="lokasi_saat_ini" placeholder="Contoh: Meja Sudut Kiri" oninput="sinkronkanPilihanTipeAset('tambah', null, true)">
                                </div>
                                <div class="form-group"><label>Nama Penanggung Jawab <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" name="penanggung_jawab" placeholder="Nama Staff/Divisi"></div>
                            </div>
                            <div class="grid-2" style="margin-top: 12px;">
                                <div class="form-group"><label>Status Aset Umum <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <select id="tambah_status_aset" name="status_aset" required onchange="sinkronkanPilihanTipeAset('tambah')">
                                        <option value="">-- Pilih Status --</option>
                                        @foreach($statuses ?? [] as $status)
                                        <option value="{{ $status->nama_status }}">{{ $status->nama_status }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group"><label>Tipe Aset <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <select id="tambah_status_berjalan" name="status_berjalan" required>
                                        <option value="Aset Tidak Berjalan" selected>Aset Tidak Berjalan</option>
                                        <option value="Aset Tidak Terpakai">Aset Tidak Terpakai</option>
                                        <option value="Aset Berjalan">Aset Berjalan (Khusus Kendaraan Operasional)</option>
                                    </select>
                                    <span id="hint_tambah_tipe_aset" style="font-size: 11px; color: var(--text-muted);"></span>
                                </div>
                            </div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">5</div>
                                <div class="step-title">Maintenance & Lainnya</div>
                            </div>
                            <div class="grid-2">
                                <div class="form-group"><label>Status Maint. <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" name="status_maintenance" placeholder="Normal"></div>
                                <div class="form-group"><label>Nama Teknisi <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" name="teknisi" placeholder="Teknisi IT"></div>
                                <div class="form-group"><label>Servis Terakhir <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="date" name="servis_terakhir"></div>
                                <div class="form-group"><label>Servis Berikutnya <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="date" name="servis_berikutnya"></div>
                            </div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">6</div>
                                <div class="step-title">Foto Barang <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></div>
                            </div>
                            <div class="grid-1">
                                <div class="form-group">
                                    <label>Upload Foto Barang <span style="color: var(--text-muted); font-size: 11px; font-weight: 500;">— Otomatis WebP &amp; ukuran diperkecil</span></label>
                                    <input type="file" id="input_foto_barang_tambah" name="foto_barang" accept="image/jpeg,image/png,image/webp,image/gif,image/bmp" onchange="previewFotoBarangDipilih(this, 'tambah')" style="background: #fff; border: 1px dashed #cbd5e1; cursor: pointer; padding: 12px;">
                                    <small id="info_foto_barang_tambah" style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Opsional • Format JPG, PNG, WebP (Otomatis dikonversi ke WebP &amp; diperkecil ukurannya).</small>
                                    <div id="preview_wrap_foto_tambah" class="foto-preview-box" style="display: none; margin-top: 8px;">
                                        <img id="preview_img_foto_tambah" src="" alt="Preview Foto Barang" class="foto-preview-thumb" title="Klik untuk memperbesar">
                                        <div style="display: flex; flex-direction: column; gap: 6px;">
                                            <span style="font-size: 12px; font-weight: 700; color: #0f172a;">Preview Foto Barang</span>
                                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                                <button type="button" id="btn_view_preview_foto_tambah" class="btn-view-img-table">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                    <span>View Image</span>
                                                </button>
                                                <button type="button" class="btn btn-secondary" onclick="resetFotoBarangTambah()" style="padding: 6px 10px; font-size: 12px;">Batal Pilih</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="step-box" style="margin-bottom: 20px;">
                            <div class="step-header">
                                <div class="step-number">7</div>
                                <div class="step-title">Lampiran File <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></div>
                            </div>
                            <div class="grid-1">
                                <div class="form-group">
                                    <label>Upload Foto / Dokumen (Bisa lebih dari 1) <span style="color: var(--text-muted); font-size: 11px; font-weight: 500;">— Maks. 5 MB / file</span></label>
                                    <input type="file" id="input_lampiran_tambah" name="lampiran[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" onchange="validasiUkuranLampiran(this, 'info_ukuran_lampiran_tambah')" style="background: #fff; border: 1px dashed #cbd5e1; cursor: pointer; padding: 12px;">
                                    <small id="info_ukuran_lampiran_tambah" style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Format: JPG, PNG, PDF, DOC, XLS (Maksimal ukuran 5 MB per file).</small>
                                    <div style="margin-top: 6px; font-size: 12px; color: var(--primary-color); font-weight: 600;">
                                        <span style="display:inline-flex; align-items:center; gap:5px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg><span>Penanda Waktu Lampiran (Device):</span></span> <span class="label-tanggal-device">{{ date('d F Y') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="sidebar-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeSidebarTambah()">Batal</button>
                        <button type="submit" class="btn btn-primary" style="background: var(--secondary-color);">Simpan Data Aset</button>
                    </div>
                </form>
            </div>
        </div>

        <form id="form-delete-fisik" method="POST" style="display: none;">
            @csrf
            @method('DELETE')
        </form>

        <div class="modal-backdrop" id="modalDetailAset">
            <div class="modal-container">
                <div class="modal-header">
                    <h3 id="modal-title-text">Detail Informasi Aset</h3>
                    <button type="button" class="btn-close-modal" onclick="closeModalDetail()">&times;</button>
                </div>

                <form id="form-edit-fisik" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; overflow: hidden; max-height: calc(92vh - 65px);">
                    @csrf
                    @method('PUT')

                    <div id="hidden-hapus-lampiran"></div>
                    <input type="hidden" id="input_hapus_foto_barang" name="hapus_foto_barang" value="0">

                    <div class="modal-body">

                        <div id="edit-barcode-warning" style="display: none; background: #fef3c7; border: 1px solid #f59e0b; padding: 12px 16px; border-radius: 8px; font-size: 13px; color: #b45309; font-weight: 600; line-height: 1.5; margin-bottom: 5px;">
                            <span style="display:inline-flex; align-items:center; gap:6px;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg><strong>Peringatan:</strong></span> Jika Anda mengubah <strong>Kode Aset</strong>, Anda wajib melakukan pembaruan (Update QR) pada menu <strong>Barcode Aset</strong> setelah menyimpan perubahan ini agar QR Code tetap sinkron.
                        </div>

                        <div class="preview-banner" style="grid-template-columns: 1fr 1fr;">
                            <div class="form-group"><label>Kode Aset Final</label><input type="text" id="edit_kode_aset" name="kode_aset" readonly></div>
                            <div class="form-group"><label>Nomor Seri (Tidak digunakan)</label><input type="text" id="edit_nomor_seri" readonly disabled placeholder="Dikosongkan" style="background:#f1f5f9;cursor:not-allowed;"></div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">1</div>
                                <div class="step-title">Klasifikasi, Cabang & Ruangan</div>
                            </div>
                            <div class="grid-2">
                                <div class="form-group"><label>Kategori Master <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <select id="edit_kategori" name="kategori_id" required onchange="sinkronkanPilihanTipeAset('edit', null, true)">
                                        @foreach($kategoris as $kat) <option value="{{ $kat->id }}">{{ $kat->nama_kategori }}</option> @endforeach
                                    </select>
                                </div>
                                <div class="form-group"><label>Nama Aset Master <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
                                        <input type="text" id="search_edit_item" placeholder="Cari nama aset..." autocomplete="off" oninput="filterEditItemOptions()" style="flex:1;padding:7px 11px;border:1px solid #cbd5e1;border-radius:7px;font-size:12.5px;">
                                        <span id="info_search_edit_item" style="font-size:11px;color:var(--text-muted);white-space:nowrap;"></span>
                                    </div>
                                    <select id="edit_item" name="item_id" required onchange="sinkronkanPilihanTipeAset('edit', null, true)">
                                        @foreach($items as $item) <option value="{{ $item->id }}">{{ $item->nama_aset }}</option> @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Cabang <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <select id="edit_cabang" name="cabang_id" required>
                                        <option value="">-- Pilih Cabang --</option>
                                        @if(isset($cabangs))
                                            @foreach($cabangs as $cabang)
                                            <option value="{{ $cabang->id }}">{{ $cabang->nama_cabang }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Ruangan <span style="color: var(--primary-color); font-weight: 700; font-size: 11px;">(Isi ruangan atau '-' jika tanpa ruangan)</span></label>
                                    <input type="text" id="edit_ruangan" name="Ruangan" list="daftar_ruangan_aset" placeholder="Contoh: R. Direktur, Lt 1 (Isi '-' jika tanpa ruangan)" autocomplete="off" oninput="sinkronkanPilihanTipeAset('edit', null, true)">
                                </div>
                            </div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">2</div>
                                <div class="step-title">Data Pengadaan & Spesifikasi</div>
                            </div>
                            <div class="grid-3">
                                <div class="form-group"><label>Merk / Brand <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" id="edit_merk" name="merk"></div>
                                <div class="form-group"><label>Unit (Total di Cabang) <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label><input type="number" id="edit_unit" name="unit" min="1" readonly required style="background:#f1f5f9;cursor:not-allowed;"><span style="font-size: 11px; color: var(--text-muted);">Otomatis menghitung total aset &amp; kategori ini di cabang terpilih saat disimpan.</span></div>
                                <div class="form-group"><label>Tgl Pengadaan <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label><input type="date" id="edit_tgl_pengadaan" name="tanggal_pengadaan" required></div>
                                <div class="form-group"><label>Harga Beli (Rp) <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="number" id="edit_harga_beli" name="harga_beli"></div>
                                <div class="form-group"><label>Vendor Pengadaan <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" id="edit_vendor" name="vendor_pengadaan"></div>
                                <div class="form-group"><label>No. Berita Acara <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" id="edit_no_ba" name="no_berita_acara"></div>
                            </div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">3</div>
                                <div class="step-title">Operasional & Status</div>
                            </div>
                            <div class="grid-2">
                                <div class="form-group"><label>Lokasi Spesifik Saat Ini <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" id="edit_lokasi_spesifik" name="lokasi_saat_ini" oninput="sinkronkanPilihanTipeAset('edit', null, true)"></div>
                                <div class="form-group"><label>Penanggung Jawab <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" id="edit_pj" name="penanggung_jawab"></div>
                                <div class="form-group"><label>Status Aset Umum <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <select id="edit_status_aset" name="status_aset" required onchange="sinkronkanPilihanTipeAset('edit')">
                                        @foreach($statuses ?? [] as $status) <option value="{{ $status->nama_status }}">{{ $status->nama_status }}</option> @endforeach
                                    </select>
                                </div>
                                <div class="form-group"><label>Tipe Aset <span style="color: var(--danger-color); font-weight: bold; font-size: 14px;">*</span></label>
                                    <select id="edit_status_berjalan" name="status_berjalan" required>
                                        <option value="Aset Tidak Berjalan">Aset Tidak Berjalan</option>
                                        <option value="Aset Tidak Terpakai">Aset Tidak Terpakai</option>
                                        <option value="Aset Berjalan">Aset Berjalan (Khusus Kendaraan Operasional)</option>
                                    </select>
                                    <span id="hint_edit_tipe_aset" style="font-size: 11px; color: var(--text-muted);"></span>
                                </div>
                            </div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">4</div>
                                <div class="step-title">Maintenance & Mutasi</div>
                            </div>
                            <div class="grid-3">
                                <div class="form-group"><label>Status Maint. <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" id="edit_status_maintenance" name="status_maintenance"></div>
                                <div class="form-group"><label>Nama Teknisi <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" id="edit_teknisi" name="teknisi"></div>
                                <div class="form-group"><label>Biaya Servis (Rp) <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="number" id="edit_biaya_servis" name="biaya_servis"></div>
                                <div class="form-group"><label>Servis Terakhir <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="date" id="edit_servis_terakhir" name="servis_terakhir"></div>
                                <div class="form-group"><label>Servis Berikutnya <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="date" id="edit_servis_berikutnya" name="servis_berikutnya"></div>
                                <div class="form-group"><label>Riwayat Mutasi <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" id="edit_riwayat_mutasi" name="riwayat_mutasi"></div>
                                <div class="form-group"><label>Tgl Mutasi <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="date" id="edit_tgl_mutasi" name="tanggal_mutasi"></div>
                                <div class="form-group"><label>Status Peleburan <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="text" id="edit_status_peleburan" name="status_peleburan"></div>
                                <div class="form-group"><label>Tgl Peleburan <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="date" id="edit_tgl_peleburan" name="tanggal_peleburan"></div>
                                <div class="form-group"><label>Nilai Jual (Rp) <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></label><input type="number" id="edit_nilai_jual" name="nilai_jual"></div>
                            </div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">5</div>
                                <div class="step-title">Foto Barang <span style="color: var(--text-muted); font-size: 11px;">(Opsional)</span></div>
                            </div>
                            <div class="grid-1">
                                <div class="form-group">
                                    <div id="foto_barang_terpasang" style="display: flex; flex-wrap: wrap; gap: 12px; padding: 12px; background: #e2e8f0; border-radius: 8px; min-height: 40px; align-items: center;"></div>
                                </div>
                                <div class="form-group" id="upload-foto-barang-section" style="margin-top: 10px; display: none;">
                                    <label>Unggah / Ganti Foto Barang <span style="color: var(--text-muted); font-size: 11px;">(Opsional — Otomatis WebP &amp; ukuran diperkecil)</span></label>
                                    <input type="file" id="input_foto_barang_edit" name="foto_barang" accept="image/jpeg,image/png,image/webp,image/gif,image/bmp" onchange="previewFotoBarangDipilih(this, 'edit')" style="background: #fff; border: 1px dashed #cbd5e1; cursor: pointer; padding: 12px;">
                                    <small id="info_foto_barang_edit" style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Opsional • Pilih foto baru untuk mengganti foto lama (Otomatis jadi WebP &amp; ukuran diperkecil).</small>
                                    <div id="preview_wrap_foto_edit" class="foto-preview-box" style="display: none; margin-top: 8px;">
                                        <img id="preview_img_foto_edit" src="" alt="Preview Foto Baru" class="foto-preview-thumb" title="Klik untuk memperbesar">
                                        <div style="display: flex; flex-direction: column; gap: 6px;">
                                            <span style="font-size: 12px; font-weight: 700; color: #0f172a;">Foto Barang Baru (Siap Disimpan)</span>
                                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                                <button type="button" id="btn_view_preview_foto_edit" class="btn-view-img-table">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                    <span>View Image</span>
                                                </button>
                                                <button type="button" class="btn btn-secondary" onclick="resetFotoBarangEditInput()" style="padding: 6px 10px; font-size: 12px;">Batal Pilih</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="step-box">
                            <div class="step-header">
                                <div class="step-number">6</div>
                                <div class="step-title">Daftar Lampiran Tersimpan</div>
                            </div>
                            <div class="grid-1">
                                <div class="form-group">
                                    <div id="daftar_lampiran_terpasang" style="display: flex; flex-wrap: wrap; gap: 12px; padding: 12px; background: #e2e8f0; border-radius: 8px; min-height: 40px;">

                                    </div>
                                </div>

                                <div class="form-group" id="upload-baru-section" style="margin-top: 10px; display: none;">
                                    <label>Tambahkan File Baru <span style="color: var(--text-muted); font-size: 11px;">(Opsional — Maks. 5 MB / file)</span></label>
                                    <input type="file" id="input_lampiran_edit" name="lampiran[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx" onchange="validasiUkuranLampiran(this, 'info_ukuran_lampiran_edit')" style="background: #fff; border: 1px dashed #cbd5e1; cursor: pointer; padding: 12px;">
                                    <small id="info_ukuran_lampiran_edit" style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Format: JPG, PNG, PDF, DOC, XLS (Maksimal ukuran 5 MB per file).</small>
                                    <div style="margin-top: 6px; font-size: 12px; color: var(--primary-color); font-weight: 600;">
                                        <span style="display:inline-flex; align-items:center; gap:5px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg><span>Penanda Waktu Lampiran (Device):</span></span> <span class="label-tanggal-device">{{ date('d F Y') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer" id="footer-view-mode">
                        <div>
                            <button type="button" class="btn btn-danger" onclick="submitHapusAset()">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                Hapus Aset
                            </button>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <button type="button" class="btn btn-secondary" onclick="closeModalDetail()">Tutup</button>
                            <button type="button" class="btn btn-primary" onclick="enableEditMode()">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:5px;"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                Edit Data Aset
                            </button>
                        </div>
                    </div>

                    <div class="modal-footer" id="footer-edit-mode" style="display: none;">
                        <div>
                            <button type="button" class="btn btn-danger" onclick="submitHapusAset()">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                Hapus Aset
                            </button>
                        </div>
                        <div style="display: flex; gap: 10px;">
                            <button type="button" class="btn btn-secondary" onclick="cancelEditMode()">Batal Edit</button>
                            <button type="submit" class="btn btn-primary" style="background: var(--secondary-color);">Simpan Perubahan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- [KUIZ-IMPORT] FRONTEND: Modal Import Excel/CSV (dibuka lewat tombol onclick="openModalImport()") --}}
        <div class="modal-backdrop" id="modalImportExcel">
            <div class="modal-container" style="max-width: 540px;">
                <div class="modal-header">
                    <h3>Import Data Aset (Global / Multi-Cabang)</h3>
                    <button type="button" class="btn-close-modal" onclick="closeModalImport()">&times;</button>
                </div>

                {{-- [KUIZ-IMPORT] FRONTEND FORM: Wajib method="POST", enctype="multipart/form-data" (agar file biner terkirim), dan @csrf (token anti-CSRF Laravel) --}}
                <form action="{{ route('aset.import') }}" method="POST" enctype="multipart/form-data" onsubmit="const b=this.querySelector('button[type=submit]');if(b){b.innerHTML='<span class=\'spinner-sm\'></span> Memproses...';b.style.opacity='0.7';}">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Unggah File Excel / CSV (.xlsx, .xls, .csv)</label>
                            {{-- [KUIZ-IMPORT] Input file name="file_excel" (harus sama dengan key validasi di ItemController::importExcel) & accept filter browser --}}
                            <input type="file" name="file_excel" accept=".xlsx, .xls, .csv" required style="border: 1px dashed #cbd5e1; padding: 22px 15px; cursor: pointer; text-align: center;">
                            <small style="color: var(--text-muted); font-size: 11px; margin-top: 6px;">Mendukung impor banyak cabang sekaligus dalam 1 file lewat kolom <b>Cabang</b>, atau per sheet Excel berawalan <code>Inventaris</code> (mis. <code>Inventaris DMK (Juanda)</code>).</small>
                        </div>

                        <div style="margin-top: 14px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                            <div style="font-size: 12px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">Template & Panduan Format Import</div>
                            <div style="font-size: 11px; color: #475569; line-height: 1.5; margin-bottom: 10px;">
                                Belum tahu format kolomnya? Unduh template resmi di bawah ini (sudah berisi contoh pengisian lintas cabang & panduan lengkap):
                            </div>
                            {{-- [KUIZ-IMPORT] FRONTEND: Tombol unduh template .xlsx dan .csv memanggil route('aset.import.template') -> ItemController@downloadTemplateImport --}}
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <a href="{{ route('aset.import.template', ['format' => 'xlsx']) }}" download class="btn" style="flex: 1; min-width: 175px; background: #059669; color: #ffffff; border: none; padding: 8px 12px; font-size: 12px; justify-content: center; text-decoration: none;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                    <span>Template Excel (.xlsx)</span>
                                </a>
                                <a href="{{ route('aset.import.template', ['format' => 'csv']) }}" download class="btn" style="flex: 1; min-width: 175px; background: #1a4f91; color: #ffffff; border: none; padding: 8px 12px; font-size: 12px; justify-content: center; text-decoration: none;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                    <span>Template CSV (.csv)</span>
                                </a>
                            </div>
                            <ul style="margin: 10px 0 0 16px; padding: 0; font-size: 11px; color: #475569; line-height: 1.55;">
                                <li>Kolom wajib: <b>Kode Aset</b>, <b>Nama Aset</b>, <b>Cabang</b>, <b>Harga</b>, <b>Unit</b>, <b>Tgl Pengadaan</b>, <b>Ruangan</b>, dan status (<b>Baik</b>/<b>Ringan</b>/<b>Sedang</b>/<b>Berat</b>).</li>
                                <li>Kategori resmi Data Aset: <b>A</b>=Tanah dan Bangunan, <b>B</b>=Furniture, <b>C</b>=Elektronik, <b>D</b>=Kendaraan Operasional, <b>F</b>=Alat Logistik (otomatis menyesuaikan kolom <b>Kategori</b> pada file).</li>
                                <li>Pada file Excel multi-sheet, judul sheet wajib diawali <code>Inventaris</code> (mis. <code>Inventaris DMK</code> atau <code>Inventaris DMK (Juanda)</code>).</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModalImport()">Batal</button>
                        <button type="submit" class="btn btn-primary" style="background: var(--secondary-color);">Mulai Import</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card-box">
            @include('layouts.data_aset_total_harga')
            <form action="{{ url()->current() }}" method="GET" class="aset-toolbar" style="margin-bottom: 15px;">
                <div class="aset-search-wrap" style="display: flex; gap: 10px; align-items: center;">
                    <div style="position: relative; flex: 1; min-width: 300px;">
                        <svg class="aset-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>

                        <input type="text" name="search" value="{{ request('search') }}" id="searchAset" placeholder="Cari kode, nama, cabang, merk, lokasi..." autocomplete="off">
                    </div>

                    <button type="submit" class="btn btn-primary" style="padding: 9px 18px;">Cari Data</button>

                    @if(request('search') || (request('filter_tipe') && request('filter_tipe') != 'Semua') || request('sort') === 'terlama' || request()->anyFilled(['filter_cabang', 'filter_tahun', 'filter_bulan']))
                        <a href="{{ url()->current() }}" class="btn btn-danger" style="text-decoration: none; padding: 9px 18px;">Reset</a>
                    @endif
                </div>

                <div style="display: flex; align-items: center; gap: 10px;">
                    <label for="filterStatusBerjalan" style="font-size: 13px; font-weight: 600; color: var(--text-muted);">Filter Tipe Aset:</label>

                    <select name="filter_tipe" id="filterStatusBerjalan" onchange="this.form.submit()" style="padding: 6px 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 13px; outline: none; cursor: pointer;">
                        <option value="Semua" {{ request('filter_tipe') == 'Semua' ? 'selected' : '' }}>Tampilkan Semua</option>
                        <option value="Aset Berjalan" {{ request('filter_tipe') == 'Aset Berjalan' ? 'selected' : '' }}>Aset Berjalan</option>
                        <option value="Aset Tidak Berjalan" {{ request('filter_tipe') == 'Aset Tidak Berjalan' ? 'selected' : '' }}>Aset Tidak Berjalan</option>
                        <option value="Aset Tidak Terpakai" {{ in_array(strtolower((string) request('filter_tipe')), ['aset tidak terpakai', 'aset tidak dipakai'], true) ? 'selected' : '' }}>Aset Tidak Terpakai</option>
                        <option value="Tidak Ada" {{ request('filter_tipe') == 'Tidak Ada' ? 'selected' : '' }}>Tidak Ada</option>
                    </select>
                </div>

                @include('layouts.data_aset_filter_periode')

                <div style="display: flex; align-items: center; gap: 10px;">
                    <label for="sortAset" style="font-size: 13px; font-weight: 600; color: var(--text-muted);">Urutkan:</label>

                    <select name="sort" id="sortAset" onchange="this.form.submit()" style="padding: 6px 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 13px; outline: none; cursor: pointer;">
                        <option value="terbaru" {{ request('sort') !== 'terlama' ? 'selected' : '' }}>Data Terbaru Ditambah</option>
                        <option value="terlama" {{ request('sort') === 'terlama' ? 'selected' : '' }}>Data Terlama Ditambah</option>
                    </select>
                </div>
            </form>
            <div id="searchChips" class="aset-chips"></div>
            <div id="searchInfo" class="aset-info"></div>
            <div id="info-pilih-semua-aset" style="display:none; margin-top: 10px; padding: 10px 14px; border-radius: 10px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; font-size: 13px; font-weight: 600; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;"></div>
            <div class="table-container" style="margin-top: 15px;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="col-checkbox-hapus" style="width: 44px; text-align: center; position: sticky; left: 0; z-index: 21; background: #f8fafc;">
                                <input type="checkbox" id="checkAllAset" class="aset-checkbox" title="Pilih semua aset (seluruh halaman)" onchange="togglePilihSemuaAset(this)">
                            </th>

                            <th>KODE ASET</th>
                            <th>NAMA ASET</th>
                            <th>HARGA</th>
                            <th>KATEGORI</th>
                            <th>CABANG</th>
                            <th>RUANGAN</th>
                            <th>MERK</th>
                            <th>NOMOR SERI</th>
                            <th>UNIT</th>
                            <th>TGL PENGADAAN</th>
                            <th>LOKASI SPESIFIK SAAT INI</th>
                            <th>PENANGGUNG JAWAB</th>
                            <th>STATUS ASET</th>
                            <th>TIPE ASET</th>
                            <th>STATUS MAINT.</th>
                            <th>TEKNISI</th>
                            <th>BIAYA SERVIS</th>
                            <th>SERVIS TERAKHIR</th>
                            <th>SERVIS BERIKUTNYA</th>
                            <th>RIWAYAT MUTASI</th>
                            <th>TGL MUTASI</th>
                            <th>STATUS PELEBURAN</th>
                            <th>TGL PELEBURAN</th>
                            <th>METODE PELEBURAN</th>
                            <th>NILAI JUAL</th>
                            <th>NO. BERITA ACARA</th>
                            <th>VENDOR PENGADAAN</th>
                            <th class="aksi-col" style="text-align: center;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($detailAsets ?? [] as $detail)
                        @php
                            $warnaBg = '#f59e0b';
                            if(isset($statuses)) {
                                $match = $statuses->where('nama_status', $detail->status_aset)->first();
                                if($match && !empty($match->warna_status)) $warnaBg = $match->warna_status;
                            }

                            $hex = ltrim($warnaBg, '#');
                            $rowBg = 'rgba(245, 158, 11, 0.08)';
                            if (strlen($hex) == 6) {
                                $r = hexdec(substr($hex, 0, 2)); $g = hexdec(substr($hex, 2, 2)); $b = hexdec(substr($hex, 4, 2));
                                $rowBg = "rgba($r, $g, $b, 0.08)";
                            } elseif (strlen($hex) == 3) {
                                $r = hexdec(str_repeat(substr($hex, 0, 1), 2)); $g = hexdec(str_repeat(substr($hex, 1, 1), 2)); $b = hexdec(str_repeat(substr($hex, 2, 1), 2));
                                $rowBg = "rgba($r, $g, $b, 0.08)";
                            }
                        @endphp
                        <tr id="baris-aset-{{ $detail->aset_id ?? $detail->id }}" data-bg="{{ $rowBg }}">
                            <td class="col-checkbox-hapus" style="text-align: center; position: sticky; left: 0; background: inherit; z-index: 2;" onclick="event.stopPropagation();">
                                <input type="checkbox" class="aset-checkbox check-item-aset" name="aset_ids[]" value="{{ $detail->aset_id ?? $detail->id }}" data-kode="{{ $detail->kode_aset ?? '-' }}" onchange="perbaruiStatusChecklistAset()">
                            </td>
                            <td style="font-weight: 700; color: var(--primary-color);">
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span>{{ $detail->kode_aset ?? '-' }}</span>

                                    @if(!empty($detail->servis_berikutnya) && $detail->servis_berikutnya !== '-')
                                        @php
                                            $tglServisKode = \Carbon\Carbon::parse($detail->servis_berikutnya)->startOfDay();
                                            $hariIniKode = \Carbon\Carbon::now()->startOfDay();
                                            $selisihKode = $hariIniKode->diffInDays($tglServisKode, false);
                                        @endphp

                                        @if($selisihKode <= 30 && $selisihKode > 7)
                                            <div class="click-tooltip-container" tabindex="0">
                                                <div style="background: #f59e0b; color: #fff; width: 18px; height: 18px; display: inline-flex; justify-content: center; align-items: center; border-radius: 50%; font-size: 11px; font-weight: 900; box-shadow: 0 0 6px rgba(245,158,11,0.6);">!</div>
                                                <span class="click-tooltip-text">Waktu servis: {{ $selisihKode }} hari lagi</span>
                                            </div>
                                        @elseif($selisihKode <= 7 && $selisihKode >= 0)
                                            <div class="click-tooltip-container" tabindex="0">
                                                <div style="background: #ef4444; color: #fff; width: 18px; height: 18px; display: inline-flex; justify-content: center; align-items: center; border-radius: 50%; font-size: 11px; font-weight: 900; box-shadow: 0 0 6px rgba(239,68,68,0.6);">!</div>
                                                <span class="click-tooltip-text">Mendesak: Servis {{ $selisihKode }} hari lagi!</span>
                                            </div>
                                        @elseif($selisihKode < 0)
                                            <div class="click-tooltip-container" tabindex="0">
                                                <div style="background: #ef4444; color: #fff; width: 18px; height: 18px; display: inline-flex; justify-content: center; align-items: center; border-radius: 50%; font-size: 11px; font-weight: 900; box-shadow: 0 0 6px rgba(239,68,68,0.6);">!</div>
                                                <span class="click-tooltip-text">Terlewat {{ abs($selisihKode) }} hari!</span>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            <td>{{ $detail->item->nama_aset ?? '-' }}</td>
                            <td style="font-weight: 700; white-space: nowrap;">{{ $detail->harga_beli ? 'Rp ' . number_format($detail->harga_beli, 0, ',', '.') : '-' }}</td>
                            <td>{{ $detail->kategori->nama_kategori ?? '-' }}</td>
                            <td style="font-weight: 600; color: #1e293b;">{{ $detail->cabang->nama_cabang ?? '-' }}</td>

                            <td style="color: #475569;">{{ $detail->Ruangan ?? '-' }}</td>

                            <td>{{ $detail->merk ?? '-' }}</td>
                            <td>{{ $detail->nomor_seri ?? '-' }}</td>
                            <td>{{ $detail->unit ?? '-' }}</td>
                            <td>{{ $detail->tanggal_pengadaan ?? '-' }}</td>

                            <td>{{ $detail->lokasi_saat_ini ?? '-' }}</td>

                            <td>{{ $detail->penanggung_jawab ?? '-' }}</td>
                            <td>
                                <span class="badge" data-bg="{{ $warnaBg }}" style="color: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">{{ $detail->status_aset ?? 'N/A' }}</span>
                            </td>
                            <td>
                                <span class="status-berjalan-label badge" style="background-color: rgba(0,0,0,0.05); color: #1e293b; border: 1px solid rgba(0,0,0,0.1);">{{ $detail->status_berjalan ?? 'Tidak Ada' }}</span>
                            </td>
                            <td>{{ $detail->status_maintenance ?? '-' }}</td>
                            <td>{{ $detail->teknisi ?? '-' }}</td>
                            <td>{{ $detail->biaya_servis ? 'Rp ' . number_format($detail->biaya_servis, 0, ',', '.') : '-' }}</td>
                            <td>{{ $detail->servis_terakhir ?? '-' }}</td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span>{{ $detail->servis_berikutnya ?? '-' }}</span>

                                    @if(!empty($detail->servis_berikutnya) && $detail->servis_berikutnya !== '-')
                                        @php
                                            $tglServis = \Carbon\Carbon::parse($detail->servis_berikutnya)->startOfDay();
                                            $hariIni = \Carbon\Carbon::now()->startOfDay();
                                            $selisih = $hariIni->diffInDays($tglServis, false);
                                        @endphp

                                        @if($selisih <= 30 && $selisih > 7)
                                            <div class="click-tooltip-container" tabindex="0">
                                                <div style="background: #f59e0b; color: #fff; width: 18px; height: 18px; display: inline-flex; justify-content: center; align-items: center; border-radius: 50%; font-size: 11px; font-weight: 900; box-shadow: 0 0 6px rgba(245,158,11,0.6);">!</div>
                                                <span class="click-tooltip-text">Waktu servis: {{ $selisih }} hari lagi</span>
                                            </div>
                                        @elseif($selisih <= 7 && $selisih >= 0)
                                            <div class="click-tooltip-container" tabindex="0">
                                                <div style="background: #ef4444; color: #fff; width: 18px; height: 18px; display: inline-flex; justify-content: center; align-items: center; border-radius: 50%; font-size: 11px; font-weight: 900; box-shadow: 0 0 6px rgba(239,68,68,0.6);">!</div>
                                                <span class="click-tooltip-text">Mendesak: Servis {{ $selisih }} hari lagi!</span>
                                            </div>
                                        @elseif($selisih < 0)
                                            <div class="click-tooltip-container" tabindex="0">
                                                <div style="background: #ef4444; color: #fff; width: 18px; height: 18px; display: inline-flex; justify-content: center; align-items: center; border-radius: 50%; font-size: 11px; font-weight: 900; box-shadow: 0 0 6px rgba(239,68,68,0.6);">!</div>
                                                <span class="click-tooltip-text">Terlewat {{ abs($selisih) }} hari!</span>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </td>
                            <td>{{ $detail->riwayat_mutasi ?? '-' }}</td>
                            <td>{{ $detail->tanggal_mutasi ?? '-' }}</td>
                            <td>{{ $detail->status_peleburan ?? '-' }}</td>
                            <td>{{ $detail->tanggal_peleburan ?? '-' }}</td>
                            <td>{{ $detail->metode_peleburan ?? '-' }}</td>
                            <td>{{ $detail->nilai_jual ? 'Rp ' . number_format($detail->nilai_jual, 0, ',', '.') : '-' }}</td>
                            <td>{{ $detail->no_berita_acara ?? '-' }}</td>
                            <td>{{ $detail->vendor_pengadaan ?? '-' }}</td>
                            <td style="text-align: center; position: sticky; right: 0; background: inherit; z-index: 1;">
                                <div style="display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                                    <button type="button"
                                            class="btn-view-img-table"
                                            data-foto="{{ $detail->foto_barang ?? '' }}"
                                            data-nama="{{ $detail->item->nama_aset ?? 'Foto Barang' }}"
                                            data-kode="{{ $detail->kode_aset ?? '-' }}"
                                            @if(!empty($detail->foto_barang))
                                                onclick="bukaPopupFotoDariTombol(this)"
                                                title="Lihat foto barang"
                                            @else
                                                disabled
                                                title="Belum ada foto barang"
                                            @endif>
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                        <span>View Image</span>
                                    </button>
                                    <button type="button" class="btn" style="background: var(--primary-color); color: #fff; padding: 6px 12px; font-size: 12px; border-radius: 6px;" data-detail="{{ json_encode($detail) }}" onclick="openModalDetail(JSON.parse(this.getAttribute('data-detail')))">
                                        Lihat Detail
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr id="row-empty-table"><td colspan="29" style="text-align: center; color: var(--text-muted); padding: 25px;">Belum ada data fisik aset.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="custom-pagination-wrap" style="margin-top: 15px;">
                {{ $detailAsets->links() }}
            </div>
        </div>
    </main>

    <script>
        let TOTAL_ASET_GLOBAL = parseInt(document.getElementById('json-total-aset').value) || 0;
        let DATA_SERI_ITEM = JSON.parse(document.getElementById('json-seri-item').value || '{}');
        let URUTAN_CABANG = JSON.parse(document.getElementById('json-urutan-cabang').value || '{}');

        let currentAsetData = null;

        function normalisasiNilaiTipeAset(val) {
            const lower = String(val || '').trim().toLowerCase();
            if (lower === 'aset berjalan') return 'Aset Berjalan';
            if (lower === 'aset tidak berjalan') return 'Aset Tidak Berjalan';
            if (lower === 'aset tidak dipakai' || lower === 'aset tidak terpakai') return 'Aset Tidak Terpakai';
            return '';
        }

        function sinkronkanPilihanTipeAset(mode, nilaiPreferensi = null, forceAuto = false) {
            const katEl = document.getElementById(mode === 'edit' ? 'edit_kategori' : 'pilih_kategori');
            const itemEl = document.getElementById(mode === 'edit' ? 'edit_item' : 'pilih_aset');
            const ruanganEl = document.getElementById(mode === 'edit' ? 'edit_ruangan' : 'input_ruangan_tambah');
            const lokasiEl = document.getElementById(mode === 'edit' ? 'edit_lokasi_spesifik' : 'input_lokasi_tambah');
            const tipeEl = document.getElementById(mode === 'edit' ? 'edit_status_berjalan' : 'tambah_status_berjalan');
            const hintEl = document.getElementById(mode === 'edit' ? 'hint_edit_tipe_aset' : 'hint_tambah_tipe_aset');
            if (!tipeEl) return;

            let selectedKatText = (katEl && katEl.selectedIndex >= 0 && katEl.options[katEl.selectedIndex] && katEl.value !== '')
                ? String(katEl.options[katEl.selectedIndex].text || '')
                : '';
            const selectedItemOpt = (itemEl && itemEl.selectedIndex >= 0 && itemEl.options[itemEl.selectedIndex])
                ? itemEl.options[itemEl.selectedIndex]
                : null;
            if (!selectedKatText && selectedItemOpt && katEl) {
                const itemKatId = selectedItemOpt.getAttribute('data-kategori') || '';
                if (itemKatId) {
                    const matchOpt = Array.from(katEl.options).find(function (o) { return String(o.value) === String(itemKatId); });
                    if (matchOpt) selectedKatText = String(matchOpt.text || '');
                }
            }
            const selectedOptText = selectedItemOpt ? String(selectedItemOpt.text || '') : '';
            const isKendaraanOperasional = selectedKatText !== ''
                ? selectedKatText.toLowerCase().includes('kendaraan')
                : /\b(mobil|motor|truck|truk|bus|kendaraan)\b/i.test(selectedOptText);
            const ruanganLower = String(ruanganEl ? ruanganEl.value : '').trim().toLowerCase();
            const lokasiLower = String(lokasiEl ? lokasiEl.value : '').trim().toLowerCase();
            const isGudang = ruanganLower.includes('gudang') || lokasiLower.includes('gudang');

            const allowed = isKendaraanOperasional
                ? ['Aset Berjalan', 'Aset Tidak Berjalan', 'Aset Tidak Terpakai']
                : ['Aset Tidak Berjalan', 'Aset Tidak Terpakai'];

            const autoVal = isGudang
                ? 'Aset Tidak Terpakai'
                : (isKendaraanOperasional ? 'Aset Berjalan' : 'Aset Tidak Berjalan');

            const pesanHint = isGudang
                ? 'Lokasi Gudang: otomatis disarankan Aset Tidak Terpakai.'
                : (isKendaraanOperasional
                    ? 'Kategori Kendaraan Operasional dapat menggunakan Aset Berjalan, Aset Tidak Berjalan, atau Aset Tidak Terpakai.'
                    : 'Selain Kendaraan Operasional hanya menggunakan Aset Tidak Berjalan, atau Aset Tidak Terpakai jika di Gudang.');

            Array.from(tipeEl.options).forEach(opt => {
                const cocok = allowed.includes(opt.value);
                opt.disabled = !cocok;
                opt.hidden = !cocok;
            });

            if (forceAuto) {
                tipeEl.value = autoVal;
            } else {
                const kandidat = normalisasiNilaiTipeAset(nilaiPreferensi !== null ? nilaiPreferensi : tipeEl.value);
                tipeEl.value = allowed.includes(kandidat) ? kandidat : autoVal;
            }

            if (hintEl) {
                hintEl.textContent = pesanHint;
            }
        }

        function openSidebarTambah() {
            const inputTambahLamp = document.getElementById('input_lampiran_tambah');
            if (inputTambahLamp) {
                inputTambahLamp.value = '';
                validasiUkuranLampiran(inputTambahLamp, 'info_ukuran_lampiran_tambah', true);
            }
            if (typeof resetFotoBarangTambah === 'function') {
                resetFotoBarangTambah();
            }
            const searchTambah = document.getElementById('search_pilih_aset');
            if (searchTambah) searchTambah.value = '';
            if (typeof filterAsetByKategori === 'function') filterAsetByKategori(false);
            document.getElementById('sidebarTambahAset').classList.add('show');
            kalkulasiUrutanOtomatis();
            updateAutoGenerate();
            sinkronkanPilihanTipeAset('tambah', null, true);
        }

        function closeSidebarTambah() {
            document.getElementById('sidebarTambahAset').classList.remove('show');
        }

        function setSelectDenganCadangan(selectId, nilai, teks) {
            const sel = document.getElementById(selectId);
            if (!sel) return;
            sel.querySelectorAll('option[data-sementara]').forEach(o => o.remove());
            if (nilai === null || nilai === undefined || nilai === '') { sel.value = ''; return; }
            const ada = Array.from(sel.options).some(o => String(o.value) === String(nilai));
            if (!ada) {
                const opt = document.createElement('option');
                opt.value = nilai;
                opt.textContent = teks || ('(ID ' + nilai + ' tidak ditemukan)');
                opt.setAttribute('data-sementara', '1');
                sel.appendChild(opt);
            }
            sel.value = nilai;
        }

        function openModalDetail(data) {
            currentAsetData = data;
            let id = data.aset_id || data.id;

            document.getElementById('form-edit-fisik').action = `{{ url('/masteradmin/data-aset') }}/${id}`;
document.getElementById('form-delete-fisik').action = `{{ url('/masteradmin/data-aset') }}/${id}`;

            const searchEdit = document.getElementById('search_edit_item');
            if (searchEdit) searchEdit.value = '';
            if (typeof filterEditItemOptions === 'function') filterEditItemOptions(data.item_id);

            document.getElementById('edit_kode_aset').value = data.kode_aset || '';
            document.getElementById('edit_nomor_seri').value = '';
            setSelectDenganCadangan('edit_kategori', data.kategori_id, data.kategori && data.kategori.nama_kategori);
            setSelectDenganCadangan('edit_item', data.item_id, data.item && data.item.nama_aset);
            setSelectDenganCadangan('edit_cabang', data.cabang_id, data.cabang && data.cabang.nama_cabang);
            document.getElementById('edit_ruangan').value = data.Ruangan || '';
            document.getElementById('edit_lokasi_spesifik').value = data.lokasi_saat_ini || '';
            setSelectDenganCadangan('edit_status_aset', data.status_aset || 'Baik', data.status_aset);
            sinkronkanPilihanTipeAset('edit', data.status_berjalan, false);
            document.getElementById('edit_merk').value = data.merk || '';
            document.getElementById('edit_unit').value = data.unit || 1;
            document.getElementById('edit_tgl_pengadaan').value = data.tanggal_pengadaan || '';
            document.getElementById('edit_harga_beli').value = data.harga_beli || '';
            document.getElementById('edit_vendor').value = data.vendor_pengadaan || '';
            document.getElementById('edit_no_ba').value = data.no_berita_acara || '';
            document.getElementById('edit_lokasi_spesifik').value = data.lokasi_saat_ini || '';
            document.getElementById('edit_pj').value = data.penanggung_jawab || '';
            document.getElementById('edit_status_maintenance').value = data.status_maintenance || '';
            document.getElementById('edit_teknisi').value = data.teknisi || '';
            document.getElementById('edit_biaya_servis').value = data.biaya_servis || '';
            document.getElementById('edit_servis_terakhir').value = data.servis_terakhir || '';
            document.getElementById('edit_servis_berikutnya').value = data.servis_berikutnya || '';
            document.getElementById('edit_riwayat_mutasi').value = data.riwayat_mutasi || '';
            document.getElementById('edit_tgl_mutasi').value = data.tanggal_mutasi || '';
            document.getElementById('edit_status_peleburan').value = data.status_peleburan || '';
            document.getElementById('edit_tgl_peleburan').value = data.tanggal_peleburan || '';
            document.getElementById('edit_nilai_jual').value = data.nilai_jual || '';

            let kotakLampiran = document.getElementById('daftar_lampiran_terpasang');
            kotakLampiran.innerHTML = '';
            document.getElementById('hidden-hapus-lampiran').innerHTML = '';
            window.daftarHapusLampiranSementara = [];
            const inputEditLamp = document.getElementById('input_lampiran_edit');
            if (inputEditLamp) {
                inputEditLamp.value = '';
                validasiUkuranLampiran(inputEditLamp, 'info_ukuran_lampiran_edit', true);
            }

            if (data.lampiran && data.lampiran !== "null" && data.lampiran !== "") {
                let files = [];
                try { files = typeof data.lampiran === 'string' ? JSON.parse(data.lampiran) : data.lampiran; } catch(e) { files = []; }

                if(Array.isArray(files) && files.length > 0) {
                    let fallbackDateStr = ambilTanggalDeviceIndo();
                    if (data.updated_at || data.created_at) {
                        let dFallback = new Date(data.updated_at || data.created_at);
                        if (!isNaN(dFallback.getTime())) {
                            fallbackDateStr = dFallback.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                        }
                    }

                    files.forEach(function(filePath, index) {
                        let cleanPath = String(filePath || '');
                        let filename = cleanPath.split('/').pop();
                        let ext = filename.split('.').pop().toLowerCase();
                        let isImage = ['jpg', 'jpeg', 'png', 'webp'].includes(ext);

                        let metaFile = (window.DATA_META_LAMPIRAN && window.DATA_META_LAMPIRAN[filename]) ? window.DATA_META_LAMPIRAN[filename] : null;
                        let tglUpload = (metaFile && metaFile.tgl) ? metaFile.tgl : fallbackDateStr;
                        let ukuranFile = (metaFile && metaFile.size) ? metaFile.size : 'Memuat...';

                        let matchTs = filename.match(/^(\d{10})[_\-]/);
                        if ((!metaFile || !metaFile.tgl) && matchTs) {
                            let dTs = new Date(parseInt(matchTs[1], 10) * 1000);
                            if (!isNaN(dTs.getTime())) {
                                tglUpload = dTs.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                            }
                        }

                        let previewElement = isImage
                            ? `<img src="{{ url('/masteradmin/view-lampiran') }}/${encodeURIComponent(filename)}" style="width: 100%; height: 75px; object-fit: cover; border-radius: 6px; margin-bottom: 6px; border: 1px solid #e2e8f0;">`
                            : `<div style="width: 100%; height: 75px; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 6px; display: flex; align-items: center; justify-content: center; margin-bottom: 6px; font-weight: 800; color: #64748b; font-size: 16px;">${ext.toUpperCase()}</div>`;

                        let elementId = `lampiran-card-${index}`;
                        let safePath = cleanPath.replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                        let safeName = filename.replace(/\\/g, '\\\\').replace(/'/g, "\\'");

                        kotakLampiran.innerHTML += `
                            <div id="${elementId}" class="kartu-lampiran-item" style="background: #fff; border: 1px solid #cbd5e1; padding: 8px; border-radius: 8px; width: 156px; display: flex; flex-direction: column; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.02); position: relative;">
                                <button type="button" class="btn-hapus-lampiran" onclick="tandaiHapusLampiran('${safePath}', '${safeName}', '${elementId}')" style="position: absolute; top: -8px; right: -8px; background: #ef4444; color: white; border: none; border-radius: 50%; width: 22px; height: 22px; font-size: 12px; font-weight: bold; cursor: pointer; display: none; align-items: center; justify-content: center; z-index: 10; box-shadow: 0 2px 4px rgba(239,68,68,0.4);">&times;</button>

                                ${previewElement}
                                <span style="font-size: 10px; font-weight: 600; color: #1e293b; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 4px; text-align: center;" title="${filename}">${filename}</span>

                                <div style="width: 100%; display: flex; flex-direction: column; gap: 2px; margin-bottom: 8px; background: #f1f5f9; padding: 4px 6px; border-radius: 6px; border: 1px solid #e2e8f0;">
                                    <span id="tgl-lampiran-${index}" style="font-size: 9px; color: #475569; font-weight: 600; text-align: center; display: block;">Diunggah: ${tglUpload}</span>
                                    <span id="ukuran-lampiran-${index}" style="font-size: 9px; color: #0f766e; font-weight: 700; text-align: center; display: block;">Ukuran: ${ukuranFile}</span>
                                </div>

                                <div style="display: flex; gap: 4px; width: 100%;">
                                    <a href="{{ url('/masteradmin/view-lampiran') }}/${encodeURIComponent(filename)}" target="_blank" style="flex: 1; background: var(--primary-color); color: #fff; padding: 5px 0; border-radius: 4px; font-size: 11px; text-decoration: none; font-weight: 600; text-align: center;">Lihat</a>
                                    <a href="{{ url('/masteradmin/download-lampiran') }}/${encodeURIComponent(filename)}" style="flex: 1; background: var(--secondary-color); color: #fff; padding: 5px 0; border-radius: 4px; font-size: 11px; text-decoration: none; font-weight: 600; text-align: center;">Unduh</a>
                                </div>
                            </div>
                        `;

                        if (!metaFile || !metaFile.size) {
                            setTimeout(function() {
                                muatUkuranLampiranOtomatis(filename, `ukuran-lampiran-${index}`, `tgl-lampiran-${index}`, !metaFile || !metaFile.tgl);
                            }, 20 * index);
                        }
                    });
                } else {
                    kotakLampiran.innerHTML = '<span style="font-size: 12px; color: #64748b; font-style: italic; margin-top: 5px;">Tidak ada file terlampir.</span>';
                }
            } else {
                kotakLampiran.innerHTML = '<span style="font-size: 12px; color: #64748b; font-style: italic; margin-top: 5px;">Tidak ada file terlampir.</span>';
            }

            if (typeof renderFotoBarangModalDetail === 'function') {
                renderFotoBarangModalDetail(data);
            }

            setViewMode();
            document.getElementById('modalDetailAset').classList.add('show');
        }

        function setViewMode() {
            document.getElementById('modal-title-text').innerText = "Detail Informasi Aset";
            document.querySelectorAll('#form-edit-fisik input:not([type="hidden"]), #form-edit-fisik select').forEach(el => { el.disabled = true; });
            document.getElementById('edit_kode_aset').readOnly = true;
            document.getElementById('edit_nomor_seri').readOnly = true;
            document.getElementById('edit-barcode-warning').style.display = 'none';

            document.getElementById('upload-baru-section').style.display = 'none';
            const uploadFotoSec = document.getElementById('upload-foto-barang-section');
            if (uploadFotoSec) uploadFotoSec.style.display = 'none';
            document.getElementById('footer-view-mode').style.display = 'flex';
            document.getElementById('footer-edit-mode').style.display = 'none';

            document.querySelectorAll('.btn-hapus-lampiran').forEach(el => el.style.display = 'none');
            document.querySelectorAll('.btn-hapus-foto-barang').forEach(el => el.style.display = 'none');
        }

        function enableEditMode() {
            document.getElementById('modal-title-text').innerText = "Edit Data Aset";
            document.querySelectorAll('#form-edit-fisik input:not([type="hidden"]), #form-edit-fisik select').forEach(el => {
                el.disabled = false;
            });
            document.getElementById('edit_kode_aset').readOnly = false;
            document.getElementById('edit_unit').readOnly = true;
            document.getElementById('edit_nomor_seri').readOnly = true;
            document.getElementById('edit_nomor_seri').disabled = true;
            document.getElementById('edit-barcode-warning').style.display = 'block';

            document.getElementById('upload-baru-section').style.display = 'block';
            const uploadFotoSec = document.getElementById('upload-foto-barang-section');
            if (uploadFotoSec) uploadFotoSec.style.display = 'block';
            document.getElementById('footer-view-mode').style.display = 'none';
            document.getElementById('footer-edit-mode').style.display = 'flex';

            document.querySelectorAll('.btn-hapus-lampiran').forEach(el => el.style.display = 'flex');
            document.querySelectorAll('.btn-hapus-foto-barang').forEach(el => el.style.display = 'inline-flex');
            sinkronkanPilihanTipeAset('edit');
        }

        function cancelEditMode() {
            openModalDetail(currentAsetData);
        }

        window.daftarHapusLampiranSementara = [];

        function tandaiHapusLampiran(filePath, filename, elementId) {
            if(confirm('Yakin ingin menghapus lampiran ini? File akan terhapus permanen setelah Anda klik Simpan Perubahan.')) {
                const cardEl = document.getElementById(elementId);
                if (cardEl) {
                    cardEl.style.display = 'none';
                    cardEl.classList.add('ditandai-hapus');
                }

                if (!Array.isArray(window.daftarHapusLampiranSementara)) {
                    window.daftarHapusLampiranSementara = [];
                }
                if (filePath && !window.daftarHapusLampiranSementara.includes(filePath)) {
                    window.daftarHapusLampiranSementara.push(filePath);
                }
                if (filename && !window.daftarHapusLampiranSementara.includes(filename)) {
                    window.daftarHapusLampiranSementara.push(filename);
                }

                const containerHapus = document.getElementById('hidden-hapus-lampiran');
                if (containerHapus) {
                    const inp1 = document.createElement('input');
                    inp1.type = 'hidden';
                    inp1.name = 'hapus_lampiran[]';
                    inp1.value = filename;
                    containerHapus.appendChild(inp1);

                    if (filePath && filePath !== filename) {
                        const inp2 = document.createElement('input');
                        inp2.type = 'hidden';
                        inp2.name = 'hapus_lampiran[]';
                        inp2.value = filePath;
                        containerHapus.appendChild(inp2);
                    }
                }

                const sisaKartu = document.querySelectorAll('#daftar_lampiran_terpasang .kartu-lampiran-item:not(.ditandai-hapus)');
                let infoKosong = document.getElementById('info-semua-lampiran-dihapus');
                if (sisaKartu.length === 0) {
                    if (!infoKosong) {
                        infoKosong = document.createElement('span');
                        infoKosong.id = 'info-semua-lampiran-dihapus';
                        infoKosong.style.cssText = 'font-size: 12px; color: #ef4444; font-weight: 600; font-style: italic; margin-top: 5px;';
                        infoKosong.textContent = 'Semua lampiran ditandai untuk dihapus. Klik "Simpan Perubahan" untuk menyimpan.';
                        document.getElementById('daftar_lampiran_terpasang').appendChild(infoKosong);
                    }
                }
            }
        }

        function closeModalDetail() {
            document.getElementById('modalDetailAset').classList.remove('show');
        }

        function submitHapusAset() {
            if(confirm('Peringatan: Yakin ingin menghapus data aset ini secara permanen? Aksi ini tidak dapat dibatalkan.')) {
                document.getElementById('form-delete-fisik').submit();
            }
        }

        window.onclick = function(event) {
            let sidebarTambah = document.getElementById('sidebarTambahAset');
            let modalDetail = document.getElementById('modalDetailAset');
            if (event.target === sidebarTambah) closeSidebarTambah();
            if (event.target === modalDetail) closeModalDetail();
        }

        function kalkulasiUrutanOtomatis() {

            let cabangId = document.getElementById('pilih_cabang').value;
            document.getElementById('input_urut_kode').value = (cabangId ? (URUTAN_CABANG[cabangId] || 0) : 0) + 1;
            let itemId = document.getElementById('pilih_aset').value;
            let inputSeri = document.getElementById('input_urut_seri');
            if (itemId && DATA_SERI_ITEM[itemId] !== undefined) {
                inputSeri.value = '';
            } else {
                inputSeri.value = '';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => { document.querySelectorAll('.toast-popup.toast-success').forEach(el => el.classList.remove('show')); }, 4500);
            setTimeout(() => { document.querySelectorAll('.toast-popup.toast-error, .toast-popup.toast-warning').forEach(el => el.classList.remove('show')); }, 7000);

            let today = new Date();
            let yyyy = today.getFullYear();
            let mm = String(today.getMonth() + 1).padStart(2, '0');
            let dd = String(today.getDate()).padStart(2, '0');
            let todayFormat = `${yyyy}-${mm}-${dd}`;

            let inputTglPengadaan = document.getElementById('input_tanggal_pengadaan');
            if (inputTglPengadaan && !inputTglPengadaan.value) {
                inputTglPengadaan.value = todayFormat;
            }

            let inputTanggalKode = document.getElementById('input_tanggal_kode');
            if(inputTanggalKode && !inputTanggalKode.value) {
                inputTanggalKode.value = todayFormat;
            }

            document.querySelectorAll('#form-tambah-fisik input:not([type="file"]), #form-tambah-fisik select').forEach(element => {
                element.addEventListener('input', updateAutoGenerate);
                element.addEventListener('change', updateAutoGenerate);
            });

            kalkulasiUrutanOtomatis();
            updateAutoGenerate();
            sinkronkanPilihanTipeAset('tambah');
        });

        function updateAutoGenerate() {
            let selectKat = document.getElementById('pilih_kategori');
            let rawKodeKat = selectKat.options[selectKat.selectedIndex]?.getAttribute('data-kode') || 'X';
            let kodeKat = rawKodeKat.replace(/\./g, "").trim();

            let selectAset = document.getElementById('pilih_aset');
            let selectedAsetOpt = selectAset.options[selectAset.selectedIndex];
            let awalSerial = selectedAsetOpt?.getAttribute('data-serial') || 'XXX';
            let assetUrutan = selectedAsetOpt?.getAttribute('data-urutan') || '1';
            let formatUrutAset = String(assetUrutan).padStart(2, '0');

            let tanggalKodeVal = document.getElementById('input_tanggal_kode')?.value;
            let formatHariBulanTahun = "DDMMYYYY";

            if(tanggalKodeVal) {
                let parts = tanggalKodeVal.split('-');
                if(parts.length === 3) {
                    formatHariBulanTahun = parts[2] + parts[1] + parts[0];
                }
            }

            let urutKode = document.getElementById('input_urut_kode')?.value || '1';
            let urutSeri = document.getElementById('input_urut_seri')?.value || '001';

            document.getElementById('hasil_kode_final').value = `${kodeKat}.${formatUrutAset}/${formatHariBulanTahun}/${urutKode}`;
            document.getElementById('hasil_seri_final').value = '';
        }

        let MASTER_ASET_OPTIONS = null;

        function ensureMasterAsetOptionsCached() {
            if (MASTER_ASET_OPTIONS !== null) return;
            let selectAset = document.getElementById('pilih_aset');
            MASTER_ASET_OPTIONS = [];
            if (!selectAset) return;
            selectAset.querySelectorAll('option').forEach(option => {
                if (option.value === "") return;
                MASTER_ASET_OPTIONS.push({
                    value: option.value,
                    text: option.textContent,
                    kategori: String(option.getAttribute('data-kategori') || ''),
                    serial: option.getAttribute('data-serial') || '',
                    urutan: parseInt(option.getAttribute('data-urutan') || '1', 10) || 1
                });
            });
        }

        let EDIT_ASET_OPTIONS = null;

        function ensureEditAsetOptionsCached() {
            if (EDIT_ASET_OPTIONS !== null) return;
            const selEdit = document.getElementById('edit_item');
            EDIT_ASET_OPTIONS = [];
            if (!selEdit) return;
            selEdit.querySelectorAll('option').forEach(option => {
                if (option.hasAttribute('data-sementara')) return;
                EDIT_ASET_OPTIONS.push({
                    value: String(option.value),
                    text: option.textContent
                });
            });
        }

        function filterEditItemOptions(preferredVal = null) {
            ensureEditAsetOptionsCached();
            const selEdit = document.getElementById('edit_item');
            if (!selEdit) return;
            const searchEl = document.getElementById('search_edit_item');
            const infoEl = document.getElementById('info_search_edit_item');
            const kw = String(searchEl ? searchEl.value : '').trim().toLowerCase();
            const currentVal = preferredVal !== null && preferredVal !== undefined
                ? String(preferredVal)
                : String(selEdit.value || '');

            const filtered = EDIT_ASET_OPTIONS.filter(item =>
                kw === '' || item.text.toLowerCase().includes(kw)
            );

            selEdit.innerHTML = '';
            if (filtered.length === 0) {
                const optKosong = document.createElement('option');
                optKosong.value = '';
                optKosong.textContent = '-- Tidak ada nama aset cocok --';
                selEdit.appendChild(optKosong);
            } else {
                filtered.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.text;
                    selEdit.appendChild(opt);
                });
            }

            if (currentVal && Array.from(selEdit.options).some(o => String(o.value) === currentVal)) {
                selEdit.value = currentVal;
            } else if (filtered.length > 0 && kw !== '') {
                selEdit.value = filtered[0].value;
                sinkronkanPilihanTipeAset('edit', null, true);
            }

            if (infoEl) {
                infoEl.textContent = kw !== '' ? (filtered.length + ' hasil') : '';
            }
        }

        function filterAsetByKategori(preserveSelection = false) {
            ensureMasterAsetOptionsCached();
            let selectedKatId = String(document.getElementById('pilih_kategori')?.value || '');
            let selectAset = document.getElementById('pilih_aset');
            if (!selectAset) return;

            const prevVal = preserveSelection ? String(selectAset.value || '') : '';
            const searchEl = document.getElementById('search_pilih_aset');
            const infoEl = document.getElementById('info_search_pilih_aset');
            const kw = String(searchEl ? searchEl.value : '').trim().toLowerCase();

            selectAset.innerHTML = '<option value="">-- Pilih Nama Aset --</option>';

            let filtered = MASTER_ASET_OPTIONS.filter(item => {
                const katCocok = selectedKatId === '' || item.kategori === selectedKatId;
                const kwCocok = kw === '' || item.text.toLowerCase().includes(kw);
                return katCocok && kwCocok;
            });
            filtered.sort((a, b) => a.urutan - b.urutan);

            filtered.forEach(item => {
                let opt = document.createElement('option');
                opt.value = item.value;
                opt.textContent = item.text;
                opt.setAttribute('data-kategori', item.kategori);
                opt.setAttribute('data-serial', item.serial);
                opt.setAttribute('data-urutan', String(item.urutan));
                selectAset.appendChild(opt);
            });

            if (prevVal !== '' && filtered.some(i => String(i.value) === prevVal)) {
                selectAset.value = prevVal;
            } else if (kw !== '' && filtered.length === 1) {
                selectAset.value = filtered[0].value;
                kalkulasiUrutanOtomatis();
                updateAutoGenerate();
                sinkronkanPilihanTipeAset('tambah', null, true);
            } else {
                selectAset.value = '';
            }

            if (infoEl) {
                infoEl.textContent = kw !== '' ? (filtered.length + ' hasil') : '';
            }
        }

        function filterTabelBerjalan() {
            if (typeof window.terapkanFilterTabel === 'function') window.terapkanFilterTabel();
        }

        // [KUIZ-IMPORT] FRONTEND JS: Membuka & menutup popup modal unggah file Excel/CSV (#modalImportExcel) dengan toggle class CSS 'show'
        function openModalImport() {
            document.getElementById('modalImportExcel').classList.add('show');
        }

        function closeModalImport() {
            document.getElementById('modalImportExcel').classList.remove('show');
        }

        let originalWindowClick = window.onclick;
        window.onclick = function(event) {
            if(originalWindowClick) originalWindowClick(event);

            let modalImport = document.getElementById('modalImportExcel');
            if (event.target === modalImport) closeModalImport();
        }

        const BATAS_MAKS_LAMPIRAN_BYTES = 5 * 1024 * 1024;
        const EKSTENSI_LAMPIRAN_DIIZINKAN = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];
        const MIME_LAMPIRAN_DIIZINKAN = [
            'image/jpeg',
            'image/jpg',
            'image/pjpeg',
            'image/png',
            'image/x-png',
            'application/pdf',
            'application/x-pdf',
            'application/msword',
            'application/vnd.ms-word',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-word.document.macroenabled.12',
            'application/vnd.ms-excel',
            'application/msexcel',
            'application/x-msexcel',
            'application/x-ms-excel',
            'application/x-excel',
            'application/x-dos_ms_excel',
            'application/xls',
            'application/x-xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-excel.sheet.macroenabled.12',
            'application/octet-stream'
        ];

        function ambilEkstensiLampiran(namaFile) {
            const nama = String(namaFile || '').trim();
            const idx = nama.lastIndexOf('.');
            if (idx <= 0 || idx === nama.length - 1) return '';
            return nama.slice(idx + 1).toLowerCase();
        }

        const POLA_NAMA_LAMPIRAN_BERBAHAYA = /\.(?:php\d*|phtml|pht|pgif|phar|hphp|ctp|inc|module|pl|py|cgi|fcgi|sh|bash|bat|cmd|exe|dll|msi|jsp|jspx|asp|aspx|asa|cer|hta|htaccess|htpasswd|ini|svg|svgz|html|htm|xhtml|shtml|js|mjs|vbs|vbe|wsf|wsh|ps1|scr|reg|com)(?:$|[.\-_\/\\;\s:$])/i;

        function apakahNamaLampiranBerbahaya(namaFile) {
            const nama = String(namaFile || '').trim();
            if (!nama || nama.includes('..') || /[\/\\:*?"<>|;\x00-\x1f]/.test(nama) || /[.\s]+$/.test(nama)) {
                return true;
            }
            if (POLA_NAMA_LAMPIRAN_BERBAHAYA.test(nama)) {
                return true;
            }
            const parts = nama.split('.');
            if (parts.length > 2) {
                for (let i = 1; i < parts.length; i++) {
                    const cleanSeg = parts[i].replace(/[^a-z0-9]/gi, '').toLowerCase();
                    if (/^(?:php\d*|phtml|pht|pgif|phar|hphp|ctp|inc|module|cgi|pl|py|sh|bash|bat|cmd|exe|dll|msi|jsp|jspx|asp|aspx|hta|htaccess|ini|svg|svgz|html|htm|xhtml|shtml|js|mjs|vbs|ps1|scr|reg|com)$/i.test(cleanSeg)) {
                        return true;
                    }
                }
            }
            return false;
        }

        function apakahFormatLampiranValid(file) {
            if (!file || !file.name) return false;
            if (apakahNamaLampiranBerbahaya(file.name)) {
                return false;
            }
            const ext = ambilEkstensiLampiran(file.name);
            if (!EKSTENSI_LAMPIRAN_DIIZINKAN.includes(ext)) {
                return false;
            }
            const mime = String(file.type || '').toLowerCase().trim();
            if (mime !== '') {
                if (['jpg', 'jpeg'].includes(ext) && !['image/jpeg', 'image/jpg', 'image/pjpeg'].includes(mime)) {
                    return false;
                }
                if (ext === 'png' && !['image/png', 'image/x-png'].includes(mime)) {
                    return false;
                }
                if (ext === 'pdf' && !['application/pdf', 'application/x-pdf'].includes(mime)) {
                    return false;
                }
                if (!MIME_LAMPIRAN_DIIZINKAN.includes(mime)) {
                    return false;
                }
            }
            return true;
        }

        async function periksaKontenBinerLampiran(file) {
            try {
                const ext = ambilEkstensiLampiran(file.name);
                const buf = await file.arrayBuffer();
                const bytes = new Uint8Array(buf);
                if (bytes.length < 4) return 'File kosong atau rusak';

                const textIsi = new TextDecoder('latin1').decode(bytes).replace(/\x00/g, '');
                if (/<\?(?:php|=|\s)|<\s*script\b|__HALT_COMPILER|\$(?:_GET|_POST|_REQUEST|_FILES|_SERVER|GLOBALS)\s*\[|\b(?:eval|system|shell_exec|passthru|proc_open|popen|assert)\s*\(/i.test(textIsi)) {
                    return 'Terdeteksi skrip PHP/Webshell berbahaya di dalam konten file';
                }

                if (ext === 'jpg' || ext === 'jpeg') {
                    if (!(bytes[0] === 0xFF && bytes[1] === 0xD8 && bytes[2] === 0xFF)) {
                        return 'Isi file bukan gambar JPG/JPEG asli (header palsu)';
                    }
                } else if (ext === 'png') {
                    if (!(bytes[0] === 0x89 && bytes[1] === 0x50 && bytes[2] === 0x4E && bytes[3] === 0x47)) {
                        return 'Isi file bukan gambar PNG asli (header palsu)';
                    }
                } else if (ext === 'pdf') {
                    const headPdf = new TextDecoder('latin1').decode(bytes.slice(0, 1024));
                    if (!headPdf.includes('%PDF-')) {
                        return 'Isi file bukan dokumen PDF asli';
                    }
                } else if (ext === 'doc' || ext === 'xls') {
                    if (!(bytes[0] === 0xD0 && bytes[1] === 0xCF && bytes[2] === 0x11 && bytes[3] === 0xE0)) {
                        return 'Isi file bukan dokumen Office .' + ext.toUpperCase() + ' asli';
                    }
                } else if (ext === 'docx' || ext === 'xlsx') {
                    if (!(bytes[0] === 0x50 && bytes[1] === 0x4B && bytes[2] === 0x03 && bytes[3] === 0x04)) {
                        return 'Isi file bukan dokumen Office .' + ext.toUpperCase() + ' asli';
                    }
                }
                return null;
            } catch (e) {
                return null;
            }
        }

        function tampilkanToastPeringatan(pesan) {
            let existing = document.getElementById('toast-lampiran-error');
            if (existing) existing.remove();

            let toast = document.createElement('div');
            toast.id = 'toast-lampiran-error';
            toast.className = 'toast-popup toast-error show';
            toast.innerHTML = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg><span>${pesan}</span>`;
            document.body.appendChild(toast);

            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 500);
            }, 3500);
        }

        document.querySelectorAll('[data-bg]').forEach(function(el) { el.style.backgroundColor = el.getAttribute('data-bg'); });
        window.DATA_META_LAMPIRAN = JSON.parse(document.getElementById('json-meta-lampiran').value || '{}');

        function formatUkuranFileJS(bytes) {
            const b = Number(bytes) || 0;
            if (b <= 0) return '0 KB';
            if (b >= 1048576) {
                return (b / 1048576).toFixed(2).replace('.', ',') + ' MB';
            }
            return Math.max(b / 1024, 0.1).toFixed(1).replace('.', ',') + ' KB';
        }

        function ambilTanggalDeviceIndo(fullMonth = false) {
            const d = new Date();
            return d.toLocaleDateString('id-ID', {
                day: '2-digit',
                month: fullMonth ? 'long' : 'short',
                year: 'numeric'
            });
        }

        async function muatUkuranLampiranOtomatis(filename, ukuranElemId, tglElemId, perluUpdateTgl) {
            try {
                const res = await fetch("{{ url('/masteradmin/view-lampiran') }}/" + encodeURIComponent(filename), {
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const blob = await res.blob();
                const szBytes = blob.size || 0;
                const szText = formatUkuranFileJS(szBytes);

                const ukEl = document.getElementById(ukuranElemId);
                if (ukEl && szBytes > 0) {
                    ukEl.textContent = 'Ukuran: ' + szText;
                }

                let tglBaru = '';
                const lastMod = res.headers.get('Last-Modified');
                if (perluUpdateTgl && lastMod) {
                    const dMod = new Date(lastMod);
                    if (!isNaN(dMod.getTime())) {
                        tglBaru = dMod.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
                        const tglEl = document.getElementById(tglElemId);
                        if (tglEl) {
                            tglEl.textContent = 'Diunggah: ' + tglBaru;
                        }
                    }
                }

                if (!window.DATA_META_LAMPIRAN) window.DATA_META_LAMPIRAN = {};
                window.DATA_META_LAMPIRAN[filename] = {
                    tgl: tglBaru || (window.DATA_META_LAMPIRAN[filename]?.tgl || ambilTanggalDeviceIndo()),
                    size: szText,
                    size_bytes: szBytes
                };

                const cacheUrl = new URL(window.location.href);
                cacheUrl.searchParams.set('_cache_lampiran_info', '1');
                cacheUrl.searchParams.set('filename', filename);
                cacheUrl.searchParams.set('size_bytes', String(szBytes));
                cacheUrl.searchParams.set('size_text', szText);
                if (tglBaru) cacheUrl.searchParams.set('tgl_upload', tglBaru);
                fetch(cacheUrl.toString(), { method: 'GET', headers: { 'X-Requested-With': 'XMLHttpRequest' } }).catch(() => {});
            } catch (err) {
            }
        }

        async function kirimSinkronisasiLampiranKeServer(payload) {
            try {
                const syncUrl = new URL(window.location.href);
                syncUrl.searchParams.set('_sync_lampiran_meta', String(Date.now()));
                syncUrl.searchParams.set('payload', JSON.stringify(payload));
                const res = await fetch(syncUrl.toString(), {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Cache-Control': 'no-cache'
                    }
                });
                if (res.ok) {
                    const data = await res.json();
                    return !!data.success;
                }
            } catch (err) {
            }
            return false;
        }

        function validasiUkuranLampiran(inputEl, infoId, resetPaksa) {
            if (!inputEl || !inputEl.files) return true;
            const infoEl = infoId ? document.getElementById(infoId) : null;
            const files = Array.from(inputEl.files);

            if (files.length === 0) {
                if (!resetPaksa && inputEl.dataset.statusLampiranError === '1') {
                    return false;
                }
                inputEl.dataset.statusLampiranError = '0';
                if (infoEl) {
                    infoEl.style.color = 'var(--text-muted)';
                    infoEl.style.fontWeight = '400';
                    infoEl.innerText = 'Format: JPG, PNG, PDF, DOC, XLS (Maksimal ukuran 5 MB per file).';
                }
                inputEl.style.borderColor = '#cbd5e1';
                return true;
            }

            const fileFormatSalah = [];
            const fileMelebihi = [];
            const fileValid = [];

            files.forEach(file => {
                if (!apakahFormatLampiranValid(file)) {
                    const ext = ambilEkstensiLampiran(file.name);
                    fileFormatSalah.push(ext ? `${file.name} (.${ext.toUpperCase()})` : file.name);
                } else if (file.size > BATAS_MAKS_LAMPIRAN_BYTES) {
                    const ukuranMB = (file.size / (1024 * 1024)).toFixed(2);
                    fileMelebihi.push(`${file.name} (${ukuranMB} MB)`);
                } else {
                    fileValid.push(file);
                }
            });

            if (fileFormatSalah.length > 0 || fileMelebihi.length > 0) {
                inputEl.dataset.statusLampiranError = '1';
                inputEl.value = '';
                if (typeof DataTransfer !== 'undefined') {
                    try {
                        inputEl.files = (new DataTransfer()).files;
                    } catch (err) {}
                }

                const pesanList = [];
                if (fileFormatSalah.length > 0) {
                    pesanList.push(`Format file tidak sesuai! Hanya diizinkan JPG, PNG, PDF, DOC, dan XLS. Ditolak: ${fileFormatSalah.join(', ')}`);
                }
                if (fileMelebihi.length > 0) {
                    pesanList.push(`Ukuran file melebihi batas maksimal 5 MB: ${fileMelebihi.join(', ')}`);
                }

                const pesanErrorGabungan = pesanList.join(' | ');
                tampilkanToastPeringatan(pesanErrorGabungan);

                if (infoEl) {
                    infoEl.style.color = 'var(--danger-color)';
                    infoEl.style.fontWeight = '700';
                    if (fileFormatSalah.length > 0 && fileMelebihi.length > 0) {
                        infoEl.innerText = `Ditolak (Format salah: ${fileFormatSalah.join(', ')} & Ukuran > 5 MB: ${fileMelebihi.join(', ')})`;
                    } else if (fileFormatSalah.length > 0) {
                        infoEl.innerText = `Format tidak sesuai (Wajib JPG, PNG, PDF, DOC, XLS): ${fileFormatSalah.join(', ')} gagal diunggah.`;
                    } else {
                        infoEl.innerText = `Ditolak (> 5 MB): ${fileMelebihi.join(', ')}`;
                    }
                }
                inputEl.style.borderColor = 'var(--danger-color)';
                return false;
            }

            inputEl.dataset.statusLampiranError = '0';
            if (infoEl) {
                const tglDevice = ambilTanggalDeviceIndo();
                const rincianFile = fileValid.map(f => `${f.name} (${formatUkuranFileJS(f.size)})`).join(', ');
                infoEl.style.color = 'var(--secondary-color)';
                infoEl.style.fontWeight = '600';
                infoEl.innerText = `${fileValid.length} file siap diunggah: ${rincianFile} — Tanggal Upload: ${tglDevice}`;
            }
            inputEl.style.borderColor = 'var(--secondary-color)';

            Promise.all(fileValid.map(async function(f) {
                const errKonten = await periksaKontenBinerLampiran(f);
                return errKonten ? (f.name + ' (' + errKonten + ')') : null;
            })).then(function(hasilCek) {
                const daftarBerbahaya = hasilCek.filter(Boolean);
                if (daftarBerbahaya.length > 0) {
                    inputEl.dataset.statusLampiranError = '1';
                    inputEl.value = '';
                    if (typeof DataTransfer !== 'undefined') {
                        try { inputEl.files = (new DataTransfer()).files; } catch (err) {}
                    }
                    const msgBahaya = 'Sistem Keamanan Anti-Deface: File ditolak! ' + daftarBerbahaya.join(', ');
                    tampilkanToastPeringatan(msgBahaya);
                    if (infoEl) {
                        infoEl.style.color = 'var(--danger-color)';
                        infoEl.style.fontWeight = '700';
                        infoEl.innerText = msgBahaya;
                    }
                    inputEl.style.borderColor = 'var(--danger-color)';
                }
            });

            return true;
        }

        document.addEventListener('DOMContentLoaded', function() {

            const tglDevicePenuh = ambilTanggalDeviceIndo(true);
            document.querySelectorAll('.label-tanggal-device').forEach(el => {
                el.textContent = tglDevicePenuh;
            });

            ['input_lampiran_tambah', 'input_lampiran_edit'].forEach(function(idInput) {
                const elInput = document.getElementById(idInput);
                const idInfo = idInput === 'input_lampiran_tambah' ? 'info_ukuran_lampiran_tambah' : 'info_ukuran_lampiran_edit';
                if (elInput) {
                    elInput.addEventListener('click', function() {
                        elInput.dataset.statusLampiranError = '0';
                    });
                    elInput.addEventListener('drop', function() {
                        elInput.dataset.statusLampiranError = '0';
                        setTimeout(() => validasiUkuranLampiran(elInput, idInfo), 10);
                    });
                }
            });

            const formTambahFisik = document.getElementById('form-tambah-fisik');
            if (formTambahFisik) {
                formTambahFisik.addEventListener('submit', async function(e) {
                    if (formTambahFisik.dataset.lampiranSynced === '1') {
                        return true;
                    }
                    const inputTambah = document.getElementById('input_lampiran_tambah');
                    const filesBaru = (inputTambah && inputTambah.files) ? Array.from(inputTambah.files) : [];
                    if (filesBaru.length > 0) {
                        for (let i = 0; i < filesBaru.length; i++) {
                            if (!apakahFormatLampiranValid(filesBaru[i]) || filesBaru[i].size > BATAS_MAKS_LAMPIRAN_BYTES) {
                                e.preventDefault();
                                validasiUkuranLampiran(inputTambah, 'info_ukuran_lampiran_tambah');
                                return false;
                            }
                        }
                        e.preventDefault();
                        const tglDevice = ambilTanggalDeviceIndo();
                        await kirimSinkronisasiLampiranKeServer({
                            mode: 'tambah',
                            kode_aset: document.getElementById('hasil_kode_final')?.value || '',
                            device_date: tglDevice,
                            new_files: filesBaru.map(f => ({
                                name: f.name,
                                size_bytes: f.size,
                                size_text: formatUkuranFileJS(f.size),
                                tgl_upload: tglDevice
                            }))
                        });
                        formTambahFisik.dataset.lampiranSynced = '1';
                        formTambahFisik.submit();
                        return false;
                    }
                });
            }

            const formEditFisik = document.getElementById('form-edit-fisik');
            if (formEditFisik) {
                formEditFisik.addEventListener('submit', async function(e) {
                    if (formEditFisik.dataset.lampiranSynced === '1') {
                        return true;
                    }
                    const inputEdit = document.getElementById('input_lampiran_edit');
                    const filesBaru = (inputEdit && inputEdit.files) ? Array.from(inputEdit.files) : [];
                    if (filesBaru.length > 0) {
                        for (let i = 0; i < filesBaru.length; i++) {
                            if (!apakahFormatLampiranValid(filesBaru[i]) || filesBaru[i].size > BATAS_MAKS_LAMPIRAN_BYTES) {
                                e.preventDefault();
                                validasiUkuranLampiran(inputEdit, 'info_ukuran_lampiran_edit');
                                return false;
                            }
                        }
                    }

                    const hapusList = Array.isArray(window.daftarHapusLampiranSementara) ? window.daftarHapusLampiranSementara : [];
                    if (hapusList.length > 0 || filesBaru.length > 0) {
                        e.preventDefault();
                        const tglDevice = ambilTanggalDeviceIndo();
                        const idAsetEdit = currentAsetData ? (currentAsetData.aset_id || currentAsetData.id) : '';
                        await kirimSinkronisasiLampiranKeServer({
                            mode: 'edit',
                            aset_id: idAsetEdit,
                            kode_aset: document.getElementById('edit_kode_aset')?.value || '',
                            hapus_list: hapusList,
                            device_date: tglDevice,
                            new_files: filesBaru.map(f => ({
                                name: f.name,
                                size_bytes: f.size,
                                size_text: formatUkuranFileJS(f.size),
                                tgl_upload: tglDevice
                            }))
                        });
                        formEditFisik.dataset.lampiranSynced = '1';
                        formEditFisik.submit();
                        return false;
                    }
                });
            }
        });

        window.__refreshDataAsetLive = function (freshDoc) {
            if (!freshDoc) return false;
            const modalIds = ['sidebarTambahAset', 'modalDetailAset', 'modalImportExcel', 'modalExportExcel'];
            for (const mId of modalIds) {
                const el = document.getElementById(mId);
                if (el && el.classList.contains('show')) return false;
            }
            if (document.querySelectorAll('.check-item-aset:checked').length > 0 || (typeof window.__isSelectAllAcrossPages === 'function' && window.__isSelectAllAcrossPages())) return false;

            ['json-total-aset', 'json-total-terfilter', 'json-urutan-cabang', 'json-seri-item', 'json-meta-lampiran'].forEach(id => {
                const cur = document.getElementById(id);
                const nw = freshDoc.getElementById(id);
                if (cur && nw) cur.value = nw.value;
            });

            try { TOTAL_ASET_GLOBAL = parseInt(document.getElementById('json-total-aset')?.value) || 0; } catch (e) {}
            if (typeof window.__setTotalTerfilterAset === 'function') {
                window.__setTotalTerfilterAset(document.getElementById('json-total-terfilter')?.value || '0');
            }
            try { DATA_SERI_ITEM = JSON.parse(document.getElementById('json-seri-item')?.value || '{}'); } catch (e) {}
            try { URUTAN_CABANG = JSON.parse(document.getElementById('json-urutan-cabang')?.value || '{}'); } catch (e) {}
            try { window.DATA_META_LAMPIRAN = JSON.parse(document.getElementById('json-meta-lampiran')?.value || '{}'); } catch (e) {}

            const curDl = document.getElementById('daftar_ruangan_aset');
            const newDl = freshDoc.getElementById('daftar_ruangan_aset');
            if (curDl && newDl) curDl.innerHTML = newDl.innerHTML;

            ['pilih_kategori', 'pilih_aset', 'pilih_cabang', 'tambah_status_aset', 'edit_kategori', 'edit_item', 'edit_cabang', 'edit_status_aset'].forEach(selId => {
                const curSel = document.getElementById(selId);
                const newSel = freshDoc.getElementById(selId);
                if (curSel && newSel && document.activeElement !== curSel) {
                    const prev = curSel.value;
                    curSel.innerHTML = newSel.innerHTML;
                    if (Array.from(curSel.options).some(o => o.value === prev)) curSel.value = prev;
                }
            });
            MASTER_ASET_OPTIONS = null;
            EDIT_ASET_OPTIONS = null;
            if (typeof filterAsetByKategori === 'function' && ((document.getElementById('pilih_kategori')?.value || '') !== '' || (document.getElementById('search_pilih_aset')?.value || '') !== '')) {
                filterAsetByKategori(true);
            }
            if (typeof kalkulasiUrutanOtomatis === 'function') kalkulasiUrutanOtomatis();
            if (typeof updateAutoGenerate === 'function') updateAutoGenerate();

            const tableWrap = document.querySelector('main .table-container');
            const savedScrollTop = tableWrap ? tableWrap.scrollTop : 0;
            const savedScrollLeft = tableWrap ? tableWrap.scrollLeft : 0;

            const curTbody = document.querySelector('main table.data-table tbody');
            const newTbody = freshDoc.querySelector('main table.data-table tbody');
            if (curTbody && newTbody) {
                curTbody.innerHTML = newTbody.innerHTML;
            }
            if (tableWrap) {
                tableWrap.scrollTop = savedScrollTop;
                tableWrap.scrollLeft = savedScrollLeft;
            }

            const curTotalHarga = document.getElementById('total-harga-aset');
            const newTotalHarga = freshDoc.getElementById('total-harga-aset');
            if (curTotalHarga && newTotalHarga) curTotalHarga.textContent = newTotalHarga.textContent;

            const curPag = document.querySelector('main .custom-pagination-wrap');
            const newPag = freshDoc.querySelector('main .custom-pagination-wrap');
            if (curPag && newPag) curPag.innerHTML = newPag.innerHTML;

            document.querySelectorAll('[data-bg]').forEach(function (el) {
                el.style.backgroundColor = el.getAttribute('data-bg');
            });

            const masterChk = document.getElementById('checkAllAset');
            if (masterChk) masterChk.checked = false;
            if (typeof perbaruiStatusChecklistAset === 'function') perbaruiStatusChecklistAset();
            if (typeof window.terapkanFilterTabel === 'function') window.terapkanFilterTabel();
            return true;
        };
    </script>
    @include('layouts.data_aset_bulk_select_js')
    @include('layouts.data_aset_export_excel_modal')
    @include('layouts.data_aset_foto_barang_popup', ['fotoPrefix' => url('/masteradmin')])

    <script>
        (function () {
            function sesuaikanPaddingMainDenganHeaderFixed() {
                const mainEl = document.querySelector('main');
                const headerEl = mainEl ? mainEl.querySelector('.main-header') : document.querySelector('.main-header');
                if (mainEl && headerEl) {
                    const tinggi = headerEl.offsetHeight || 82;
                    mainEl.style.setProperty('padding-top', (tinggi + 24) + 'px', 'important');
                }
            }
            document.addEventListener('DOMContentLoaded', sesuaikanPaddingMainDenganHeaderFixed);
            window.addEventListener('load', sesuaikanPaddingMainDenganHeaderFixed);
            window.addEventListener('resize', sesuaikanPaddingMainDenganHeaderFixed);
            if ('ResizeObserver' in window) {
                document.addEventListener('DOMContentLoaded', function () {
                    const headerEl = document.querySelector('.main-header');
                    if (headerEl) {
                        new ResizeObserver(sesuaikanPaddingMainDenganHeaderFixed).observe(headerEl);
                    }
                });
            }
        })();
    </script>
</body>
</html>
