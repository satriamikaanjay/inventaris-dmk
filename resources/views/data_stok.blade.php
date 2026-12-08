<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Stok - Sistem {{ $isMasterAdmin ? 'Master Admin' : 'Admin' }}</title>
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
            --text-muted: rgba(0, 0, 0, 0.5);
            --border-color: rgba(0, 0, 0, 0.14);
            --sidebar-width: 270px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg-light); display: flex; min-height: 100vh; overflow-x: hidden; color: var(--text-color); }
        main { margin-left: var(--sidebar-width); padding: 25px; width: calc(100% - var(--sidebar-width)); display: flex; flex-direction: column; gap: 20px; }

        .header-title h1 { font-size: 24px; font-weight: 800; color: var(--primary-color); }
        .header-title p { font-size: 13px; color: var(--text-muted); font-weight: 500; margin-top: 5px; }

        .header-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }

        .btn { padding: 9px 15px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; border: 1px solid var(--border-color); background: #fff; color: var(--text-color); text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px; transition: 0.18s ease; font-family: inherit; }
        .btn:hover { background: #f1f5f9; transform: translateY(-1px); }
        .btn-primary { background: var(--primary-color); color: #fff; border: none; }
        .btn-primary:hover { background: #154078; color: #fff; }
        .btn-secondary { background: var(--secondary-color); color: #fff; border: none; }
        .btn-secondary:hover { background: #059669; color: #fff; }
        .btn-danger, .btn-hapus-checklist { background: #dc2626; color: #fff; border: none; }
        .btn-danger:hover, .btn-hapus-checklist:hover { background: #b91c1c; color: #fff; }
        .btn-warning { background: #f59e0b; color: #fff; border: none; }
        .btn-warning:hover { background: #d97706; color: #fff; }
        .btn-excel { background: #1F573F; color: #fff; border: none; }
        .btn-excel:hover { background: #16412f; color: #fff; }
        .btn-sm { padding: 6px 11px; font-size: 12px; border-radius: 6px; gap: 5px; }

        .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .kpi-card { background: #fff; padding: 16px 18px; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: 0 3px 6px rgba(0, 0, 0, 0.03); display: flex; flex-direction: column; gap: 6px; border-left: 4px solid var(--primary-color); }
        .kpi-card.green { border-left-color: var(--secondary-color); }
        .kpi-card.indigo { border-left-color: #6366f1; }
        .kpi-card.red { border-left-color: var(--danger-color); }
        .kpi-label { font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.4px; }
        .kpi-val { font-size: 22px; font-weight: 800; color: #0f172a; line-height: 1.2; }
        .kpi-sub { font-size: 12px; color: #64748b; font-weight: 500; }

        .card-box { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.04); border: 1px solid var(--border-color); }
        .section-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
        .section-head h2 { font-size: 16px; font-weight: 700; color: var(--primary-color); }
        .section-head p { font-size: 12px; color: #64748b; margin-top: 2px; }

        .stok-toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 14px; }
        .stok-search-wrap { position: relative; flex: 1; min-width: 240px; }
        .stok-search-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: #64748b; pointer-events: none; }
        .stok-search-wrap input { width: 100%; padding: 9px 12px 9px 36px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-family: inherit; outline: none; background: #fff; }
        .stok-search-wrap input:focus, .stok-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(26, 79, 145, 0.1); }
        .stok-select { padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-family: inherit; background: #fff; color: #0f172a; outline: none; min-width: 155px; }

        .table-container { width: 100%; overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 10px; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 13.5px; text-align: left; }
        .data-table thead th { background: #f8fafc; padding: 12px 14px; font-size: 11.5px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.35px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
        .data-table tbody td { padding: 12px 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .data-table tbody tr:last-child td { border-bottom: none; }
        .data-table tbody tr:hover { background: #f8fafc; }
        .data-table tbody tr.row-kosong { background: #fef2f2; }
        .data-table tbody tr.row-kosong:hover { background: #fee2e2; }
        .data-table tbody tr.row-checked { background: #eff6ff; }

        .stok-checkbox { width: 17px; height: 17px; cursor: pointer; accent-color: #1a4f91; vertical-align: middle; }
        .aksi-btn-group { display: inline-flex; align-items: center; justify-content: center; gap: 6px; flex-wrap: nowrap; }

        .no-pill { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; height: 26px; padding: 0 8px; border-radius: 6px; background: #f1f5f9; color: #334155; font-size: 12px; font-weight: 700; }
        .jumlah-num { font-weight: 800; font-size: 14px; color: #0f172a; font-variant-numeric: tabular-nums; }
        .jumlah-num.is-zero { color: #b91c1c; }

        .badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
        .badge-satuan { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .badge-satuan.is-dash { background: #f1f5f9; color: #64748b; border-color: #cbd5e1; }
        .badge-tersedia { background: #dcfce7; color: #166534; }
        .badge-restok { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
        .badge-kosong { background: #fee2e2; color: #991b1b; }

        .modal-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(2px); z-index: 9999; display: none; justify-content: center; align-items: center; padding: 18px; }
        .modal-backdrop.show { display: flex; }
        .modal-container { background: #ffffff; width: 100%; max-width: 540px; border-radius: 14px; box-shadow: 0 24px 50px rgba(15, 23, 42, 0.25); overflow: hidden; display: flex; flex-direction: column; max-height: 92vh; animation: modalStokIn 0.18s ease-out; }
        @keyframes modalStokIn {
            from { opacity: 0; transform: translateY(-10px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .modal-header { padding: 16px 22px; background: #ffffff; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { font-size: 17px; font-weight: 800; color: var(--primary-color); display: flex; align-items: center; gap: 8px; }
        .btn-close-modal { background: transparent; border: none; font-size: 22px; color: #64748b; cursor: pointer; line-height: 1; padding: 2px 6px; border-radius: 6px; }
        .btn-close-modal:hover { background: #f1f5f9; color: #0f172a; }
        .modal-body { padding: 20px 22px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; }
        .modal-footer { padding: 14px 22px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px; align-items: center; }

        .detail-stok-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .detail-stok-box { padding: 11px 13px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; }
        .detail-stok-box.full { grid-column: 1 / -1; }
        .detail-stok-label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 4px; }
        .detail-stok-val { font-size: 14px; font-weight: 700; color: #0f172a; word-break: break-word; }

        .form-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group label { font-size: 12.5px; font-weight: 700; color: #334155; }
        .form-group input, .form-group select, .form-group textarea { padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13.5px; font-family: inherit; outline: none; color: #0f172a; background: #ffffff; width: 100%; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(26, 79, 145, 0.1); }

        .stok-spinner { width: 14px; height: 14px; border: 2px solid rgba(255, 255, 255, 0.35); border-top-color: #ffffff; border-radius: 50%; animation: stokSpin 0.7s linear infinite; display: inline-block; }
        @keyframes stokSpin { to { transform: rotate(360deg); } }

        .toast-popup { position: fixed; top: 24px; right: 24px; z-index: 99999; padding: 12px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; color: #ffffff; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.22); opacity: 0; transform: translateY(-10px); transition: all 0.22s ease; pointer-events: none; max-width: 420px; }
        .toast-popup.show { opacity: 1; transform: translateY(0); }
        .toast-popup.toast-success { background: #065f46; border-left: 4px solid #10b981; }
        .toast-popup.toast-error { background: #991b1b; border-left: 4px solid #ef4444; }
        .toast-popup.toast-warning { background: #1e293b; border-left: 4px solid #f59e0b; }

        .custom-pagination-wrap nav > div:first-child { display: none !important; }
        .custom-pagination-wrap nav > div:last-child { display: flex !important; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; width: 100%; margin-top: 14px; }
        .custom-pagination-wrap nav p { font-size: 13px !important; color: var(--text-muted) !important; margin: 0 !important; }
        .custom-pagination-wrap nav p span { font-weight: 800 !important; color: var(--primary-color) !important; }
        .custom-pagination-wrap nav > div:last-child > div:last-child > span { display: inline-flex !important; border-radius: 8px !important; border: 1px solid var(--border-color) !important; background: #fff !important; overflow: hidden !important; }
        .custom-pagination-wrap nav span > a, .custom-pagination-wrap nav span > span { display: inline-flex !important; align-items: center !important; justify-content: center !important; min-width: 36px !important; padding: 7px 11px !important; font-size: 13px !important; font-weight: 600 !important; color: #475569 !important; text-decoration: none !important; background: #fff !important; border-right: 1px solid var(--border-color) !important; margin: 0 !important; border-top: none !important; border-bottom: none !important; border-left: none !important; }
        .custom-pagination-wrap nav span > *:last-child { border-right: none !important; }
        .custom-pagination-wrap nav span > a:hover { background: #f1f5f9 !important; color: var(--primary-color) !important; }
        .custom-pagination-wrap nav span[aria-current="page"] > span { background: var(--primary-color) !important; color: #fff !important; }
        .custom-pagination-wrap nav span[aria-disabled="true"] > span { color: #cbd5e1 !important; background: #f8fafc !important; }
        .custom-pagination-wrap nav svg { width: 15px !important; height: 15px !important; }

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

        @media (max-width: 1100px) {
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 768px) {
            main { margin-left: 0; width: 100%; padding: 62px 14px 20px 14px; }
            .kpi-grid { grid-template-columns: 1fr; }
            .detail-stok-grid, .form-grid-2 { grid-template-columns: 1fr; }
            .main-header {
                left: 0 !important;
                width: 100% !important;
                padding: 14px 18px !important;
            }
        }
    </style>
</head>

<body>
    @if($isMasterAdmin)
        @include('layouts.mastersidebar')
    @else
        @include('layouts.adminsidebar')
    @endif

    <input type="hidden" id="json-total-terfilter-stok" value="{{ $stoks->total() }}">

    <main>
        <header class="main-header">
            <div class="header-title">
                <h1>Data Stok Barang</h1>
                <p>Pemantauan jumlah persediaan barang operasional dan kemasan beserta satuannya.</p>
            </div>
            <div class="header-actions">
                <button type="button" id="btn-stok-hapus" class="btn btn-danger btn-hapus-checklist btn-delete-sm" onclick="prosesHapusStokChecklist()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                    <span id="teks-btn-hapus-stok">Hapus Data</span>
                </button>
                <button type="button" id="btn-stok-export-excel" class="btn btn-excel" data-export-url="{{ $exportExcelUrl }}" onclick="unduhExcelDataStok()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line><line x1="10" y1="9" x2="8" y2="9"></line></svg>
                    <span>Export / Cetak Excel</span>
                </button>
                <button type="button" id="btn-stok-tambah" class="btn btn-secondary" onclick="openModalTambahStok()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Tambah Data</span>
                </button>
            </div>
        </header>

        @if(session('success'))
            <div id="toast-flash-stok" class="toast-popup toast-success show">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div id="toast-flash-stok" class="toast-popup toast-error show">{{ $errors->first() }}</div>
        @endif

        <section class="kpi-grid">
            <div class="kpi-card">
                <span class="kpi-label">Total Jenis Stok</span>
                <span class="kpi-val">{{ number_format($ringkasan['total_jenis'], 0, ',', '.') }} Item</span>
                <span class="kpi-sub">Tersimpan di database</span>
            </div>
            <div class="kpi-card green">
                <span class="kpi-label">Total Jumlah Keseluruhan</span>
                <span class="kpi-val">{{ number_format($ringkasan['total_jumlah'], 0, ',', '.') }}</span>
                <span class="kpi-sub">Akumulasi seluruh satuan stok</span>
            </div>
            <div class="kpi-card indigo">
                <span class="kpi-label">Stok Tersedia</span>
                <span class="kpi-val">{{ number_format($ringkasan['stok_tersedia'], 0, ',', '.') }} Item</span>
                <span class="kpi-sub">{{ number_format($ringkasan['jumlah_satuan'], 0, ',', '.') }} variasi satuan</span>
            </div>
            <div class="kpi-card red">
                <span class="kpi-label">Perlu Restok (&le; 1 Satuan Terbesar)</span>
                <span class="kpi-val">{{ number_format($ringkasan['perlu_restok'] ?? $ringkasan['stok_kosong'], 0, ',', '.') }} Item</span>
                <span class="kpi-sub">{{ number_format($ringkasan['stok_kosong'], 0, ',', '.') }} item habis (0)</span>
            </div>
        </section>

        <section class="card-box">
            <div class="section-head">
                <div>
                    <h2>Daftar Data Stok Tersimpan</h2>
                    <p>Centang baris data untuk hapus massal, atau gunakan tombol <b>Lihat Detail</b> dan <b>Edit</b> pada setiap item.</p>
                </div>
            </div>

            <form action="{{ route($routeName) }}" method="GET" class="stok-toolbar" id="form-filter-stok">
                <div class="stok-search-wrap">
                    <svg class="stok-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" name="search" id="search-data-stok" value="{{ $search }}" placeholder="Cari nama barang atau satuan..." autocomplete="off">
                </div>

                <select name="satuan" id="filter-satuan-stok" class="stok-select" onchange="this.form.submit()">
                    <option value="">Semua Satuan</option>
                    @foreach($daftarSatuan as $sat)
                        <option value="{{ $sat }}" {{ $satuanFilter === $sat ? 'selected' : '' }}>{{ $sat }}</option>
                    @endforeach
                </select>

                <select name="status_stok" id="filter-status-stok" class="stok-select" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="tersedia" {{ $statusFilter === 'tersedia' ? 'selected' : '' }}>Tersedia (&gt; 0)</option>
                    <option value="restok" {{ $statusFilter === 'restok' ? 'selected' : '' }}>Perlu Restok (&le; 1 Satuan Terbesar)</option>
                    <option value="kosong" {{ $statusFilter === 'kosong' ? 'selected' : '' }}>Kosong (0)</option>
                </select>

                <button type="submit" class="btn btn-primary">Cari Data</button>

                @if($search !== '' || $satuanFilter !== '' || $statusFilter !== '')
                    <a href="{{ route($routeName) }}" class="btn">Reset</a>
                @endif
            </form>

            <div id="info-pilih-semua-stok" style="display:none; margin-bottom: 12px; padding: 10px 14px; border-radius: 10px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; font-size: 13px; font-weight: 600; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;"></div>

            <div class="table-container">
                <table class="data-table" id="tabel-data-stok">
                    <thead>
                        <tr>
                            <th class="col-checkbox-hapus" style="width: 44px; text-align: center;">
                                <input type="checkbox" id="checkAllStok" class="stok-checkbox" title="Pilih semua data stok" onchange="togglePilihSemuaStok(this)">
                            </th>
                            <th style="width: 64px; text-align: center;">No</th>
                            <th>Nama Barang</th>
                            <th style="width: 140px; text-align: right;">Harga Satuan</th>
                            <th style="width: 145px; text-align: center;">Jumlah Stok</th>
                            <th style="width: 120px; text-align: center;">Satuan</th>
                            <th style="width: 120px; text-align: center;">Status</th>
                            <th>Keterangan</th>
                            <th style="width: 295px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stoks as $idx => $stok)
                            @php
                                $nomor = ($stoks->firstItem() ?? 1) + $idx;
                                $isKosong = ((int) $stok->jumlah) <= 0;
                                $isPerluRestok = $stok->perluRestok();
                                $batasRestokVal = $stok->batasRestokEfektif();
                                $satuanBesarVal = $stok->labelSatuanBesarEfektif();
                                $deskripsiRestokVal = $stok->deskripsiBatasRestok();
                                $satuanTeks = trim((string) ($stok->satuan ?? '-'));
                                if ($satuanTeks === '') {
                                    $satuanTeks = '-';
                                }
                                $ketTeks = trim((string) ($stok->keterangan ?? ''));
                                $stokPayload = [
                                    'id'               => (int) $stok->id,
                                    'nomor'            => $nomor,
                                    'urutan'           => (int) ($stok->urutan ?? $nomor),
                                    'nama_barang'      => (string) $stok->nama_barang,
                                    'jumlah'           => (int) $stok->jumlah,
                                    'harga'            => (float) $stok->harga,
                                    'harga_fmt'        => $stok->harga > 0 ? 'Rp ' . number_format($stok->harga, 0, ',', '.') : '-',
                                    'satuan'           => $satuanTeks,
                                    'batas_restok'     => $batasRestokVal,
                                    'satuan_besar'     => $satuanBesarVal,
                                    'deskripsi_restok' => $deskripsiRestokVal,
                                    'is_kosong'        => $isKosong,
                                    'is_perlu_restok'  => $isPerluRestok,
                                    'status_teks'      => $isKosong ? 'Kosong' : ($isPerluRestok ? 'Perlu Restok' : 'Tersedia'),
                                    'keterangan'       => $ketTeks !== '' ? $ketTeks : ($isKosong ? 'Stok kosong / perlu restock' : '-'),
                                    'keterangan_raw'   => $ketTeks,
                                    'foto_barang'      => (string) ($stok->foto_barang ?? ''),
                                    'updated_fmt'      => $stok->updated_at ? $stok->updated_at->format('d/m/Y H:i') : '-',
                                ];
                            @endphp
                            <tr class="{{ $isKosong ? 'row-kosong' : '' }}" data-stok-id="{{ $stok->id }}">
                                <td class="col-checkbox-hapus" style="text-align: center;">
                                    <input type="checkbox" class="stok-checkbox check-item-stok" value="{{ $stok->id }}" data-nama="{{ $stok->nama_barang }}" onchange="perbaruiStatusChecklistStok()">
                                </td>
                                <td style="text-align: center;">
                                    <span class="no-pill">{{ $nomor }}</span>
                                </td>
                                <td style="font-weight: 700; color: #0f172a;">{{ $stok->nama_barang }}</td>
                                <td style="text-align: right; font-weight: 700; color: #065f46; white-space: nowrap;">{{ $stokPayload['harga_fmt'] }}</td>
                                <td style="text-align: center;">
                                    <span class="jumlah-num {{ $isKosong ? 'is-zero' : '' }}">
                                        {{ $isKosong ? '0 (Kosong)' : number_format($stok->jumlah, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge badge-satuan {{ $satuanTeks === '-' ? 'is-dash' : '' }}">
                                        {{ $satuanTeks }}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    @if($isKosong)
                                        <span class="badge badge-kosong">Kosong</span>
                                    @elseif($isPerluRestok)
                                        <span class="badge badge-restok" title="Sisa stok &le; {{ $deskripsiRestokVal }}">Perlu Restok</span>
                                    @else
                                        <span class="badge badge-tersedia">Tersedia</span>
                                    @endif
                                    <div style="font-size: 10.5px; color: #64748b; margin-top: 3px; font-weight: 600;">Restok &le; {{ $deskripsiRestokVal }}</div>
                                </td>
                                <td style="color: #64748b; font-size: 12.5px;">
                                    {{ $stokPayload['keterangan'] }}
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <div class="aksi-btn-group">
                                        <button type="button"
                                                class="btn-view-img-table"
                                                data-foto="{{ $stok->foto_barang ?? '' }}"
                                                data-nama="{{ $stok->nama_barang }}"
                                                data-kode="Stok #{{ $nomor }}"
                                                @if(!empty($stok->foto_barang))
                                                    onclick="bukaPopupFotoDariTombol(this)"
                                                    title="Lihat foto barang"
                                                @else
                                                    disabled
                                                    title="Belum ada foto barang"
                                                @endif>
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                            <span>View Image</span>
                                        </button>
                                        <button type="button"
                                                class="btn btn-primary btn-sm btn-detail-stok"
                                                data-stok="{{ json_encode($stokPayload) }}"
                                                onclick="bukaModalDetailStok(this)">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                            <span>Lihat Detail</span>
                                        </button>
                                        <button type="button"
                                                class="btn btn-warning btn-sm btn-edit-sm btn-edit-stok"
                                                data-stok="{{ json_encode($stokPayload) }}"
                                                onclick="bukaModalEditStok(this)">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                            <span>Edit</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 34px 16px; color: #64748b; font-weight: 600;">
                                    Belum ada data stok yang sesuai dengan pencarian saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($stoks->hasPages())
                <div class="custom-pagination-wrap">
                    {{ $stoks->links() }}
                </div>
            @endif
        </section>
    </main>

    <form id="form-bulk-delete-stok" action="{{ $bulkDeleteUrl }}" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
        <input type="hidden" name="ids" id="bulk_delete_stok_ids">
        <input type="hidden" name="select_all" id="bulk_delete_stok_select_all" value="0">
        <input type="hidden" name="excluded_ids" id="bulk_delete_stok_excluded" value="">
        <input type="hidden" name="search" value="{{ $search }}">
        <input type="hidden" name="satuan" value="{{ $satuanFilter }}">
        <input type="hidden" name="status_stok" value="{{ $statusFilter }}">
    </form>

    <form id="form-delete-stok-single" method="POST" style="display: none;">
        @csrf
        @method('DELETE')
    </form>

    <datalist id="daftar_satuan_stok">
        @foreach(['Roll', 'Rim', 'Ball', 'Kg', 'Botol', 'Kilo', 'Buah', 'Ikat', 'Biji', 'Pcs', 'Box', '-'] as $optSat)
            <option value="{{ $optSat }}"></option>
        @endforeach
        @foreach($daftarSatuan as $satDb)
            @if(!in_array($satDb, ['Roll', 'Rim', 'Ball', 'Kg', 'Botol', 'Kilo', 'Buah', 'Ikat', 'Biji', 'Pcs', 'Box', '-'], true))
                <option value="{{ $satDb }}"></option>
            @endif
        @endforeach
    </datalist>

    <!-- Modal Tambah Data Stok -->
    <div class="modal-backdrop" id="modalTambahStok">
        <div class="modal-container">
            <div class="modal-header">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Tambah Data Stok Baru</span>
                </h3>
                <button type="button" class="btn-close-modal" onclick="closeModalTambahStok()">&times;</button>
            </div>

            <form id="form-tambah-stok" action="{{ $storeUrl }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                    <div class="form-group">
                        <label for="tambah_stok_nama_barang">Nama Barang <span style="color: #dc2626;">*</span></label>
                        <input type="text" id="tambah_stok_nama_barang" name="nama_barang" required maxlength="255" placeholder="Contoh: Lakban Dmk, Kertas A4, Tali Rafia" oninput="isiOtomatisAturanRestokForm('tambah')">
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="tambah_stok_jumlah">Jumlah Stok <span style="color: #dc2626;">*</span></label>
                            <input type="number" id="tambah_stok_jumlah" name="jumlah" required min="0" step="1" value="1" oninput="perbaruiHintStatusStokForm('tambah')">
                        </div>
                        <div class="form-group">
                            <label for="tambah_stok_satuan">Satuan</label>
                            <input type="text" id="tambah_stok_satuan" name="satuan" list="daftar_satuan_stok" maxlength="50" placeholder="Roll, Rim, Ball, Kg, Buah, ..." oninput="isiOtomatisAturanRestokForm('tambah')">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="tambah_stok_satuan_besar">1 Satuan Terbesar</label>
                            <input type="text" id="tambah_stok_satuan_besar" name="satuan_besar" maxlength="100" placeholder="Contoh: 1 Dus, 1 Ball, 1 Ikat">
                        </div>
                        <div class="form-group">
                            <label for="tambah_stok_batas_restok">Isi 1 Satuan Terbesar (Pengingat Restok)</label>
                            <input type="number" id="tambah_stok_batas_restok" name="batas_restok" min="1" step="1" placeholder="54 (Lakban DMK), 72 (Lakban lain)" oninput="perbaruiHintStatusStokForm('tambah')">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="tambah_stok_harga">Harga Satuan (Rp) <span style="color: #64748b; font-weight: 500;">(Harga per barang)</span></label>
                        <input type="number" id="tambah_stok_harga" name="harga" min="0" step="any" placeholder="Contoh: 15000">
                    </div>

                    <div id="hint-status-tambah-stok" style="padding: 9px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46;">
                        Status stok akan tercatat sebagai Tersedia.
                    </div>

                    <div class="form-group">
                        <label for="tambah_stok_keterangan">Keterangan <span style="color: #64748b; font-weight: 500;">(Opsional)</span></label>
                        <input type="text" id="tambah_stok_keterangan" name="keterangan" maxlength="255" placeholder="Catatan tambahan persediaan barang">
                    </div>

                    <div class="form-group">
                        <label for="input_foto_barang_tambah">Foto Barang <span style="color: #64748b; font-weight: 500;">(Opsional — Otomatis WebP &amp; ukuran diperkecil)</span></label>
                        <input type="file" id="input_foto_barang_tambah" name="foto_barang" accept="image/jpeg,image/png,image/webp,image/gif,image/bmp" onchange="previewFotoBarangDipilih(this, 'tambah')" style="background: #fff; border: 1px dashed #cbd5e1; cursor: pointer; padding: 10px;">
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
                                    <button type="button" class="btn" onclick="resetFotoBarangTambah()" style="padding: 6px 10px; font-size: 12px;">Batal Pilih</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModalTambahStok()">Batal</button>
                    <button type="submit" class="btn btn-secondary">Simpan Data Stok</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Lihat Detail Data Stok -->
    <div class="modal-backdrop" id="modalDetailStok">
        <div class="modal-container">
            <div class="modal-header">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>
                    <span>Detail Data Stok</span>
                </h3>
                <button type="button" class="btn-close-modal" onclick="tutupModalDetailStok()">&times;</button>
            </div>
            <div class="modal-body">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 13px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px;">
                    <span style="font-size: 12.5px; font-weight: 700; color: #1e3a8a;">Nomor Data: <span id="detail-stok-nomor">-</span></span>
                    <span id="detail-stok-status-badge" class="badge badge-tersedia">Tersedia</span>
                </div>

                <div class="detail-stok-grid">
                    <div class="detail-stok-box full">
                        <div class="detail-stok-label">Nama Barang</div>
                        <div class="detail-stok-val" id="detail-stok-nama">-</div>
                    </div>
                    <div class="detail-stok-box full">
                        <div class="detail-stok-label">Harga Satuan</div>
                        <div class="detail-stok-val" id="detail-stok-harga">-</div>
                    </div>
                    <div class="detail-stok-box">
                        <div class="detail-stok-label">Jumlah Stok</div>
                        <div class="detail-stok-val" id="detail-stok-jumlah">-</div>
                    </div>
                    <div class="detail-stok-box">
                        <div class="detail-stok-label">Satuan</div>
                        <div class="detail-stok-val" id="detail-stok-satuan">-</div>
                    </div>
                    <div class="detail-stok-box full">
                        <div class="detail-stok-label">Batas Pengingat Restok (1 Satuan Terbesar)</div>
                        <div class="detail-stok-val" id="detail-stok-batas-restok">-</div>
                    </div>
                    <div class="detail-stok-box full">
                        <div class="detail-stok-label">Keterangan</div>
                        <div class="detail-stok-val" id="detail-stok-keterangan" style="font-weight: 600; color: #334155;">-</div>
                    </div>
                    <div class="detail-stok-box full">
                        <div class="detail-stok-label">Foto Barang</div>
                        <div id="detail-stok-foto-wrap" style="margin-top: 6px;">
                            <span style="font-size: 12px; color: #64748b; font-style: italic;">Belum ada foto barang.</span>
                        </div>
                    </div>
                    <div class="detail-stok-box full">
                        <div class="detail-stok-label">Terakhir Diperbarui</div>
                        <div class="detail-stok-val" id="detail-stok-updated" style="font-weight: 600; color: #475569;">-</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="justify-content: space-between;">
                <button type="button" class="btn btn-danger btn-delete-sm" onclick="submitHapusSatuStok()">Hapus Data</button>
                <div style="display: flex; gap: 10px;">
                    <button type="button" class="btn" onclick="tutupModalDetailStok()">Tutup</button>
                    <button type="button" class="btn btn-warning btn-edit-sm" onclick="alihKeModalEditDariDetail()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                        <span>Edit Data</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Data Stok -->
    <div class="modal-backdrop" id="modalEditStok" data-update-base="{{ $updateBaseUrl }}">
        <div class="modal-container">
            <div class="modal-header">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                    <span>Edit Data Stok</span>
                </h3>
                <button type="button" class="btn-close-modal" onclick="tutupModalEditStok()">&times;</button>
            </div>

            <form id="form-edit-stok" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" id="input_hapus_foto_barang" name="hapus_foto_barang" value="0">
                <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                    <div class="form-group">
                        <label for="edit_stok_nama_barang">Nama Barang <span style="color: #dc2626;">*</span></label>
                        <input type="text" id="edit_stok_nama_barang" name="nama_barang" required maxlength="255" placeholder="Masukkan nama barang">
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="edit_stok_jumlah">Jumlah Stok <span style="color: #dc2626;">*</span></label>
                            <input type="number" id="edit_stok_jumlah" name="jumlah" required min="0" step="1" oninput="perbaruiHintStatusStokForm('edit')">
                        </div>
                        <div class="form-group">
                            <label for="edit_stok_satuan">Satuan</label>
                            <input type="text" id="edit_stok_satuan" name="satuan" list="daftar_satuan_stok" maxlength="50" placeholder="Roll, Rim, Ball, Kg, Buah, ...">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="edit_stok_satuan_besar">1 Satuan Terbesar</label>
                            <input type="text" id="edit_stok_satuan_besar" name="satuan_besar" maxlength="100" placeholder="Contoh: 1 Dus, 1 Ball, 1 Ikat">
                        </div>
                        <div class="form-group">
                            <label for="edit_stok_batas_restok">Isi 1 Satuan Terbesar (Pengingat Restok)</label>
                            <input type="number" id="edit_stok_batas_restok" name="batas_restok" min="1" step="1" oninput="perbaruiHintStatusStokForm('edit')">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_stok_harga">Harga Satuan (Rp) <span style="color: #64748b; font-weight: 500;">(Harga per barang)</span></label>
                        <input type="number" id="edit_stok_harga" name="harga" min="0" step="any" placeholder="Contoh: 15000">
                    </div>

                    <div id="hint-status-edit-stok" style="padding: 9px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46;">
                        Status stok akan tercatat sebagai Tersedia.
                    </div>

                    <div class="form-group">
                        <label for="edit_stok_keterangan">Keterangan <span style="color: #64748b; font-weight: 500;">(Opsional)</span></label>
                        <input type="text" id="edit_stok_keterangan" name="keterangan" maxlength="255" placeholder="Contoh: Stok aman / Perlu restock / Kosong">
                    </div>

                    <div class="form-group">
                        <label>Foto Barang Tersimpan</label>
                        <div id="foto_barang_terpasang" style="display: flex; flex-wrap: wrap; gap: 10px; padding: 10px; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 8px; min-height: 40px; align-items: center;">
                            <span style="font-size: 12px; color: #64748b; font-style: italic;">Belum ada foto barang tersimpan.</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="input_foto_barang_edit">Unggah / Ganti Foto Barang <span style="color: #64748b; font-weight: 500;">(Opsional — Otomatis WebP &amp; ukuran diperkecil)</span></label>
                        <input type="file" id="input_foto_barang_edit" name="foto_barang" accept="image/jpeg,image/png,image/webp,image/gif,image/bmp" onchange="previewFotoBarangDipilih(this, 'edit')" style="background: #fff; border: 1px dashed #cbd5e1; cursor: pointer; padding: 10px;">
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
                                    <button type="button" class="btn" onclick="resetFotoBarangEditInput()" style="padding: 6px 10px; font-size: 12px;">Batal Pilih</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="justify-content: space-between;">
                    <button type="button" class="btn btn-danger btn-delete-sm" onclick="submitHapusSatuStok()">Hapus Data</button>
                    <div style="display: flex; gap: 10px;">
                        <button type="button" class="btn" onclick="tutupModalEditStok()">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div id="toast-stok-floating" class="toast-popup toast-warning"></div>

    <script>
        (function () {
            let timerToastStok = null;
            let stokAktifSekarang = null;
            let selectAllStokAcross = false;
            const excludedStokIds = new Set();
            let sedangExportStok = false;

            function ambilTotalTerfilterStok() {
                return parseInt(document.getElementById('json-total-terfilter-stok')?.value || '0', 10) || 0;
            }

            function ambilDataDariElemen(el) {
                if (!el) return null;
                try {
                    return JSON.parse(el.getAttribute('data-stok') || 'null');
                } catch (e) {
                    return null;
                }
            }

            function tampilkanToastStok(pesan, tipe) {
                const toast = document.getElementById('toast-stok-floating');
                if (!toast) return;
                toast.className = 'toast-popup ' + (tipe === 'success' ? 'toast-success' : (tipe === 'error' ? 'toast-error' : 'toast-warning'));
                toast.textContent = pesan;
                toast.classList.add('show');
                if (timerToastStok) clearTimeout(timerToastStok);
                timerToastStok = setTimeout(function () {
                    toast.classList.remove('show');
                }, 3200);
            }

            function tebakAturanRestokJs(namaBarang, satuan) {
                const nama = String(namaBarang || '').trim().toLowerCase();
                const sat = String(satuan || '').trim();
                const satLower = sat.toLowerCase();
                if (nama.includes('lakban')) {
                    return nama.includes('dmk') ? { batas: 54, label: '1 Dus' } : { batas: 72, label: '1 Dus' };
                }
                if (nama.includes('thermal') && nama.includes('label')) return { batas: 20, label: '1 Dus' };
                if (nama.includes('wrapping') || nama.includes('stretch')) return { batas: 6, label: '1 Dus' };
                if (nama.includes('stripping') || nama.includes('strapping')) return { batas: 2, label: '1 Ball' };
                if (nama.includes('plastik buah')) return { batas: 5, label: '1 Pak' };
                if (nama.includes('paku') && (satLower === 'kg' || satLower === 'kilo')) return { batas: 5, label: '1 Dus' };
                if (satLower === 'rim') return { batas: 5, label: '1 Dus' };
                if (satLower === 'botol') return { batas: 12, label: '1 Dus' };
                if (satLower === 'pcs') return { batas: 12, label: '1 Pak' };
                if (!sat || sat === '-') return { batas: 1, label: '1 Dus' };
                return { batas: 1, label: '1 ' + sat };
            }

            window.isiOtomatisAturanRestokForm = function (mode) {
                const namaEl = document.getElementById(mode === 'tambah' ? 'tambah_stok_nama_barang' : 'edit_stok_nama_barang');
                const satEl = document.getElementById(mode === 'tambah' ? 'tambah_stok_satuan' : 'edit_stok_satuan');
                const batasEl = document.getElementById(mode === 'tambah' ? 'tambah_stok_batas_restok' : 'edit_stok_batas_restok');
                const labelEl = document.getElementById(mode === 'tambah' ? 'tambah_stok_satuan_besar' : 'edit_stok_satuan_besar');
                const aturan = tebakAturanRestokJs(namaEl ? namaEl.value : '', satEl ? satEl.value : '');
                if (batasEl && (!batasEl.dataset.manual || mode === 'tambah')) batasEl.value = aturan.batas;
                if (labelEl && (!labelEl.dataset.manual || mode === 'tambah')) labelEl.value = aturan.label;
                window.perbaruiHintStatusStokForm(mode);
            };

            window.perbaruiHintStatusStokForm = function (mode) {
                const jmlEl = document.getElementById(mode === 'tambah' ? 'tambah_stok_jumlah' : 'edit_stok_jumlah');
                const batasEl = document.getElementById(mode === 'tambah' ? 'tambah_stok_batas_restok' : 'edit_stok_batas_restok');
                const hintEl = document.getElementById(mode === 'tambah' ? 'hint-status-tambah-stok' : 'hint-status-edit-stok');
                if (!jmlEl || !hintEl) return;
                const val = parseInt(jmlEl.value || '0', 10);
                const batas = Math.max(1, parseInt(batasEl?.value || '1', 10) || 1);
                if (!Number.isNaN(val) && val <= 0) {
                    hintEl.style.background = '#fef2f2';
                    hintEl.style.borderColor = '#fecaca';
                    hintEl.style.color = '#991b1b';
                    hintEl.textContent = 'Jumlah 0 — status stok tercatat Kosong & masuk pengingat restok Dashboard.';
                } else if (!Number.isNaN(val) && val <= batas) {
                    hintEl.style.background = '#fffbeb';
                    hintEl.style.borderColor = '#fde68a';
                    hintEl.style.color = '#92400e';
                    hintEl.textContent = 'Sisa stok ≤ batas 1 satuan terbesar (' + batas + ') — otomatis masuk pengingat restok Dashboard.';
                } else {
                    hintEl.style.background = '#ecfdf5';
                    hintEl.style.borderColor = '#a7f3d0';
                    hintEl.style.color = '#065f46';
                    hintEl.textContent = 'Status stok tercatat Tersedia (aman di atas batas restok ' + batas + ').';
                }
            };

            window.openModalTambahStok = function () {
                const modalEl = document.getElementById('modalTambahStok');
                const formEl = document.getElementById('form-tambah-stok');
                if (formEl) formEl.reset();
                if (typeof resetFotoBarangTambah === 'function') {
                    resetFotoBarangTambah();
                }
                const jmlEl = document.getElementById('tambah_stok_jumlah');
                if (jmlEl) jmlEl.value = 1;
                window.isiOtomatisAturanRestokForm('tambah');
                if (modalEl) modalEl.classList.add('show');
            };

            window.closeModalTambahStok = function () {
                const modalEl = document.getElementById('modalTambahStok');
                if (modalEl) modalEl.classList.remove('show');
            };

            window.bukaModalDetailStok = function (triggerEl) {
                const data = typeof triggerEl === 'object' && triggerEl && triggerEl.nodeType
                    ? ambilDataDariElemen(triggerEl)
                    : triggerEl;
                if (!data) return;
                stokAktifSekarang = data;

                document.getElementById('detail-stok-nomor').textContent = '#' + (data.nomor ?? '-');
                document.getElementById('detail-stok-nama').textContent = data.nama_barang || '-';
                document.getElementById('detail-stok-harga').textContent = data.harga_fmt || '-';
                document.getElementById('detail-stok-jumlah').textContent = data.is_kosong
                    ? '0 (Kosong)'
                    : Number(data.jumlah || 0).toLocaleString('id-ID');
                document.getElementById('detail-stok-satuan').textContent = data.satuan || '-';
                const elDetailBatas = document.getElementById('detail-stok-batas-restok');
                if (elDetailBatas) elDetailBatas.textContent = data.deskripsi_restok || '-';
                document.getElementById('detail-stok-keterangan').textContent = data.keterangan || '-';
                document.getElementById('detail-stok-updated').textContent = data.updated_fmt || '-';

                const fotoWrap = document.getElementById('detail-stok-foto-wrap');
                if (fotoWrap) {
                    const fotoPath = (data.foto_barang && data.foto_barang !== 'null') ? String(data.foto_barang).trim() : '';
                    if (fotoPath) {
                        const cleanFile = fotoPath.split('/').pop();
                        const prefix = window.FOTO_BARANG_ROUTE_PREFIX || "{{ url($isMasterAdmin ? '/masteradmin' : '/admin') }}";
                        const viewUrl = prefix + '/view-foto-barang/' + encodeURIComponent(cleanFile);
                        const dlUrl = prefix + '/download-foto-barang/' + encodeURIComponent(cleanFile);
                        const safeUrl = viewUrl.replace(/'/g, "\\'");
                        const safeDl = dlUrl.replace(/'/g, "\\'");
                        const safeNama = String(data.nama_barang || 'Foto Barang').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
                        const safeKode = 'Stok #' + String(data.nomor ?? '-');
                        fotoWrap.innerHTML = `
                            <div class="foto-preview-box" style="background: #ffffff; padding: 10px;">
                                <img src="${viewUrl}" alt="Foto Barang" class="foto-preview-thumb" style="width: 78px; height: 78px;" onclick="bukaPopupFotoBarang('${safeUrl}', '${safeNama}', '${safeKode}', '${safeDl}')" title="Klik untuk memperbesar">
                                <div style="display: flex; flex-direction: column; gap: 6px;">
                                    <span style="font-size: 11.5px; color: #475569; font-weight: 600;">${cleanFile} <span class="foto-webp-badge">WEBP</span></span>
                                    <button type="button" class="btn-view-img-table" style="align-self: flex-start;" onclick="bukaPopupFotoBarang('${safeUrl}', '${safeNama}', '${safeKode}', '${safeDl}')">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <span>View Image</span>
                                    </button>
                                </div>
                            </div>
                        `;
                    } else {
                        fotoWrap.innerHTML = '<span style="font-size: 12px; color: #64748b; font-style: italic;">Belum ada foto barang.</span>';
                    }
                }

                const badgeEl = document.getElementById('detail-stok-status-badge');
                if (badgeEl) {
                    badgeEl.textContent = data.is_kosong ? 'Kosong' : (data.is_perlu_restok ? 'Perlu Restok' : 'Tersedia');
                    badgeEl.className = 'badge ' + (data.is_kosong ? 'badge-kosong' : (data.is_perlu_restok ? 'badge-restok' : 'badge-tersedia'));
                }

                const modalEl = document.getElementById('modalDetailStok');
                if (modalEl) modalEl.classList.add('show');
            };

            window.tutupModalDetailStok = function () {
                const modalEl = document.getElementById('modalDetailStok');
                if (modalEl) modalEl.classList.remove('show');
            };

            window.bukaModalEditStok = function (triggerEl) {
                const data = typeof triggerEl === 'object' && triggerEl && triggerEl.nodeType
                    ? ambilDataDariElemen(triggerEl)
                    : triggerEl;
                if (!data) return;
                stokAktifSekarang = data;

                const modalEl = document.getElementById('modalEditStok');
                const formEl = document.getElementById('form-edit-stok');
                const baseUrl = modalEl ? (modalEl.getAttribute('data-update-base') || '') : '';
                if (formEl && baseUrl) {
                    formEl.setAttribute('action', baseUrl + '/' + encodeURIComponent(data.id));
                }

                document.getElementById('edit_stok_nama_barang').value = data.nama_barang || '';
                document.getElementById('edit_stok_jumlah').value = data.jumlah !== undefined ? data.jumlah : 0;
                document.getElementById('edit_stok_harga').value = data.harga > 0 ? data.harga : '';
                document.getElementById('edit_stok_satuan').value = data.satuan || '-';
                const editBatasEl = document.getElementById('edit_stok_batas_restok');
                const editSatBesarEl = document.getElementById('edit_stok_satuan_besar');
                if (editBatasEl) editBatasEl.value = data.batas_restok || 1;
                if (editSatBesarEl) editSatBesarEl.value = data.satuan_besar || '';
                document.getElementById('edit_stok_keterangan').value = data.keterangan_raw || '';
                window.perbaruiHintStatusStokForm('edit');

                if (typeof renderFotoBarangModalDetail === 'function') {
                    renderFotoBarangModalDetail({
                        foto_barang: data.foto_barang || '',
                        kode_aset: 'Stok #' + (data.nomor ?? '-'),
                        item: { nama_aset: data.nama_barang || 'Foto Barang' }
                    });
                    document.querySelectorAll('#modalEditStok .btn-hapus-foto-barang').forEach(function (b) {
                        b.style.display = 'inline-flex';
                    });
                }

                if (modalEl) modalEl.classList.add('show');
            };

            window.tutupModalEditStok = function () {
                const modalEl = document.getElementById('modalEditStok');
                if (modalEl) modalEl.classList.remove('show');
            };

            window.alihKeModalEditDariDetail = function () {
                window.tutupModalDetailStok();
                if (stokAktifSekarang) {
                    window.bukaModalEditStok(stokAktifSekarang);
                }
            };

            window.submitHapusSatuStok = function () {
                if (!stokAktifSekarang || !stokAktifSekarang.id) return;
                const nama = stokAktifSekarang.nama_barang || 'item ini';
                if (!confirm('Apakah Anda yakin ingin menghapus data stok "' + nama + '"?')) return;

                const modalEdit = document.getElementById('modalEditStok');
                const formDel = document.getElementById('form-delete-stok-single');
                const baseUrl = modalEdit ? (modalEdit.getAttribute('data-update-base') || '') : '';
                if (formDel && baseUrl) {
                    formDel.setAttribute('action', baseUrl + '/' + encodeURIComponent(stokAktifSekarang.id));
                    formDel.submit();
                }
            };

            function ambilCheckboxStok() {
                return Array.from(document.querySelectorAll('.check-item-stok'));
            }

            window.togglePilihSemuaStok = function (masterChk) {
                const checked = !!(masterChk && masterChk.checked);
                selectAllStokAcross = checked;
                excludedStokIds.clear();
                ambilCheckboxStok().forEach(function (chk) {
                    chk.checked = checked;
                    const tr = chk.closest('tr');
                    if (tr) tr.classList.toggle('row-checked', checked);
                });
                window.perbaruiStatusChecklistStok();
            };

            window.batalkanPilihSemuaStok = function () {
                selectAllStokAcross = false;
                excludedStokIds.clear();
                const masterChk = document.getElementById('checkAllStok');
                if (masterChk) masterChk.checked = false;
                ambilCheckboxStok().forEach(function (chk) {
                    chk.checked = false;
                    const tr = chk.closest('tr');
                    if (tr) tr.classList.remove('row-checked');
                });
                window.perbaruiStatusChecklistStok();
            };

            window.perbaruiStatusChecklistStok = function () {
                const list = ambilCheckboxStok();
                list.forEach(function (chk) {
                    const idStr = String(chk.value);
                    const tr = chk.closest('tr');
                    if (tr) tr.classList.toggle('row-checked', chk.checked);
                    if (selectAllStokAcross) {
                        if (chk.checked) excludedStokIds.delete(idStr);
                        else excludedStokIds.add(idStr);
                    }
                });

                const checkedOnPage = list.filter(function (c) { return c.checked; }).length;
                const totalTerfilter = ambilTotalTerfilterStok();
                const masterChk = document.getElementById('checkAllStok');
                if (masterChk) {
                    masterChk.checked = list.length > 0 && checkedOnPage === list.length;
                }

                const totalTerpilih = selectAllStokAcross
                    ? Math.max(0, Math.max(totalTerfilter, list.length) - excludedStokIds.size)
                    : checkedOnPage;

                const teksBtn = document.getElementById('teks-btn-hapus-stok');
                if (teksBtn) {
                    teksBtn.textContent = totalTerpilih > 0 ? ('Hapus Data (' + totalTerpilih + ')') : 'Hapus Data';
                }

                const banner = document.getElementById('info-pilih-semua-stok');
                if (banner) {
                    if (selectAllStokAcross && totalTerpilih > 0) {
                        banner.style.display = 'flex';
                        banner.innerHTML = '<span>Terpilih <b>' + totalTerpilih + '</b> data stok untuk dihapus.</span>'
                            + '<button type="button" onclick="batalkanPilihSemuaStok()" style="background:#ffffff;border:1px solid #93c5fd;color:#1d4ed8;padding:4px 10px;border-radius:6px;font-size:12px;font-weight:700;cursor:pointer;">Batalkan Pilihan</button>';
                    } else {
                        banner.style.display = 'none';
                        banner.innerHTML = '';
                    }
                }
            };

            window.prosesHapusStokChecklist = function () {
                const checkedList = ambilCheckboxStok().filter(function (c) { return c.checked; });
                const totalTerfilter = ambilTotalTerfilterStok();
                const totalTerpilih = selectAllStokAcross
                    ? Math.max(0, Math.max(totalTerfilter, ambilCheckboxStok().length) - excludedStokIds.size)
                    : checkedList.length;

                if (totalTerpilih <= 0) {
                    tampilkanToastStok('Centang minimal satu data stok pada tabel sebelum menekan Hapus Data.', 'warning');
                    return;
                }

                const pesanKonfirmasi = selectAllStokAcross && totalTerfilter > checkedList.length
                    ? ('Yakin ingin menghapus seluruh ' + totalTerpilih + ' data stok terpilih?')
                    : ('Yakin ingin menghapus ' + totalTerpilih + ' data stok yang dicentang?');
                if (!confirm(pesanKonfirmasi)) return;

                document.getElementById('bulk_delete_stok_ids').value = checkedList.map(function (c) { return c.value; }).join(',');
                document.getElementById('bulk_delete_stok_select_all').value = selectAllStokAcross ? '1' : '0';
                document.getElementById('bulk_delete_stok_excluded').value = Array.from(excludedStokIds).join(',');
                document.getElementById('form-bulk-delete-stok').submit();
            };

            function ekstrakNamaFileHeader(disposition) {
                if (!disposition) return '';
                const utfMatch = disposition.match(/filename\*\s*=\s*UTF-8''([^;]+)/i);
                if (utfMatch && utfMatch[1]) {
                    try { return decodeURIComponent(utfMatch[1].replace(/["']/g, '')); } catch (e) {}
                }
                const stdMatch = disposition.match(/filename\s*=\s*"?([^";]+)"?/i);
                return stdMatch && stdMatch[1] ? stdMatch[1].trim() : '';
            }

            window.unduhExcelDataStok = async function () {
                if (sedangExportStok) return;
                const btn = document.getElementById('btn-stok-export-excel');
                if (!btn) return;
                const baseUrl = btn.getAttribute('data-export-url') || '';
                if (!baseUrl) return;

                const htmlAsli = btn.innerHTML;
                sedangExportStok = true;
                btn.disabled = true;
                btn.style.opacity = '0.8';
                btn.style.cursor = 'wait';
                btn.innerHTML = '<span class="stok-spinner"></span><span>Menyiapkan Excel...</span>';

                try {
                    const targetUrl = new URL(baseUrl, window.location.origin);
                    const sVal = (document.getElementById('search-data-stok')?.value || '').trim();
                    const satVal = (document.getElementById('filter-satuan-stok')?.value || '').trim();
                    const stVal = (document.getElementById('filter-status-stok')?.value || '').trim();
                    if (sVal !== '') targetUrl.searchParams.set('search', sVal);
                    if (satVal !== '') targetUrl.searchParams.set('satuan', satVal);
                    if (stVal !== '') targetUrl.searchParams.set('status_stok', stVal);

                    const resp = await fetch(targetUrl.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const contentType = (resp.headers.get('Content-Type') || '').toLowerCase();
                    if (!resp.ok || contentType.includes('application/json')) {
                        let msg = 'Gagal mencetak file Excel Data Stok.';
                        try {
                            const j = await resp.json();
                            if (j && j.message) msg = j.message;
                        } catch (e) {}
                        throw new Error(msg);
                    }

                    const blob = await resp.blob();
                    const namaFile = ekstrakNamaFileHeader(resp.headers.get('Content-Disposition')) || 'Daftar_Data_Stok_DMK.xlsx';
                    const urlObj = window.URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = urlObj;
                    link.download = namaFile;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    setTimeout(function () { window.URL.revokeObjectURL(urlObj); }, 2500);

                    tampilkanToastStok('File Excel Data Stok berhasil diunduh & tercatat di riwayat.', 'success');
                } catch (err) {
                    tampilkanToastStok(err && err.message ? err.message : 'Gagal mengekspor Excel Data Stok.', 'error');
                } finally {
                    sedangExportStok = false;
                    btn.disabled = false;
                    btn.style.opacity = '1';
                    btn.style.cursor = 'pointer';
                    btn.innerHTML = htmlAsli;
                }
            };

            document.addEventListener('DOMContentLoaded', function () {
                const modals = [
                    ['modalTambahStok', window.closeModalTambahStok],
                    ['modalDetailStok', window.tutupModalDetailStok],
                    ['modalEditStok', window.tutupModalEditStok]
                ];
                modals.forEach(function (pair) {
                    const el = document.getElementById(pair[0]);
                    if (el) {
                        el.addEventListener('click', function (e) {
                            if (e.target === el) pair[1]();
                        });
                    }
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        const fotoPopup = document.getElementById('modalViewFotoBarang');
                        if (fotoPopup && fotoPopup.classList.contains('show')) {
                            if (typeof tutupPopupFotoBarang === 'function') tutupPopupFotoBarang();
                            return;
                        }
                        window.closeModalTambahStok();
                        window.tutupModalDetailStok();
                        window.tutupModalEditStok();
                    }
                });

                const flashToast = document.getElementById('toast-flash-stok');
                if (flashToast) {
                    setTimeout(function () {
                        flashToast.classList.remove('show');
                    }, 3400);
                }
            });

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
    @include('layouts.data_aset_foto_barang_popup', ['fotoPrefix' => url($isMasterAdmin ? '/masteradmin' : '/admin')])
</body>

</html>
