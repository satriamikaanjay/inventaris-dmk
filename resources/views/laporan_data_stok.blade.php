<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Laporan Data Stok - Sistem {{ $isMasterAdmin ? 'Master Admin' : 'Admin' }}</title>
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
        main { padding-top: 108px !important; }

        .header-title h1 { font-size: 24px; font-weight: 800; color: var(--primary-color); }
        .header-title p { font-size: 13px; color: var(--text-muted); font-weight: 500; margin-top: 5px; }
        .header-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }

        .btn { padding: 9px 15px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; border: 1px solid var(--border-color); background: #fff; color: var(--text-color); text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px; transition: 0.18s ease; font-family: inherit; }
        .btn:hover { background: #f1f5f9; transform: translateY(-1px); }
        .btn-primary { background: var(--primary-color); color: #fff; border: none; }
        .btn-primary:hover { background: #154078; color: #fff; }
        .btn-secondary { background: var(--secondary-color); color: #fff; border: none; }
        .btn-secondary:hover { background: #059669; color: #fff; }
        .btn-excel { background: #1F573F; color: #fff; border: none; }
        .btn-excel:hover { background: #16412f; color: #fff; }
        .btn-pdf { background: #dc2626; color: #fff; border: none; }
        .btn-pdf:hover { background: #b91c1c; color: #fff; }
        .btn-sm { padding: 6px 11px; font-size: 12px; border-radius: 6px; gap: 5px; }

        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; }
        .kpi-card { background: #fff; padding: 16px 18px; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: 0 3px 6px rgba(0, 0, 0, 0.03); display: flex; flex-direction: column; gap: 6px; border-left: 4px solid var(--primary-color); }
        .kpi-card.green { border-left-color: var(--secondary-color); }
        .kpi-card.indigo { border-left-color: #6366f1; }
        .kpi-card.amber { border-left-color: var(--warning-color); }
        .kpi-label { font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.4px; }
        .kpi-val { font-size: 22px; font-weight: 800; color: #0f172a; line-height: 1.2; }
        .kpi-sub { font-size: 12px; color: #64748b; font-weight: 500; }

        .card-box { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.04); border: 1px solid var(--border-color); }
        .section-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
        .section-head h2 { font-size: 16px; font-weight: 700; color: var(--primary-color); }
        .section-head p { font-size: 12px; color: #64748b; margin-top: 2px; }

        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 12px; margin-bottom: 14px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group label { font-size: 12px; font-weight: 700; color: #334155; }
        .form-group input, .form-group select, .form-group textarea { padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-family: inherit; outline: none; color: #0f172a; background: #fff; width: 100%; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(26, 79, 145, 0.1); }

        .filter-actions { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
        .preset-pills { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        .pill-btn { padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; border: 1px solid #cbd5e1; background: #f8fafc; color: #334155; text-decoration: none; transition: 0.15s; }
        .pill-btn:hover { background: #e2e8f0; }
        .pill-btn.active { background: var(--primary-color); color: #fff; border-color: var(--primary-color); }

        .table-container { width: 100%; overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 10px; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 13px; text-align: left; }
        .data-table thead th { background: #f8fafc; padding: 12px 13px; font-size: 11.5px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.35px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
        .data-table tbody td { padding: 12px 13px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .data-table tbody tr:last-child td { border-bottom: none; }
        .data-table tbody tr:hover { background: #f8fafc; }

        .badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 700; white-space: nowrap; }
        .badge-chip { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .badge-cabang { background: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe; }
        .badge-sumber { background: #f1f5f9; color: #475569; font-size: 10.5px; padding: 2px 8px; }
        .badge-menunggu { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-disetujui { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .badge-ditolak { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .mono-code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700; color: var(--primary-color); font-size: 12.5px; }
        .qty-highlight { font-weight: 800; font-size: 14px; color: #0f172a; font-variant-numeric: tabular-nums; }
        .sisa-stok-tag { font-size: 11px; color: #475569; margin-top: 3px; }

        .modal-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(2px); z-index: 9999; display: none; justify-content: center; align-items: center; padding: 18px; }
        .modal-backdrop.show { display: flex; }
        .modal-container { background: #ffffff; width: 100%; max-width: 580px; border-radius: 14px; box-shadow: 0 24px 50px rgba(15, 23, 42, 0.25); overflow: hidden; display: flex; flex-direction: column; max-height: 92vh; animation: modalLapStokIn 0.18s ease-out; }
        @keyframes modalLapStokIn {
            from { opacity: 0; transform: translateY(-10px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .modal-header { padding: 16px 22px; background: #ffffff; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { font-size: 17px; font-weight: 800; color: var(--primary-color); }
        .btn-close-modal { background: transparent; border: none; font-size: 22px; color: #64748b; cursor: pointer; line-height: 1; padding: 2px 6px; border-radius: 6px; }
        .btn-close-modal:hover { background: #f1f5f9; color: #0f172a; }
        .modal-body { padding: 20px 22px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; }
        .modal-footer { padding: 14px 22px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 10px; align-items: center; flex-wrap: wrap; }

        .form-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .detail-box-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .detail-box-item { padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; }
        .detail-box-item.full { grid-column: 1 / -1; }
        .detail-box-label { font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 4px; }
        .detail-box-val { font-size: 13.5px; font-weight: 700; color: #0f172a; word-break: break-word; }

        .stok-spinner { width: 14px; height: 14px; border: 2px solid rgba(255, 255, 255, 0.35); border-top-color: #ffffff; border-radius: 50%; animation: lapStokSpin 0.7s linear infinite; display: inline-block; }
        @keyframes lapStokSpin { to { transform: rotate(360deg); } }

        .toast-popup { position: fixed; top: 24px; right: 24px; z-index: 99999; padding: 12px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; color: #ffffff; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.22); opacity: 0; transform: translateY(-10px); transition: all 0.22s ease; pointer-events: none; max-width: 440px; }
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

        @media (max-width: 1100px) {
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 768px) {
            main { margin-left: 0; width: 100%; padding: 62px 14px 20px 14px; }
            .kpi-grid { grid-template-columns: 1fr; }
            .form-grid-2, .detail-box-grid { grid-template-columns: 1fr; }
            .main-header { left: 0 !important; width: 100% !important; padding: 14px 18px !important; }
        }
    </style>
</head>

<body>
    @if($isMasterAdmin)
        @include('layouts.mastersidebar')
    @else
        @include('layouts.adminsidebar')
    @endif

    <input type="hidden" id="cfg-laporan-stok-excel-url" value="{{ $exportExcelUrl }}">
    <input type="hidden" id="cfg-laporan-stok-pdf-url" value="{{ $exportPdfUrl }}">
    <input type="hidden" id="cfg-laporan-stok-status-base" value="{{ $statusBaseUrl }}">

    <main>
        <header class="main-header">
            <div class="header-title">
                <h1>Laporan Data Stok</h1>
                <p>Rekap pengajuan permintaan data stok dari cabang: cabang peminta, barang yang diminta, jumlah, dan tanggal permintaan.</p>
            </div>
            <div class="header-actions">
                {{-- [KUIZ-PDF] FRONTEND TRIGGER: Tombol Cetak PDF meneruskan seluruh filter URL aktif (request()->query()) + autoprint=1 ke route exportPdf di tab baru (target="_blank") --}}
                <a href="{{ route($isMasterAdmin ? 'laporan_stok.export.pdf' : 'admin.laporan_stok.export.pdf', array_merge(request()->query(), ['autoprint' => 1])) }}" target="_blank" id="btn-laporan-stok-pdf" class="btn btn-pdf">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                    <span>Cetak PDF</span>
                </a>
                <button type="button" id="btn-laporan-stok-excel" class="btn btn-excel" data-export-url="{{ $exportExcelUrl }}" onclick="unduhExcelLaporanDataStok()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line><line x1="10" y1="9" x2="8" y2="9"></line></svg>
                    <span>Ekspor Excel</span>
                </button>
                <button type="button" id="btn-laporan-stok-tambah" class="btn btn-secondary" onclick="openModalTambahPermintaanStok()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Catat Permintaan</span>
                </button>
            </div>
        </header>

        @if($errors->has('permission'))
            <div style="padding: 12px 16px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 13px; font-weight: 600;">
                {{ $errors->first('permission') }}
            </div>
        @endif

        @if(session('success'))
            <div id="toast-flash-laporan-stok" class="toast-popup toast-success show">{{ session('success') }}</div>
        @endif

        <section class="kpi-grid">
            <div class="kpi-card">
                <span class="kpi-label">Total Pengajuan Permintaan</span>
                <span class="kpi-val">{{ number_format($ringkasan['total_permintaan'], 0, ',', '.') }} Pengajuan</span>
                <span class="kpi-sub">{{ $labelFilter }}</span>
            </div>
            <div class="kpi-card green">
                <span class="kpi-label">Total Kuantitas Diminta</span>
                <span class="kpi-val">{{ number_format($ringkasan['total_unit_diminta'], 0, ',', '.') }} Item</span>
                <span class="kpi-sub">Akumulasi jumlah permintaan barang</span>
            </div>
            <div class="kpi-card green">
                <span class="kpi-label">Total Harga</span>
                <span class="kpi-val" id="total-harga-stok">Rp {{ number_format($ringkasan['total_harga'], 0, ',', '.') }}</span>
                <span class="kpi-sub">Disetujui/Selesai: Rp {{ number_format($ringkasan['total_harga_disetujui'], 0, ',', '.') }} • Ditolak tidak dihitung</span>
            </div>
            <div class="kpi-card indigo">
                <span class="kpi-label">Cabang &amp; Pemohon</span>
                <span class="kpi-val">{{ number_format($ringkasan['jumlah_cabang_peminta'], 0, ',', '.') }} Cabang</span>
                <span class="kpi-sub">{{ number_format($ringkasan['jumlah_pemohon'], 0, ',', '.') }} pemohon tercatat</span>
            </div>
            <div class="kpi-card amber">
                <span class="kpi-label">Status Persetujuan</span>
                <span class="kpi-val">{{ number_format($ringkasan['disetujui'], 0, ',', '.') }} Disetujui</span>
                <span class="kpi-sub">{{ number_format($ringkasan['menunggu'], 0, ',', '.') }} Menunggu • {{ number_format($ringkasan['ditolak'], 0, ',', '.') }} Ditolak</span>
            </div>
        </section>

        <section class="card-box">
            <form method="GET" action="{{ route($routeName) }}" id="form-filter-laporan-stok">
                <div class="filter-grid">
                    <div class="form-group">
                        <label for="inp-lap-stok-q">Cari Pemohon / Barang / No</label>
                        <input type="text" id="inp-lap-stok-q" name="q" value="{{ $filter['q'] }}" placeholder="Budi, Lakban, PRM-..." autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label for="inp-lap-stok-cabang">Cabang Pemohon</label>
                        <select id="inp-lap-stok-cabang" name="cabang" onchange="this.form.submit()">
                            <option value="">-- Semua Cabang --</option>
                            @foreach($daftarCabang as $cab)
                                <option value="{{ $cab->nama_cabang }}" {{ strcasecmp($filter['cabang'], $cab->nama_cabang) === 0 ? 'selected' : '' }}>{{ $cab->nama_cabang }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="inp-lap-stok-barang">Barang Diminta</label>
                        <select id="inp-lap-stok-barang" name="barang" onchange="this.form.submit()">
                            <option value="">-- Semua Barang --</option>
                            @foreach($daftarBarangOpsi as $nmBrg)
                                <option value="{{ $nmBrg }}" {{ strcasecmp($filter['barang'], $nmBrg) === 0 ? 'selected' : '' }}>{{ $nmBrg }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="inp-lap-stok-status">Status Permintaan</label>
                        <select id="inp-lap-stok-status" name="status" onchange="this.form.submit()">
                            <option value="">-- Semua Status --</option>
                            <option value="Menunggu" {{ strcasecmp($filter['status'], 'Menunggu') === 0 ? 'selected' : '' }}>Menunggu</option>
                            <option value="Disetujui" {{ strcasecmp($filter['status'], 'Disetujui') === 0 ? 'selected' : '' }}>Disetujui (ACC)</option>
                            <option value="Selesai" {{ strcasecmp($filter['status'], 'Selesai') === 0 ? 'selected' : '' }}>Selesai</option>
                            <option value="Ditolak" {{ strcasecmp($filter['status'], 'Ditolak') === 0 ? 'selected' : '' }}>Ditolak</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="inp-lap-stok-tahun">Pilih Tahun</label>
                        <select id="inp-lap-stok-tahun" name="tahun" onchange="pilihPeriodeLaporanStok(this.form)">
                            <option value="">-- Semua Tahun --</option>
                            @foreach($daftarTahun as $thn)
                                <option value="{{ $thn }}" {{ $filter['tahun'] === (string) $thn ? 'selected' : '' }}>{{ $thn }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="inp-lap-stok-bulan">Pilih Bulan</label>
                        <select id="inp-lap-stok-bulan" name="bulan" onchange="pilihPeriodeLaporanStok(this.form)">
                            <option value="">-- Semua Bulan --</option>
                            @foreach(['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $i => $namaBulan)
                                <option value="{{ $i + 1 }}" {{ $filter['bulan'] === (string) ($i + 1) ? 'selected' : '' }}>{{ $namaBulan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="inp-lap-stok-minggu">Pilih Minggu</label>
                        <select id="inp-lap-stok-minggu" name="minggu" onchange="pilihPeriodeLaporanStok(this.form)">
                            <option value="">-- Semua Minggu --</option>
                            @foreach([1 => 'Minggu 1 (tgl 1-7)', 2 => 'Minggu 2 (tgl 8-14)', 3 => 'Minggu 3 (tgl 15-21)', 4 => 'Minggu 4 (tgl 22-28)', 5 => 'Minggu 5 (tgl 29-akhir)'] as $nomorMinggu => $labelMinggu)
                                <option value="{{ $nomorMinggu }}" {{ $filter['minggu'] === (string) $nomorMinggu ? 'selected' : '' }}>{{ $labelMinggu }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="inp-lap-stok-dari">Dari Tanggal</label>
                        <input type="date" id="inp-lap-stok-dari" name="dari" value="{{ $filter['dari'] }}" onchange="kosongkanPilihanPeriodeLaporanStok()">
                    </div>
                    <div class="form-group">
                        <label for="inp-lap-stok-sampai">Sampai Tanggal</label>
                        <input type="date" id="inp-lap-stok-sampai" name="sampai" value="{{ $filter['sampai'] }}" onchange="kosongkanPilihanPeriodeLaporanStok()">
                    </div>
                </div>

                <div class="filter-actions">
                    <div class="preset-pills">
                        @php
                            $periodeCepat = [
                                'Hari Ini'        => [now(), now()],
                                'Minggu Ini'      => [now()->startOfWeek(), now()->endOfWeek()],
                                'Minggu Lalu'     => [now()->subWeek()->startOfWeek(), now()->subWeek()->endOfWeek()],
                                '7 Hari Terakhir' => [now()->subDays(6), now()],
                                'Bulan Ini'       => [now()->startOfMonth(), now()],
                                'Bulan Lalu'      => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
                                'Tahun Ini'       => [now()->startOfYear(), now()],
                            ];
                            $filterTetap = array_filter(\Illuminate\Support\Arr::only($filter, ['q', 'cabang', 'barang', 'status']), fn ($nilai) => $nilai !== '');
                        @endphp
                        <span style="font-size: 12px; font-weight: 700; color: #64748b; margin-right: 4px;">Cepat:</span>
                        @foreach($periodeCepat as $labelCepat => [$mulaiCepat, $akhirCepat])
                            <a href="{{ route($routeName, $filterTetap + ['dari' => $mulaiCepat->toDateString(), 'sampai' => $akhirCepat->toDateString()]) }}" class="pill-btn {{ ($filter['dari'] === $mulaiCepat->toDateString() && $filter['sampai'] === $akhirCepat->toDateString()) ? 'active' : '' }}">{{ $labelCepat }}</a>
                        @endforeach
                        <a href="{{ route($routeName) }}" class="pill-btn {{ empty(array_filter(array_diff_key($filter, ['cakupan' => '']))) ? 'active' : '' }}">Semua</a>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <a href="{{ route($routeName) }}" class="btn btn-sm">Reset</a>
                        <button type="submit" class="btn btn-primary btn-sm">Terapkan Filter</button>
                    </div>
                </div>
            </form>
        </section>

        <section class="card-box">
            <div class="section-head">
                <div>
                    <h2>Daftar Pengajuan Permintaan Data Stok</h2>
                    <p>Menampilkan pemohon, asal cabang, barang stok beserta jumlah &amp; satuan yang diminta, serta tanggal permintaan.</p>
                </div>
                <span id="badge-jumlah-lap-stok" class="badge badge-chip">{{ number_format($permintaanRows->total(), 0, ',', '.') }} Pengajuan</span>
            </div>

            <div class="table-container">
                <table class="data-table" id="tabel-laporan-data-stok">
                    <thead>
                        <tr>
                            <th style="width: 48px; text-align: center;">No</th>
                            <th>No. Pengajuan</th>
                            <th>Pemohon (Siapa)</th>
                            <th>Cabang Pemohon</th>
                            <th>Barang Diminta &amp; Jumlah</th>
                            <th style="text-align: right;">Harga Satuan</th>
                            <th style="text-align: right;">Total Harga</th>
                            <th>Tanggal Minta</th>
                            <th>Status</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-laporan-stok">
                        @forelse($permintaanRows as $idx => $item)
                            @php
                                $noUrut = (($permintaanRows->currentPage() - 1) * $permintaanRows->perPage()) + $idx + 1;
                                $stLow = strtolower((string) $item['status']);
                                $badgeStClass = in_array($stLow, ['disetujui', 'selesai'], true)
                                    ? 'badge-disetujui'
                                    : ($stLow === 'ditolak' ? 'badge-ditolak' : 'badge-menunggu');
                            @endphp
                            <tr>
                                <td style="text-align: center; font-weight: 700; color: #64748b;">{{ $noUrut }}</td>
                                <td>
                                    <div class="mono-code">{{ $item['nomor_pengajuan'] }}</div>
                                    <div style="margin-top: 3px;"><span class="badge badge-sumber">{{ $item['sumber'] }}</span></div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a;">{{ $item['pemohon'] }}</div>
                                    @if($item['divisi'] !== '-')
                                        <div style="font-size: 11.5px; color: #64748b;">Divisi: {{ $item['divisi'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-cabang">{{ $item['cabang'] }}</span>
                                    @if($item['ruangan'] !== '-')
                                        <div style="font-size: 11px; color: #64748b; margin-top: 3px;">{{ $item['ruangan'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a;">
                                        {{ $item['nama_barang'] }}
                                        <span class="qty-highlight"> — {{ number_format($item['jumlah'], 0, ',', '.') }} {{ $item['satuan'] !== '-' ? $item['satuan'] : 'Unit' }}</span>
                                        @if(!empty($item['jumlah_disetujui']) && in_array($stLow, ['disetujui', 'selesai'], true))
                                            <span style="color:#047857;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:6px;padding:1px 6px;font-size:11.5px;font-weight:800;margin-left:5px;">
                                                ACC: {{ number_format($item['jumlah_disetujui'], 0, ',', '.') }} {{ $item['satuan'] !== '-' ? $item['satuan'] : 'Unit' }}
                                            </span>
                                        @endif
                                    </div>
                                    @if($item['stok_saat_ini'] !== null)
                                        <div class="sisa-stok-tag">
                                            Sisa stok gudang: <strong style="color: {{ (int) $item['stok_saat_ini'] <= 0 ? '#dc2626' : '#0f172a' }};">{{ number_format($item['stok_saat_ini'], 0, ',', '.') }} {{ $item['satuan'] !== '-' ? $item['satuan'] : '' }}</strong>
                                            @if((int) $item['stok_saat_ini'] <= 0 && $stLow === 'menunggu')
                                                • <span style="color: #dc2626; font-weight: 800;">Stok 0 (Tidak Bisa ACC)</span>
                                            @elseif($item['stok_sudah_dipotong'])
                                                • <span style="color: #059669; font-weight: 700;">Stok terpotong</span>
                                            @endif
                                        </div>
                                    @elseif($item['keterangan'] !== '-')
                                        <div class="sisa-stok-tag">{{ \Illuminate\Support\Str::limit($item['keterangan'], 55) }}</div>
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    {{ $item['harga_satuan'] > 0 ? 'Rp ' . number_format($item['harga_satuan'], 0, ',', '.') : '-' }}
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-weight: 800; color: {{ $stLow === 'ditolak' ? '#94a3b8' : '#065f46' }}; {{ $stLow === 'ditolak' ? 'text-decoration: line-through;' : '' }}">
                                    {{ $item['total_harga'] > 0 ? 'Rp ' . number_format($item['total_harga'], 0, ',', '.') : '-' }}
                                </td>
                                <td style="white-space: nowrap;">
                                    <div style="font-weight: 700; color: #0f172a;">{{ $item['tanggal_label'] }}</div>
                                    @if($item['waktu_input'] !== '')
                                        <div style="font-size: 11px; color: #64748b;">{{ $item['waktu_input'] }} WIB</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $badgeStClass }}">{{ $item['status'] === 'Disetujui' ? 'Disetujui (ACC)' : $item['status'] }}</span>
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <button type="button" class="btn btn-sm" data-permintaan="{{ json_encode($item, JSON_UNESCAPED_UNICODE) }}" onclick="bukaModalDetailPermintaan(this)">
                                        Lihat Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 40px 18px; color: #64748b;">
                                    <div style="font-size: 14px; font-weight: 700; color: #334155; margin-bottom: 4px;">Belum ada data pengajuan permintaan data stok</div>
                                    <div style="font-size: 12.5px;">Permintaan yang masuk dari APK Mobile atau dicatat melalui tombol <strong>+ Catat Permintaan</strong> akan otomatis muncul di sini.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($permintaanRows->hasPages())
                <div class="custom-pagination-wrap">
                    {{ $permintaanRows->links('pagination::tailwind') }}
                </div>
            @endif
        </section>
    </main>

    <div id="modalTambahPermintaanStok" class="modal-backdrop">
        <div class="modal-container">
            <div class="modal-header">
                <h3>Catat Pengajuan Permintaan Data Stok</h3>
                <button type="button" class="btn-close-modal" onclick="closeModalTambahPermintaanStok()">&times;</button>
            </div>
            <form id="form-tambah-permintaan-stok" action="{{ $storeUrl }}" method="POST">
                @csrf
                <div class="modal-body">
                    @php
                        $__pisahCabangLapStok = \App\Models\Cabang::pisahkanHeadOfficeDanCabang($daftarCabang);
                        $__hoLapStok = $__pisahCabangLapStok['head_office'];
                        $__cabangRegulerLapStok = $__pisahCabangLapStok['cabangs'];
                    @endphp
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="inp_minta_cabang">Cabang / Lokasi Peminta <span style="color: #dc2626;">*</span></label>
                            <select id="inp_minta_cabang" name="cabang" required>
                                <option value="">-- Pilih Head Office / Cabang --</option>
                                @if($__hoLapStok)
                                    <optgroup label="Kantor Pusat (Berdiri Sendiri)">
                                        <option value="{{ $__hoLapStok->nama_cabang }}">{{ $__hoLapStok->nama_cabang }}</option>
                                    </optgroup>
                                @endif
                                <optgroup label="Daftar Cabang">
                                    @foreach($__cabangRegulerLapStok as $cab)
                                        <option value="{{ $cab->nama_cabang }}">{{ $cab->nama_cabang }}</option>
                                    @endforeach
                                </optgroup>
                            </select>
                            <span style="font-size: 11px; color: #64748b;">Permintaan stok langsung dicatat atas nama cabang terpilih.</span>
                        </div>
                        <div class="form-group">
                            <label for="inp_minta_tanggal">Tanggal Permintaan <span style="color: #dc2626;">*</span></label>
                            <input type="date" id="inp_minta_tanggal" name="tanggal_pengajuan" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;flex-wrap:wrap;">
                            <label style="margin:0;">Daftar Barang Stok yang Diminta <span style="color: #dc2626;">*</span> <span style="color:#64748b;font-weight:500;">(Bisa lebih dari 1 item sekaligus)</span></label>
                            <button type="button" class="btn btn-primary btn-sm" onclick="tambahBarisItemPermintaanStok()">+ Tambah Item</button>
                        </div>
                        <div id="daftar-item-permintaan-stok" style="display:flex;flex-direction:column;gap:10px;"></div>
                    </div>

                    <template id="tpl-opsi-master-stok-permintaan">
                        <option value="">-- Ketik Manual / Pilih Barang Data Stok --</option>
                        @foreach($daftarStokMaster as $stItem)
                            <option value="{{ $stItem->id }}" data-nama="{{ $stItem->nama_barang }}" data-satuan="{{ $stItem->satuan }}" data-stok="{{ (int) $stItem->jumlah }}">
                                {{ $stItem->nama_barang }} (Sisa: {{ number_format((int) $stItem->jumlah, 0, ',', '.') }} {{ $stItem->satuan !== '-' ? $stItem->satuan : '' }})
                            </option>
                        @endforeach
                    </template>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="inp_minta_prioritas">Prioritas</label>
                            <select id="inp_minta_prioritas" name="prioritas">
                                <option value="Normal">Normal</option>
                                <option value="Mendesak">Mendesak / Urgent</option>
                                <option value="Rendah">Rendah</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="inp_minta_status">Status Awal</label>
                            <select id="inp_minta_status" name="status">
                                <option value="Menunggu">Menunggu Verifikasi</option>
                                <option value="Disetujui">Langsung Disetujui (ACC &amp; Potong Stok)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="inp_minta_keterangan">Keterangan / Keperluan</label>
                        <textarea id="inp_minta_keterangan" name="keterangan" rows="2" maxlength="500" placeholder="Keperluan pengiriman cabang / catatan tambahan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeModalTambahPermintaanStok()">Batal</button>
                    <button type="submit" id="btn-submit-permintaan-stok" class="btn btn-secondary">Simpan Permintaan</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalDetailPermintaanStok" class="modal-backdrop">
        <div class="modal-container">
            <div class="modal-header">
                <h3>Detail Pengajuan Permintaan Stok</h3>
                <button type="button" class="btn-close-modal" onclick="tutupModalDetailPermintaan()">&times;</button>
            </div>
            <div class="modal-body" id="body-detail-permintaan-stok"></div>
            <div class="modal-footer" id="footer-detail-permintaan-stok">
                <button type="button" class="btn" onclick="tutupModalDetailPermintaan()">Tutup</button>
            </div>
        </div>
    </div>

    <div id="toast-lap-stok" class="toast-popup toast-warning"></div>

    <script>
        (function () {
            let timerToast = null;
            let sedangExport = false;
            let itemDetailAktif = null;

            function escapeHtml(txt) {
                return String(txt === null || txt === undefined ? '' : txt)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function tampilkanToast(pesan, tipe) {
                const el = document.getElementById('toast-lap-stok');
                if (!el) return;
                el.className = 'toast-popup ' + (tipe === 'success' ? 'toast-success' : (tipe === 'error' ? 'toast-error' : 'toast-warning'));
                el.textContent = pesan;
                el.classList.add('show');
                if (timerToast) clearTimeout(timerToast);
                timerToast = setTimeout(function () {
                    el.classList.remove('show');
                }, 3400);
            }

            function ekstrakNamaFileHeader(disposition) {
                const raw = String(disposition || '');
                const utf8Match = raw.match(/filename\*=UTF-8''([^;]+)/i);
                if (utf8Match && utf8Match[1]) return decodeURIComponent(utf8Match[1]);
                const plainMatch = raw.match(/filename="?([^";]+)"?/i);
                return plainMatch && plainMatch[1] ? plainMatch[1] : '';
            }

            let counterBarisItemStok = 0;

            function segarkanTombolHapusBarisItem() {
                const container = document.getElementById('daftar-item-permintaan-stok');
                if (!container) return;
                const rows = container.querySelectorAll('.row-item-permintaan');
                rows.forEach(function (row, idx) {
                    const lbl = row.querySelector('.lbl-nomor-item-stok');
                    if (lbl) lbl.textContent = 'Item #' + (idx + 1);
                    const btnDel = row.querySelector('.btn-hapus-item-stok');
                    if (btnDel) btnDel.style.display = rows.length > 1 ? 'inline-flex' : 'none';
                });
            }

            window.tambahBarisItemPermintaanStok = function () {
                const container = document.getElementById('daftar-item-permintaan-stok');
                const tpl = document.getElementById('tpl-opsi-master-stok-permintaan');
                if (!container) return;
                const idx = counterBarisItemStok++;
                const opsiHtml = tpl ? tpl.innerHTML : '<option value="">-- Pilih Barang --</option>';

                const row = document.createElement('div');
                row.className = 'row-item-permintaan';
                row.style.cssText = 'border:1px solid #cbd5e1;border-radius:10px;padding:10px 12px;background:#f8fafc;display:flex;flex-direction:column;gap:8px;';
                row.innerHTML =
                    '\x3cdiv style="display:flex;align-items:center;justify-content:space-between;gap:8px;"\x3e' +
                        '\x3cspan class="lbl-nomor-item-stok" style="font-size:11.5px;font-weight:800;color:#1a4f91;"\x3eItem #1\x3c/span\x3e' +
                        '\x3cbutton type="button" class="btn-hapus-item-stok" onclick="hapusBarisItemPermintaanStok(this)" style="border:1px solid #fecaca;background:#fee2e2;color:#b91c1c;border-radius:6px;padding:2px 8px;font-size:11px;font-weight:700;cursor:pointer;"\x3eHapus\x3c/button\x3e' +
                    '\x3c/div\x3e' +
                    '\x3cdiv class="form-group" style="margin:0;"\x3e' +
                        '\x3cselect name="items[' + idx + '][data_stok_id]" class="sel-item-master-stok" onchange="pilihMasterStokBaris(this)"\x3e' + opsiHtml + '\x3c/select\x3e' +
                    '\x3c/div\x3e' +
                    '\x3cdiv class="form-grid-2"\x3e' +
                        '\x3cdiv class="form-group" style="margin:0;"\x3e' +
                            '\x3cinput type="text" name="items[' + idx + '][nama_barang]" class="inp-item-nama-stok" required maxlength="255" placeholder="Nama barang (mis. Lakban Dmk)"\x3e' +
                        '\x3c/div\x3e' +
                        '\x3cdiv class="form-grid-2"\x3e' +
                            '\x3cdiv class="form-group" style="margin:0;"\x3e' +
                                '\x3cinput type="number" name="items[' + idx + '][unit_jumlah]" class="inp-item-jumlah-stok" required min="1" step="1" value="1" placeholder="Jumlah"\x3e' +
                            '\x3c/div\x3e' +
                            '\x3cdiv class="form-group" style="margin:0;"\x3e' +
                                '\x3cinput type="text" name="items[' + idx + '][satuan]" class="inp-item-satuan-stok" maxlength="50" placeholder="Satuan"\x3e' +
                            '\x3c/div\x3e' +
                        '\x3c/div\x3e' +
                    '\x3c/div\x3e';

                container.appendChild(row);
                segarkanTombolHapusBarisItem();
            };

            window.hapusBarisItemPermintaanStok = function (btnEl) {
                const row = btnEl ? btnEl.closest('.row-item-permintaan') : null;
                if (row) row.remove();
                segarkanTombolHapusBarisItem();
            };

            window.pilihMasterStokBaris = function (selEl) {
                if (!selEl) return;
                const row = selEl.closest('.row-item-permintaan');
                if (!row) return;
                const opt = selEl.options[selEl.selectedIndex];
                const namaInp = row.querySelector('.inp-item-nama-stok');
                const satuanInp = row.querySelector('.inp-item-satuan-stok');
                if (opt && opt.value) {
                    if (namaInp) namaInp.value = opt.getAttribute('data-nama') || '';
                    if (satuanInp) satuanInp.value = opt.getAttribute('data-satuan') || '';
                }
            };

            window.openModalTambahPermintaanStok = function () {
                const modal = document.getElementById('modalTambahPermintaanStok');
                const form = document.getElementById('form-tambah-permintaan-stok');
                if (form) form.reset();
                const container = document.getElementById('daftar-item-permintaan-stok');
                if (container) {
                    container.innerHTML = '';
                    counterBarisItemStok = 0;
                    window.tambahBarisItemPermintaanStok();
                }
                const tglEl = document.getElementById('inp_minta_tanggal');
                if (tglEl && !tglEl.value) {
                    const skrg = new Date();
                    const m = String(skrg.getMonth() + 1).padStart(2, '0');
                    const d = String(skrg.getDate()).padStart(2, '0');
                    tglEl.value = skrg.getFullYear() + '-' + m + '-' + d;
                }
                if (modal) modal.classList.add('show');
            };

            window.closeModalTambahPermintaanStok = function () {
                const modal = document.getElementById('modalTambahPermintaanStok');
                if (modal) modal.classList.remove('show');
            };

            function formatRupiahStok(nilai) {
                const angka = Number(nilai || 0);
                return angka > 0 ? 'Rp ' + Math.round(angka).toLocaleString('id-ID') : '-';
            }

            window.pilihPeriodeLaporanStok = function (form) {
                document.getElementById('inp-lap-stok-dari').value = '';
                document.getElementById('inp-lap-stok-sampai').value = '';
                form.submit();
            };

            window.kosongkanPilihanPeriodeLaporanStok = function () {
                ['tahun', 'bulan', 'minggu'].forEach(function (nama) {
                    document.getElementById('inp-lap-stok-' + nama).value = '';
                });
            };

            window.bukaModalDetailPermintaan = function (btnEl) {
                if (!btnEl) return;
                let item = null;
                try {
                    item = JSON.parse(btnEl.getAttribute('data-permintaan') || 'null');
                } catch (e) {
                    item = null;
                }
                if (!item) return;
                itemDetailAktif = item;

                const bodyEl = document.getElementById('body-detail-permintaan-stok');
                const footerEl = document.getElementById('footer-detail-permintaan-stok');
                if (!bodyEl || !footerEl) return;

                const satTampil = item.satuan && item.satuan !== '-' ? item.satuan : 'Unit';
                const qtyDiminta = Math.max(1, Number(item.jumlah || 1));
                const stokSaatIni = (item.stok_saat_ini !== null && item.stok_saat_ini !== undefined) ? Number(item.stok_saat_ini) : null;
                const melebihiStok = stokSaatIni !== null && qtyDiminta > stokSaatIni;
                const sisaStokHtml = stokSaatIni !== null
                    ? escapeHtml(String(stokSaatIni)) + ' ' + escapeHtml(satTampil) + (item.stok_sudah_dipotong ? ' (Sudah dipotong)' : '')
                    : 'Item non-katalog / belum tertaut Data Stok';

                const isMenunggu = String(item.status || '').toLowerCase() === 'menunggu';
                const stokKosong = stokSaatIni !== null && stokSaatIni <= 0;
                const defaultAccLap = (stokSaatIni !== null && stokSaatIni > 0) ? Math.min(qtyDiminta, stokSaatIni) : qtyDiminta;
                const jumlahAccInputHtml = isMenunggu
                    ? (stokKosong
                        ? '<div class="detail-box-item full" style="border-left: 4px solid #dc2626; background: #fef2f2;">' +
                              '<div class="detail-box-label" style="color:#991b1b;">Stok Habis (0) — Tidak Dapat Di-ACC</div>' +
                              '<div style="font-size:12.5px;color:#b91c1c;font-weight:700;margin-top:4px;">⛔ Sisa stok gudang saat ini 0 ' + escapeHtml(satTampil) + '. Pengajuan ini tidak dapat di-ACC sebelum stok diisi ulang (restok).</div>' +
                          '</div>'
                        : '<div class="detail-box-item full" style="border-left: 3px solid #059669; background: #f0fdf4;">' +
                              '<div class="detail-box-label" style="color:#065f46;">Jumlah Barang Disetujui (ACC Admin)</div>' +
                              '<div style="display:flex;align-items:center;gap:8px;margin-top:6px;flex-wrap:wrap;">' +
                                  '<input type="number" id="inp-jumlah-disetujui-lap-stok" min="1" step="1" value="' + escapeHtml(String(defaultAccLap)) + '" style="width:120px;padding:7px 10px;border:1.5px solid #10b981;border-radius:8px;font-size:14px;font-weight:800;color:#065f46;background:#fff;font-family:inherit;">' +
                                  '<span style="font-size:13px;font-weight:700;color:#065f46;">' + escapeHtml(satTampil) + '</span>' +
                                  '<span style="font-size:11.5px;color:#047857;">(Diminta: ' + escapeHtml(String(qtyDiminta)) + ' ' + escapeHtml(satTampil) + ')</span>' +
                              '</div>' +
                              (melebihiStok ? '<div style="font-size:11.5px;margin-top:6px;color:#b45309;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:5px 8px;">⚠ Permintaan melebihi sisa stok gudang (' + escapeHtml(String(stokSaatIni)) + ' ' + escapeHtml(satTampil) + '). Silakan tentukan jumlah barang yang ingin di-ACC.</div>' : '<div style="font-size:11px;color:#047857;margin-top:4px;">Stok gudang akan berkurang sesuai jumlah ACC yang diisi Admin.</div>') +
                          '</div>')
                    : (item.jumlah_disetujui !== null && item.jumlah_disetujui !== undefined
                        ? '<div class="detail-box-item full" style="border-left: 3px solid #059669; background: #f0fdf4;"><div class="detail-box-label" style="color:#065f46;">Jumlah Disetujui Admin (ACC)</div><div class="detail-box-val" style="color:#047857;">' + escapeHtml(String(item.jumlah_disetujui)) + ' ' + escapeHtml(satTampil) + ' <span style="font-size:12px;color:#64748b;font-weight:600;">(dari ' + escapeHtml(String(qtyDiminta)) + ' ' + escapeHtml(satTampil) + ' diminta)</span></div></div>'
                        : '');
                const catatanInputHtml = isMenunggu
                    ? '<div class="detail-box-item full"><div class="detail-box-label">Catatan Admin (Opsional untuk ACC / Tolak)</div><input type="text" id="inp-catatan-verifikasi-lap-stok" value="' + escapeHtml(item.catatan_admin || '') + '" placeholder="Tambahkan catatan persetujuan atau alasan penolakan..." style="width:100%;margin-top:4px;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;font-family:inherit;"></div>'
                    : (item.catatan_admin ? '<div class="detail-box-item full"><div class="detail-box-label">Catatan Admin</div><div class="detail-box-val" style="font-weight:500;">' + escapeHtml(item.catatan_admin) + '</div></div>' : '');

                bodyEl.innerHTML =
                    '<div class="detail-box-grid">' +
                        '<div class="detail-box-item"><div class="detail-box-label">No. Pengajuan</div><div class="detail-box-val" style="color:#1a4f91;">' + escapeHtml(item.nomor_pengajuan) + '</div></div>' +
                        '<div class="detail-box-item"><div class="detail-box-label">Status &amp; Sumber</div><div class="detail-box-val">' + escapeHtml(item.status) + ' • ' + escapeHtml(item.sumber) + '</div></div>' +
                        '<div class="detail-box-item"><div class="detail-box-label">Cabang / Peminta</div><div class="detail-box-val">' + escapeHtml(item.cabang) + '</div></div>' +
                        '<div class="detail-box-item"><div class="detail-box-label">Tanggal Permintaan</div><div class="detail-box-val">' + escapeHtml(item.tanggal_label) + (item.waktu_input ? ' (' + escapeHtml(item.waktu_input) + ' WIB)' : '') + '</div></div>' +
                        '<div class="detail-box-item"><div class="detail-box-label">Barang Diminta</div><div class="detail-box-val">' + escapeHtml(item.nama_barang) + ' — ' + escapeHtml(String(item.jumlah)) + ' ' + escapeHtml(satTampil) + '</div></div>' +
                        '<div class="detail-box-item"><div class="detail-box-label">Sisa Stok Gudang</div><div class="detail-box-val" style="color:' + (stokKosong ? '#dc2626' : '#0f172a') + ';">' + sisaStokHtml + '</div></div>' +
                        '<div class="detail-box-item"><div class="detail-box-label">Harga Satuan</div><div class="detail-box-val">' + formatRupiahStok(item.harga_satuan) + '</div></div>' +
                        '<div class="detail-box-item"><div class="detail-box-label">Total Harga</div><div class="detail-box-val" style="color:#065f46;">' + formatRupiahStok(item.total_harga) + '</div></div>' +
                        '<div class="detail-box-item"><div class="detail-box-label">Prioritas</div><div class="detail-box-val">' + escapeHtml(item.prioritas) + '</div></div>' +
                        '<div class="detail-box-item"><div class="detail-box-label">Catatan Pemohon</div><div class="detail-box-val" style="font-weight:500;">' + escapeHtml(item.pemohon) + '</div></div>' +
                        '<div class="detail-box-item full"><div class="detail-box-label">Keterangan / Keperluan</div><div class="detail-box-val" style="font-weight:500;">' + escapeHtml(item.keterangan || '-') + '</div></div>' +
                        jumlahAccInputHtml +
                        catatanInputHtml +
                    '</div>';

                if (isMenunggu) {
                    const btnAccHtml = stokKosong
                        ? '<button type="button" class="btn btn-sm" disabled title="Stok saat ini 0 — tidak dapat di-ACC" style="background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;cursor:not-allowed;opacity:0.85;">⛔ Stok 0 — Tidak Bisa ACC</button>'
                        : '<button type="button" class="btn btn-secondary btn-sm" onclick="verifikasiPermintaanLapStok(\'Disetujui\')">Terima (ACC)</button>';
                    footerEl.innerHTML =
                        '<button type="button" class="btn btn-pdf btn-sm" onclick="verifikasiPermintaanLapStok(\'Ditolak\')">Tolak</button>' +
                        btnAccHtml +
                        '<button type="button" class="btn btn-sm" onclick="tutupModalDetailPermintaan()">Tutup</button>';
                } else {
                    footerEl.innerHTML = '<button type="button" class="btn" onclick="tutupModalDetailPermintaan()">Tutup</button>';
                }

                const modal = document.getElementById('modalDetailPermintaanStok');
                if (modal) modal.classList.add('show');
            };

            window.tutupModalDetailPermintaan = function () {
                const modal = document.getElementById('modalDetailPermintaanStok');
                if (modal) modal.classList.remove('show');
                itemDetailAktif = null;
            };

            window.verifikasiPermintaanLapStok = async function (statusBaru) {
                if (!itemDetailAktif || !itemDetailAktif.id) return;
                const baseUrl = document.getElementById('cfg-laporan-stok-status-base')?.value || '';
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const catatan = document.getElementById('inp-catatan-verifikasi-lap-stok')?.value || '';
                if (!baseUrl) return;

                const payload = { status: statusBaru, catatan_admin: catatan };
                if (statusBaru === 'Disetujui') {
                    const jmlAccEl = document.getElementById('inp-jumlah-disetujui-lap-stok');
                    if (jmlAccEl) {
                        const jmlAccVal = parseInt(jmlAccEl.value, 10);
                        if (isNaN(jmlAccVal) || jmlAccVal < 1) {
                            tampilkanToast('Jumlah barang yang disetujui (ACC) minimal 1.', 'error');
                            jmlAccEl.focus();
                            return;
                        }
                        payload.jumlah_disetujui = jmlAccVal;
                    }
                }

                try {
                    const res = await fetch(baseUrl + '/' + itemDetailAktif.id + '/status', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': csrf
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json().catch(function () { return {}; });
                    if (!res.ok || !data.success) {
                        tampilkanToast((data && data.message) ? data.message : 'Gagal memperbarui status permintaan.', 'error');
                        return;
                    }
                    window.tutupModalDetailPermintaan();
                    tampilkanToast(data.message || 'Status permintaan berhasil diperbarui.', 'success');
                    setTimeout(function () { window.location.reload(); }, 650);
                } catch (err) {
                    tampilkanToast('Terjadi kesalahan jaringan saat memverifikasi permintaan.', 'error');
                }
            };

            window.unduhExcelLaporanDataStok = async function () {
                if (sedangExport) return;
                const btn = document.getElementById('btn-laporan-stok-excel');
                const baseUrl = btn?.getAttribute('data-export-url') || document.getElementById('cfg-laporan-stok-excel-url')?.value || '';
                if (!btn || !baseUrl) return;

                const htmlAsli = btn.innerHTML;
                sedangExport = true;
                btn.disabled = true;
                btn.style.opacity = '0.8';
                btn.style.cursor = 'wait';
                btn.innerHTML = '<span class="stok-spinner"></span><span>Menyiapkan Excel...</span>';

                try {
                    const targetUrl = new URL(baseUrl, window.location.origin);
                    const paramsMap = {
                        q: document.getElementById('inp-lap-stok-q')?.value || '',
                        cabang: document.getElementById('inp-lap-stok-cabang')?.value || '',
                        barang: document.getElementById('inp-lap-stok-barang')?.value || '',
                        status: document.getElementById('inp-lap-stok-status')?.value || '',
                        dari: document.getElementById('inp-lap-stok-dari')?.value || '',
                        sampai: document.getElementById('inp-lap-stok-sampai')?.value || '',
                        tahun: document.getElementById('inp-lap-stok-tahun')?.value || '',
                        bulan: document.getElementById('inp-lap-stok-bulan')?.value || '',
                        minggu: document.getElementById('inp-lap-stok-minggu')?.value || ''
                    };
                    Object.keys(paramsMap).forEach(function (k) {
                        const v = String(paramsMap[k] || '').trim();
                        if (v !== '') targetUrl.searchParams.set(k, v);
                    });

                    const resp = await fetch(targetUrl.toString(), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const contentType = (resp.headers.get('Content-Type') || '').toLowerCase();
                    if (!resp.ok || contentType.includes('application/json')) {
                        let msg = 'Gagal mengekspor Excel Laporan Data Stok.';
                        try {
                            const j = await resp.json();
                            if (j && j.message) msg = j.message;
                        } catch (e) {}
                        throw new Error(msg);
                    }

                    const blob = await resp.blob();
                    const namaFile = ekstrakNamaFileHeader(resp.headers.get('Content-Disposition')) || 'Laporan_Data_Stok_Permintaan.xlsx';
                    const objUrl = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = objUrl;
                    a.download = namaFile;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    setTimeout(function () { window.URL.revokeObjectURL(objUrl); }, 2500);

                    tampilkanToast('File Excel Laporan Data Stok berhasil diunduh & dicatat ke riwayat.', 'success');
                } catch (err) {
                    tampilkanToast(err && err.message ? err.message : 'Gagal mengekspor file Excel.', 'error');
                } finally {
                    sedangExport = false;
                    btn.disabled = false;
                    btn.style.opacity = '1';
                    btn.style.cursor = 'pointer';
                    btn.innerHTML = htmlAsli;
                }
            };

            window.__refreshLaporanDataStokLive = function (freshDoc) {
                if (!freshDoc) return false;
                const curMain = document.querySelector('main');
                const newMain = freshDoc.querySelector('main');
                if (!curMain || !newMain) return false;

                const curKpi = curMain.querySelector('section.kpi-grid');
                const newKpi = newMain.querySelector('section.kpi-grid');
                if (curKpi && newKpi) curKpi.innerHTML = newKpi.innerHTML;

                const curTbody = document.getElementById('tbody-laporan-stok');
                const newTbody = freshDoc.getElementById('tbody-laporan-stok');
                if (curTbody && newTbody) curTbody.innerHTML = newTbody.innerHTML;

                const curBadge = document.getElementById('badge-jumlah-lap-stok');
                const newBadge = freshDoc.getElementById('badge-jumlah-lap-stok');
                if (curBadge && newBadge) curBadge.textContent = newBadge.textContent;

                const curPag = curMain.querySelector('.custom-pagination-wrap');
                const newPag = newMain.querySelector('.custom-pagination-wrap');
                if (curPag && newPag) {
                    curPag.innerHTML = newPag.innerHTML;
                } else if (curPag && !newPag) {
                    curPag.remove();
                } else if (!curPag && newPag) {
                    const lastCard = curMain.querySelector('section.card-box:last-of-type');
                    if (lastCard) lastCard.appendChild(newPag.cloneNode(true));
                }

                return true;
            };

            document.addEventListener('DOMContentLoaded', function () {
                [
                    ['modalTambahPermintaanStok', window.closeModalTambahPermintaanStok],
                    ['modalDetailPermintaanStok', window.tutupModalDetailPermintaan]
                ].forEach(function (pair) {
                    const el = document.getElementById(pair[0]);
                    if (el) {
                        el.addEventListener('click', function (e) {
                            if (e.target === el) pair[1]();
                        });
                    }
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        window.closeModalTambahPermintaanStok();
                        window.tutupModalDetailPermintaan();
                    }
                });
                const flash = document.getElementById('toast-flash-laporan-stok');
                if (flash) {
                    setTimeout(function () { flash.classList.remove('show'); }, 3500);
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
</body>

</html>
