<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pembayaran Sewa Bangunan - Sistem {{ $isMasterAdmin ? 'Master Admin' : 'Admin' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <style>
        :root {
            --primary-color: #1a4f91;
            --secondary-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --bg-light: #f8fafc;
            --text-color: #0f172a;
            --border-color: rgba(0, 0, 0, 0.12);
            --sidebar-width: 270px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; background: var(--bg-light); color: var(--text-color); display: flex; min-height: 100vh; overflow-x: hidden; }
        main { margin-left: var(--sidebar-width); padding: calc(var(--psb-nav-h, 74px) + 20px) 30px 28px; width: calc(100% - var(--sidebar-width)); display: flex; flex-direction: column; gap: 18px; }
        .psb-navbar { position: fixed; top: var(--kend-promo-bar-h, 0px); left: var(--sidebar-width); right: 0; z-index: 95; background: rgba(255,255,255,0.96); backdrop-filter: blur(10px); border-bottom: 1px solid #e2e8f0; box-shadow: 0 4px 16px rgba(15,23,42,0.06); padding: 12px 30px; display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
        .psb-brand { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .psb-title { font-size: 17.5px; font-weight: 800; color: var(--primary-color); }
        .live-pill { display: inline-flex; align-items: center; gap: 7px; padding: 5px 11px; border-radius: 999px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; font-size: 11.5px; font-weight: 700; }
        .live-dot { width: 8px; height: 8px; border-radius: 50%; background: #10b981; }
        .subnav-tabs { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .btn-subtab { display: inline-flex; align-items: center; gap: 8px; padding: 9px 14px; border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; color: #1e293b; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; transition: 0.18s ease; }
        .btn-subtab:hover { border-color: var(--primary-color); color: var(--primary-color); }
        .btn-subtab.active { background: var(--primary-color); color: #fff; border-color: var(--primary-color); }
        .subtab-badge { display: inline-flex; align-items: center; justify-content: center; min-width: 24px; height: 21px; padding: 0 7px; border-radius: 999px; font-size: 11.5px; font-weight: 800; background: #f1f5f9; color: #475569; }
        .btn-subtab.active .subtab-badge { background: rgba(255,255,255,0.22); color: #fff; }
        .main-header { background: #fff; border: 1px solid var(--border-color); border-radius: 14px; padding: 14px 20px; box-shadow: 0 2px 8px rgba(15,23,42,0.04); }
        .main-header p { font-size: 13px; color: #64748b; font-weight: 500; line-height: 1.5; }
        .alert-toast { padding: 12px 16px; border-radius: 10px; background: #ecfdf5; border: 1px solid #a7f3d0; border-left: 4px solid #10b981; color: #065f46; font-size: 13px; font-weight: 600; display: flex; align-items: center; justify-content: space-between; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .kpi-card { background: #fff; border: 1px solid var(--border-color); border-radius: 13px; padding: 16px 18px; display: flex; flex-direction: column; gap: 4px; }
        .kpi-label { font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase; }
        .kpi-value { font-size: 24px; font-weight: 800; color: #0f172a; }
        .kpi-sub { font-size: 11.5px; color: #64748b; }
        .subpage-panel { display: none; flex-direction: column; gap: 16px; }
        .subpage-panel.active { display: flex; }
        .toolbar-card { background: #fff; border: 1px solid var(--border-color); border-radius: 14px; padding: 14px 16px; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; }
        .search-box { flex: 1 1 250px; display: flex; align-items: center; gap: 8px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 8px 12px; }
        .search-box input { border: none; background: transparent; outline: none; width: 100%; font-size: 13px; font-family: inherit; color: #0f172a; }
        .filter-group { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .filter-select { padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 10px; background: #f8fafc; font: inherit; font-size: 13px; font-weight: 600; color: #1e293b; cursor: pointer; }
        .btn-export { display: inline-flex; align-items: center; gap: 7px; padding: 9px 15px; border-radius: 10px; font: inherit; font-size: 13px; font-weight: 700; text-decoration: none; color: #fff; cursor: pointer; }
        .btn-export-excel { background: #059669; }
        .btn-export-pdf { background: #dc2626; }
        .bangunan-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .bangunan-card { background: #fff; border: 1px solid #e2e8f0; border-top: 4px solid var(--primary-color); border-radius: 16px; box-shadow: 0 4px 12px rgba(15,23,42,0.04); display: flex; flex-direction: column; overflow: hidden; }
        .bangunan-card.is-dirty { border-top-color: #f59e0b; }
        .bangunan-card.has-alert-merah { border-color: #fca5a5; border-top-color: #dc2626; }
        .bangunan-card-header { padding: 16px 18px 14px; background: linear-gradient(180deg, #f8fafc 0%, #fff 100%); border-bottom: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 6px; }
        .meta-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .kode-pill { padding: 4px 10px; border-radius: 8px; background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; font-size: 12px; font-weight: 800; }
        .cabang-pill { padding: 4px 9px; border-radius: 999px; background: #f1f5f9; color: #475569; font-size: 11px; font-weight: 700; }
        .bangunan-nama { font-size: 16px; font-weight: 800; color: #0f172a; }
        .bangunan-sub { font-size: 12px; color: #64748b; font-weight: 600; }
        .bangunan-card-body { padding: 14px 16px; flex: 1; }
        .jadwal-table { width: 100%; border-collapse: separate; border-spacing: 0 8px; }
        .jadwal-table thead th { font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: #475569; padding: 0 6px 6px; text-align: left; border-bottom: 1.5px solid #e2e8f0; }
        .jadwal-table tbody tr { background: #f8fafc; }
        .jadwal-table tbody td { padding: 10px 8px; vertical-align: middle; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; }
        .jadwal-table tbody td:first-child { border-left: 1px solid #e2e8f0; border-radius: 10px 0 0 10px; width: 30%; }
        .jadwal-table tbody td:last-child { border-right: 1px solid #e2e8f0; border-radius: 0 10px 10px 0; width: 36%; }
        .jadwal-table tbody tr.row-merah { background: #fef2f2; }
        .jadwal-table tbody tr.row-merah td { border-color: #fca5a5; }
        .jadwal-table tbody tr.row-merah td:first-child { border-left: 4px solid #dc2626; }
        .jenis-title { font-size: 12.5px; font-weight: 800; color: #0f172a; }
        .jenis-sub { font-size: 10.5px; font-weight: 600; color: #64748b; margin-top: 2px; }
        .date-wrap { display: flex; align-items: center; gap: 4px; }
        .input-tgl-bayar { width: 100%; padding: 6px 7px; border: 1.5px solid #cbd5e1; border-radius: 8px; background: #fff; font: inherit; font-size: 12px; font-weight: 600; color: #0f172a; }
        .input-tgl-bayar.is-next { border-color: #93c5fd; background: #f0f9ff; }
        .btn-clear-tgl { width: 22px; height: 22px; border-radius: 6px; border: 1px solid #e2e8f0; background: #fff; color: #64748b; font-size: 13px; font-weight: 800; cursor: pointer; flex-shrink: 0; }
        .next-meta { display: flex; align-items: center; justify-content: space-between; gap: 5px; margin-top: 5px; flex-wrap: wrap; }
        .next-fmt { font-size: 11px; font-weight: 700; color: #1e293b; }
        .next-fmt.is-empty { color: #94a3b8; font-style: italic; font-weight: 500; }
        .due-badge { display: inline-flex; padding: 2px 7px; border-radius: 999px; font-size: 10px; font-weight: 700; }
        .due-kosong { background: #f1f5f9; color: #64748b; }
        .due-aman { background: #d1fae5; color: #047857; }
        .due-segera { background: #fef3c7; color: #b45309; }
        .due-lewat { background: #fee2e2; color: #dc2626; }
        .bangunan-card-footer { padding: 12px 18px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
        .card-feedback { font-size: 11.5px; font-weight: 600; color: #64748b; }
        .card-feedback.is-dirty { color: #b45309; }
        .card-feedback.is-success { color: #047857; }
        .card-feedback.is-error { color: #dc2626; }
        .btn-simpan-kartu { padding: 8px 15px; border-radius: 9px; border: none; background: var(--primary-color); color: #fff; font: inherit; font-size: 12.5px; font-weight: 700; cursor: pointer; }
        .btn-simpan-kartu.is-dirty { background: #059669; }
        .btn-simpan-kartu:disabled { background: #cbd5e1; color: #64748b; cursor: not-allowed; }
        .section-card { background: #fff; border: 1px solid var(--border-color); border-top: 4px solid var(--primary-color); border-radius: 16px; padding: 20px 22px; display: flex; flex-direction: column; gap: 14px; }
        .section-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; padding-bottom: 12px; border-bottom: 1px dashed #e2e8f0; }
        .section-head h2 { font-size: 17.5px; font-weight: 800; color: var(--primary-color); }
        .section-head p { font-size: 12.5px; color: #64748b; margin-top: 3px; }
        .table-container { width: 100%; overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 12px; }
        .data-table { width: 100%; border-collapse: collapse; text-align: left; }
        .data-table th { background: #f8fafc; color: #475569; font-size: 11px; font-weight: 800; text-transform: uppercase; padding: 12px 14px; border-bottom: 1px solid #e2e8f0; }
        .data-table td { padding: 12px 14px; border-bottom: 1px solid #f1f5f9; font-size: 13px; vertical-align: middle; }
        .data-table tr.row-laporan-merah { background: #fef2f2; }
        .role-pill { display: inline-block; margin-top: 3px; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; background: #e2e8f0; color: #334155; }
        .role-pill.is-master { background: #dbeafe; color: #1d4ed8; }
        .empty-state-box { grid-column: 1 / -1; background: #fff; border: 1px dashed #cbd5e1; border-radius: 14px; padding: 40px 20px; text-align: center; color: #64748b; }
        .empty-state-box h3 { font-size: 16px; color: #1e293b; margin-bottom: 6px; }
        @media (max-width: 1150px) { .bangunan-grid { grid-template-columns: 1fr; } }
        @media (max-width: 968px) { .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 768px) {
            .psb-navbar { top: 48px; left: 0; padding: 10px 14px; }
            main { margin-left: 0; width: 100%; padding: calc(48px + var(--psb-nav-h, 92px) + 14px) 16px 24px; }
        }
    </style>
</head>
<body>
    @if($isMasterAdmin)
        @include('layouts.mastersidebar')
    @else
        @include('layouts.adminsidebar')
    @endif

    <header class="psb-navbar" id="psb-fixed-navbar">
        <div class="psb-brand">
            <h1 class="psb-title">Pembayaran Sewa Bangunan</h1>
            <div class="live-pill">
                <span class="live-dot"></span>
                <span>Real-Time</span>
            </div>
        </div>
        <nav class="subnav-tabs" aria-label="Menu Halaman Pembayaran Sewa Bangunan">
            <button type="button" class="btn-subtab active" data-subtab="jadwal" onclick="bukaSubTabSewa('jadwal')">
                <span>Sewa Bangunan</span>
                <span class="subtab-badge" id="badge-sewa-jadwal">0</span>
            </button>
            <button type="button" class="btn-subtab" data-subtab="riwayat" onclick="bukaSubTabSewa('riwayat')">
                <span>Riwayat Pembayaran</span>
                <span class="subtab-badge" id="badge-sewa-riwayat">0</span>
            </button>
            <button type="button" class="btn-subtab" data-subtab="laporan" onclick="bukaSubTabSewa('laporan')">
                <span>Laporan &amp; Ekspor PDF/Excel</span>
                <span class="subtab-badge" id="badge-sewa-laporan">0</span>
            </button>
        </nav>
    </header>

    <main>
        <div class="main-header">
            <p>Kelola status <strong>Sewa Bangunan</strong> dengan pilihan <strong>Milik Pribadi</strong>, <strong>Kontrak</strong>, atau <strong>Rekonsiliasi</strong> yang diambil otomatis dari aset Bangunan di Data Aset. Untuk status Kontrak / Rekonsiliasi, tanggal <strong>Pembayaran Selanjutnya</strong> otomatis terhitung +1 tahun dari <strong>Pembayaran Terakhir</strong> (tetap dapat diedit manual) dan muncul di pengingat tugas operasional <strong>Dashboard</strong>.</p>
        </div>

        <div id="toast-pembayaran-sewa" class="alert-toast" style="display: none;">
            <span id="teks-toast-sewa"></span>
            <button type="button" onclick="this.parentElement.style.display='none'" style="background:none;border:none;font-size:16px;font-weight:800;color:#065f46;cursor:pointer;">&times;</button>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card" style="border-left: 4px solid #1a4f91;">
                <span class="kpi-label">Total Aset Bangunan</span>
                <span class="kpi-value" id="kpi-sewa-total">0</span>
                <span class="kpi-sub">Diambil dari Data Aset</span>
            </div>
            <div class="kpi-card" style="border-left: 4px solid #10b981;">
                <span class="kpi-label">Sudah Terdata</span>
                <span class="kpi-value" id="kpi-sewa-terisi" style="color: #059669;">0</span>
                <span class="kpi-sub">Status / jadwal sewa bangunan terisi</span>
            </div>
            <div class="kpi-card" style="border-left: 4px solid #f59e0b;">
                <span class="kpi-label">Mendekati Jatuh Tempo</span>
                <span class="kpi-value" id="kpi-sewa-segera" style="color: #d97706;">0</span>
                <span class="kpi-sub">Jatuh tempo dalam &le; 30 hari</span>
            </div>
            <div class="kpi-card" style="border-left: 4px solid #ef4444;">
                <span class="kpi-label">Lewat Jatuh Tempo</span>
                <span class="kpi-value" id="kpi-sewa-lewat" style="color: #dc2626;">0</span>
                <span class="kpi-sub">Perlu segera perpanjangan sewa</span>
            </div>
        </div>

        <div id="panel-subtab-jadwal" class="subpage-panel active">
            <div class="toolbar-card">
                <div class="search-box">
                    <input type="text" id="input-cari-sewa" placeholder="Cari kode aset, nama bangunan, keterangan, atau cabang..." oninput="renderKartuSewa()">
                </div>
                <div class="filter-group">
                    <select id="filter-cabang-sewa" class="filter-select" onchange="renderKartuSewa()">
                        <option value="Semua">Semua Cabang</option>
                        @foreach($cabangs as $cab)
                            <option value="{{ $cab->nama_cabang }}">{{ $cab->nama_cabang }}</option>
                        @endforeach
                    </select>
                    <select id="filter-status-sewa" class="filter-select" onchange="renderKartuSewa()">
                        <option value="Semua">Semua Status</option>
                        <option value="urgent">Perlu Perhatian (&le; 30 Hari &amp; Lewat)</option>
                        <option value="terisi">Sudah Diisi</option>
                        <option value="kosong">Belum Diisi</option>
                        <option value="segera">Mendekati Jatuh Tempo (&le; 30 Hari)</option>
                        <option value="lewat">Lewat Jatuh Tempo</option>
                    </select>
                </div>
            </div>
            <section class="bangunan-grid" id="grid-pembayaran-sewa"></section>
        </div>

        <div id="panel-subtab-riwayat" class="subpage-panel">
            <section class="section-card">
                <div class="section-head">
                    <div>
                        <h2>Riwayat Penyimpanan Pembayaran Sewa Bangunan</h2>
                        <p>Catatan perubahan status (Milik Pribadi / Kontrak / Rekonsiliasi) dan jadwal pembayaran sewa bangunan yang disimpan oleh Admin atau Master Admin.</p>
                    </div>
                </div>
                <div class="toolbar-card" style="padding: 10px 12px;">
                    <div class="search-box">
                        <input type="text" id="input-cari-riwayat-sewa" placeholder="Cari kode aset, bangunan, cabang, atau petugas..." oninput="renderTabelRiwayatSewa()">
                    </div>
                    <div class="filter-group">
                        <select id="filter-cabang-riwayat-sewa" class="filter-select" onchange="renderTabelRiwayatSewa()">
                            <option value="Semua">Semua Cabang</option>
                            @foreach($cabangs as $cab)
                                <option value="{{ $cab->nama_cabang }}">{{ $cab->nama_cabang }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>WAKTU SIMPAN</th>
                                <th>KODE &amp; NAMA ASET BANGUNAN</th>
                                <th>SEWA BANGUNAN</th>
                                <th>DISIMPAN OLEH</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-riwayat-sewa"></tbody>
                    </table>
                </div>
            </section>
        </div>

        <div id="panel-subtab-laporan" class="subpage-panel">
            <section class="section-card">
                <div class="section-head">
                    <div>
                        <h2>Laporan Pembayaran Sewa Bangunan</h2>
                        <p>Rekapitulasi status (Milik Pribadi, Kontrak, Rekonsiliasi) dan jadwal pembayaran sewa bangunan beserta ekspor Excel (.xlsx) dan PDF.</p>
                    </div>
                    <div id="wrap-tombol-ekspor-sewa-bangunan" class="filter-group" style="{{ $bolehEkspor ? '' : 'display:none;' }}">
                        <a id="link-export-excel-sewa-bangunan" href="{{ $exportExcelUrl }}" data-no-loader="1" download class="btn-export btn-export-excel">Ekspor Excel (.xlsx)</a>
                        <a id="link-export-pdf-sewa-bangunan" href="{{ $exportPdfUrl }}" target="_blank" class="btn-export btn-export-pdf">Cetak / Ekspor PDF</a>
                    </div>
                </div>
                <div class="toolbar-card" style="padding: 10px 12px;">
                    <div class="search-box">
                        <input type="text" id="input-cari-laporan-sewa" placeholder="Cari kode aset, nama bangunan, keterangan, atau cabang..." oninput="renderTabelLaporanSewa()">
                    </div>
                    <div class="filter-group">
                        <select id="filter-cabang-laporan-sewa" class="filter-select" onchange="renderTabelLaporanSewa()">
                            <option value="Semua">Semua Cabang</option>
                            @foreach($cabangs as $cab)
                                <option value="{{ $cab->nama_cabang }}">{{ $cab->nama_cabang }}</option>
                            @endforeach
                        </select>
                        <select id="filter-status-laporan-sewa" class="filter-select" onchange="renderTabelLaporanSewa()">
                            <option value="Semua">Semua Status</option>
                            <option value="urgent">Perlu Perhatian (&le; 30 Hari &amp; Lewat)</option>
                            <option value="terisi">Sudah Diisi</option>
                            <option value="kosong">Belum Diisi</option>
                            <option value="segera">Mendekati Jatuh Tempo (&le; 30 Hari)</option>
                            <option value="lewat">Lewat Jatuh Tempo</option>
                        </select>
                    </div>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 46px; text-align: center;">NO</th>
                                <th>KODE ASET</th>
                                <th>NAMA BANGUNAN</th>
                                <th>CABANG</th>
                                <th>SEWA BANGUNAN</th>
                                <th>DIPERBARUI</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-laporan-sewa"></tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <input type="hidden" id="json-data-sewa" value="{{ json_encode($items) }}">
    <input type="hidden" id="json-riwayat-sewa" value="{{ json_encode($riwayat) }}">
    <input type="hidden" id="json-poll-url-sewa" value="{{ json_encode($pollUrl) }}">
    <input type="hidden" id="json-export-excel-sewa" value="{{ json_encode($exportExcelUrl) }}">
    <input type="hidden" id="json-export-pdf-sewa" value="{{ json_encode($exportPdfUrl) }}">
    <input type="hidden" id="json-boleh-edit-sewa" value="{{ json_encode($bolehEdit) }}">
    <input type="hidden" id="json-boleh-ekspor-sewa" value="{{ json_encode($bolehEkspor) }}">

    <script>
        (function () {
            const BULAN_INDO = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const POLL_URL = JSON.parse(document.getElementById('json-poll-url-sewa').value || '""');
            const BASE_EXCEL_URL = JSON.parse(document.getElementById('json-export-excel-sewa').value || '""');
            const BASE_PDF_URL = JSON.parse(document.getElementById('json-export-pdf-sewa').value || '""');
            let bolehEdit = JSON.parse(document.getElementById('json-boleh-edit-sewa').value || 'true');
            let bolehEkspor = JSON.parse(document.getElementById('json-boleh-ekspor-sewa').value || 'true');
            let daftarGlobal = JSON.parse(document.getElementById('json-data-sewa').value || '[]') || [];
            let daftarRiwayat = JSON.parse(document.getElementById('json-riwayat-sewa').value || '[]') || [];
            const dirtyIds = new Set();

            function esc(s) {
                return String(s === null || s === undefined ? '' : s)
                    .replace(/&/g, '&amp;')
                    .replace(/\x3c/g, '&lt;')
                    .replace(/\x3e/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function tambahSatuTahun(ymd) {
                if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return '';
                const p = ymd.split('-').map(Number);
                const thBaru = p[0] + 1;
                const blIdx = p[1] - 1;
                const maksHari = new Date(thBaru, blIdx + 1, 0).getDate();
                const hrBaru = Math.min(p[2], maksHari);
                return thBaru + '-' + String(blIdx + 1).padStart(2, '0') + '-' + String(hrBaru).padStart(2, '0');
            }

            function formatIndo(ymd) {
                if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return 'Belum diisi';
                const p = ymd.split('-').map(Number);
                return String(p[2]).padStart(2, '0') + ' ' + (BULAN_INDO[p[1]] || p[1]) + ' ' + p[0];
            }

            function hitungStatus(ymd) {
                if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return { kode: 'kosong', label: 'Belum Diisi' };
                const p = ymd.split('-').map(Number);
                const target = new Date(p[0], p[1] - 1, p[2]);
                const now = new Date();
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                const diff = Math.round((target.getTime() - today.getTime()) / 86400000);
                if (diff < 0) return { kode: 'lewat', label: 'Lewat ' + Math.abs(diff) + ' hari' };
                if (diff === 0) return { kode: 'lewat', label: 'Jatuh Tempo Hari Ini' };
                if (diff <= 30) return { kode: 'segera', label: diff + ' hari lagi' };
                return { kode: 'aman', label: 'Aktif' };
            }

            function updateKpi() {
                let total = daftarGlobal.length, terisi = 0, segera = 0, lewat = 0;
                daftarGlobal.forEach(function (it) {
                    if (it.ada_isi || it.jenis_sewa || it.kontrak_tahunan_terakhir || it.kontrak_tahunan_selanjutnya) terisi++;
                    if (it.status_ringkas === 'lewat') lewat++;
                    else if (it.status_ringkas === 'segera') segera++;
                });
                document.getElementById('kpi-sewa-total').textContent = String(total);
                document.getElementById('kpi-sewa-terisi').textContent = String(terisi);
                document.getElementById('kpi-sewa-segera').textContent = String(segera);
                document.getElementById('kpi-sewa-lewat').textContent = String(lewat);
                document.getElementById('badge-sewa-jadwal').textContent = String(total);
                document.getElementById('badge-sewa-riwayat').textContent = String(daftarRiwayat.length);
                document.getElementById('badge-sewa-laporan').textContent = String(total);
                const wrapEks = document.getElementById('wrap-tombol-ekspor-sewa-bangunan');
                if (wrapEks) wrapEks.style.display = bolehEkspor ? 'flex' : 'none';
            }

            function saringDaftar(kw, cab, st) {
                return daftarGlobal.filter(function (it) {
                    if (cab !== 'Semua' && String(it.cabang_nama || '') !== cab) return false;
                    const isi = Boolean(it.ada_isi || it.kontrak_tahunan_terakhir || it.kontrak_tahunan_selanjutnya);
                    if (st === 'urgent' && it.status_ringkas !== 'segera' && it.status_ringkas !== 'lewat') return false;
                    if (st === 'terisi' && !isi) return false;
                    if (st === 'kosong' && isi) return false;
                    if (st === 'segera' && it.status_ringkas !== 'segera') return false;
                    if (st === 'lewat' && it.status_ringkas !== 'lewat') return false;
                    if (kw) {
                        const hay = [it.kode_aset, it.nama_aset, it.merk, it.ruangan, it.nama_tampil, it.kategori_nama, it.cabang_nama].join(' ').toLowerCase();
                        if (hay.indexOf(kw) === -1) return false;
                    }
                    return true;
                });
            }

            function adaPerubahanKartu(id) {
                const it = daftarGlobal.find(function (x) { return String(x.aset_id) === String(id); });
                if (!it) return false;
                const vJenis = (document.getElementById('sewa-jenis-' + id)?.value || '').trim();
                const vLast = (document.getElementById('sewa-last-' + id)?.value || '').trim();
                const vNext = (document.getElementById('sewa-next-' + id)?.value || '').trim();
                return vJenis !== String(it.jenis_sewa || '') || vLast !== String(it.kontrak_tahunan_terakhir || '') || vNext !== String(it.kontrak_tahunan_selanjutnya || '');
            }

            function sinkronDirty(id) {
                const berubah = adaPerubahanKartu(id);
                const it = daftarGlobal.find(function (x) { return String(x.aset_id) === String(id); });
                const card = document.getElementById('kartu-sewa-' + id);
                const btn = document.getElementById('btn-simpan-sewa-' + id);
                const fb = document.getElementById('fb-sewa-' + id);
                if (berubah) {
                    dirtyIds.add(String(id));
                    if (card) card.classList.add('is-dirty');
                    if (btn) { btn.disabled = false; btn.classList.add('is-dirty'); }
                    if (fb) { fb.className = 'card-feedback is-dirty'; fb.textContent = 'Perubahan belum disimpan — klik Simpan Jadwal'; }
                } else {
                    dirtyIds.delete(String(id));
                    if (card) card.classList.remove('is-dirty');
                    if (btn) { btn.disabled = true; btn.classList.remove('is-dirty'); }
                    if (fb) { fb.className = 'card-feedback'; fb.textContent = (it && it.updated_at) ? ('Terakhir diperbarui: ' + it.updated_at) : 'Belum ada jadwal tersimpan'; }
                }
            }

            function updatePreviewNext(id, nextYmd) {
                const fmtEl = document.getElementById('sewa-next-fmt-' + id);
                const bdgEl = document.getElementById('sewa-next-bdg-' + id);
                const rowEl = document.getElementById('sewa-row-' + id);
                const cardEl = document.getElementById('kartu-sewa-' + id);
                const st = hitungStatus(nextYmd);
                const merah = (st.kode === 'segera' || st.kode === 'lewat');
                if (fmtEl) { fmtEl.textContent = formatIndo(nextYmd); fmtEl.classList.toggle('is-empty', !nextYmd); }
                if (bdgEl) { bdgEl.textContent = st.label; bdgEl.className = 'due-badge due-' + st.kode; }
                if (rowEl) rowEl.classList.toggle('row-merah', merah);
                if (cardEl) cardEl.classList.toggle('has-alert-merah', merah);
            }

            window.onUbahJenisSewa = function (id, jenisVal) {
                const isMilik = String(jenisVal || '').toLowerCase() === 'milik pribadi';
                const inpLast = document.getElementById('sewa-last-' + id);
                const inpNext = document.getElementById('sewa-next-' + id);
                const fmtEl = document.getElementById('sewa-next-fmt-' + id);
                const bdgEl = document.getElementById('sewa-next-bdg-' + id);
                const rowEl = document.getElementById('sewa-row-' + id);
                const cardEl = document.getElementById('kartu-sewa-' + id);
                if (inpLast) {
                    if (isMilik) inpLast.value = '';
                    inpLast.disabled = !bolehEdit || isMilik;
                }
                if (inpNext) {
                    if (isMilik) inpNext.value = '';
                    inpNext.disabled = !bolehEdit || isMilik;
                }
                if (isMilik) {
                    if (fmtEl) { fmtEl.textContent = 'Tidak perlu jadwal sewa'; fmtEl.classList.add('is-empty'); }
                    if (bdgEl) { bdgEl.textContent = 'Milik Pribadi'; bdgEl.className = 'due-badge due-aman'; }
                    if (rowEl) rowEl.classList.remove('row-merah');
                    if (cardEl) cardEl.classList.remove('has-alert-merah');
                } else {
                    updatePreviewNext(id, inpNext ? inpNext.value : '');
                }
                sinkronDirty(id);
            };

            window.onUbahSewaTerakhir = function (id, val) {
                const nextYmd = tambahSatuTahun(val);
                const inpNext = document.getElementById('sewa-next-' + id);
                if (inpNext) inpNext.value = nextYmd;
                updatePreviewNext(id, nextYmd);
                sinkronDirty(id);
            };

            window.onUbahSewaSelanjutnya = function (id, val) {
                updatePreviewNext(id, val);
                sinkronDirty(id);
            };

            window.kosongkanSewaTerakhir = function (id) {
                const el = document.getElementById('sewa-last-' + id);
                if (!el || el.disabled) return;
                el.value = '';
                window.onUbahSewaTerakhir(id, '');
            };

            window.kosongkanSewaSelanjutnya = function (id) {
                const el = document.getElementById('sewa-next-' + id);
                if (!el || el.disabled) return;
                el.value = '';
                window.onUbahSewaSelanjutnya(id, '');
            };

            window.renderKartuSewa = function () {
                const grid = document.getElementById('grid-pembayaran-sewa');
                if (!grid) return;
                const kw = (document.getElementById('input-cari-sewa')?.value || '').toLowerCase().trim();
                const cab = document.getElementById('filter-cabang-sewa')?.value || 'Semua';
                const st = document.getElementById('filter-status-sewa')?.value || 'Semua';
                const list = saringDaftar(kw, cab, st);

                if (list.length === 0) {
                    grid.innerHTML = '\x3cdiv class="empty-state-box"\x3e\x3ch3\x3eTidak ada data aset bangunan yang sesuai\x3c/h3\x3e\x3cp\x3eBelum ada aset bangunan pada Data Aset yang cocok dengan filter pencarian saat ini.\x3c/p\x3e\x3c/div\x3e';
                    updateKpi();
                    return;
                }

                grid.innerHTML = list.map(function (it) {
                    const id = it.aset_id;
                    const jenisVal = it.jenis_sewa || '';
                    const isMilik = jenisVal.toLowerCase() === 'milik pribadi';
                    const nextYmd = isMilik ? '' : (it.kontrak_tahunan_selanjutnya || '');
                    const stInfo = isMilik ? { kode: 'aman', label: 'Milik Pribadi' } : hitungStatus(nextYmd);
                    const merah = !isMilik && (stInfo.kode === 'segera' || stInfo.kode === 'lewat');
                    const disSelect = bolehEdit ? '' : ' disabled';
                    const disDate = (!bolehEdit || isMilik) ? ' disabled' : '';
                    const subLokasi = it.ruangan ? ('\x3cdiv class="bangunan-sub"\x3ePenempatan: ' + esc(it.ruangan) + '\x3c/div\x3e') : '';
                    const btnClearL = bolehEdit ? '\x3cbutton type="button" class="btn-clear-tgl" title="Kosongkan tanggal" onclick="kosongkanSewaTerakhir(' + id + ')"\x3e&times;\x3c/button\x3e' : '';
                    const btnClearN = bolehEdit ? '\x3cbutton type="button" class="btn-clear-tgl" title="Kosongkan tanggal" onclick="kosongkanSewaSelanjutnya(' + id + ')"\x3e&times;\x3c/button\x3e' : '';
                    const btnSimpan = bolehEdit
                        ? '\x3cbutton type="button" id="btn-simpan-sewa-' + id + '" class="btn-simpan-kartu" disabled onclick="simpanPembayaranSewa(' + id + ', this)"\x3eSimpan Jadwal\x3c/button\x3e'
                        : '\x3cspan style="font-size:11.5px;color:#64748b;font-weight:700;"\x3eMode Hanya Lihat\x3c/span\x3e';
                    const infoFb = it.updated_at ? ('Terakhir diperbarui: ' + esc(it.updated_at)) : 'Belum ada data tersimpan';
                    const optsHtml =
                        '\x3coption value=""' + (jenisVal === '' ? ' selected' : '') + '\x3e-- Pilih Status --\x3c/option\x3e' +
                        '\x3coption value="Milik Pribadi"' + (jenisVal === 'Milik Pribadi' ? ' selected' : '') + '\x3eMilik Pribadi\x3c/option\x3e' +
                        '\x3coption value="Kontrak"' + (jenisVal === 'Kontrak' ? ' selected' : '') + '\x3eKontrak\x3c/option\x3e' +
                        '\x3coption value="Rekonsiliasi"' + (jenisVal === 'Rekonsiliasi' ? ' selected' : '') + '\x3eRekonsiliasi\x3c/option\x3e';

                    return (
                        '\x3carticle class="bangunan-card ' + (merah ? 'has-alert-merah' : '') + '" id="kartu-sewa-' + id + '"\x3e' +
                            '\x3cdiv class="bangunan-card-header"\x3e' +
                                '\x3cdiv class="meta-row"\x3e' +
                                    '\x3cspan class="kode-pill"\x3e' + esc(it.kode_aset) + '\x3c/span\x3e' +
                                    '\x3cspan class="cabang-pill"\x3e' + esc(it.kategori_nama) + ' • ' + esc(it.cabang_nama) + '\x3c/span\x3e' +
                                '\x3c/div\x3e' +
                                '\x3cdiv class="bangunan-nama"\x3e' + esc(it.nama_tampil || it.nama_aset) + '\x3c/div\x3e' +
                                subLokasi +
                            '\x3c/div\x3e' +
                            '\x3cdiv class="bangunan-card-body"\x3e' +
                                '\x3ctable class="jadwal-table"\x3e' +
                                    '\x3cthead\x3e\x3ctr\x3e\x3cth\x3eSewa Bangunan\x3c/th\x3e\x3cth\x3ePembayaran Terakhir\x3c/th\x3e\x3cth\x3ePembayaran Selanjutnya\x3c/th\x3e\x3c/tr\x3e\x3c/thead\x3e' +
                                    '\x3ctbody\x3e' +
                                        '\x3ctr id="sewa-row-' + id + '" class="' + (merah ? 'row-merah' : '') + '"\x3e' +
                                            '\x3ctd\x3e\x3cselect id="sewa-jenis-' + id + '" class="input-tgl-bayar"' + disSelect + ' onchange="onUbahJenisSewa(' + id + ', this.value)"\x3e' + optsHtml + '\x3c/select\x3e\x3cdiv class="jenis-sub"\x3ePilih: Milik Pribadi / Kontrak / Rekonsiliasi\x3c/div\x3e\x3c/td\x3e' +
                                            '\x3ctd\x3e\x3cdiv class="date-wrap"\x3e\x3cinput type="date" class="input-tgl-bayar" id="sewa-last-' + id + '" value="' + esc(isMilik ? '' : (it.kontrak_tahunan_terakhir || '')) + '"' + disDate + ' oninput="onUbahSewaTerakhir(' + id + ', this.value)" onchange="onUbahSewaTerakhir(' + id + ', this.value)"\x3e' + btnClearL + '\x3c/div\x3e\x3c/td\x3e' +
                                            '\x3ctd\x3e' +
                                                '\x3cdiv class="date-wrap"\x3e\x3cinput type="date" class="input-tgl-bayar is-next" id="sewa-next-' + id + '" value="' + esc(nextYmd) + '"' + disDate + ' oninput="onUbahSewaSelanjutnya(' + id + ', this.value)" onchange="onUbahSewaSelanjutnya(' + id + ', this.value)"\x3e' + btnClearN + '\x3c/div\x3e' +
                                                '\x3cdiv class="next-meta"\x3e\x3cspan id="sewa-next-fmt-' + id + '" class="next-fmt ' + (!nextYmd ? 'is-empty' : '') + '"\x3e' + esc(isMilik ? 'Tidak perlu jadwal sewa' : formatIndo(nextYmd)) + '\x3c/span\x3e\x3cspan id="sewa-next-bdg-' + id + '" class="due-badge due-' + esc(stInfo.kode) + '"\x3e' + esc(stInfo.label) + '\x3c/span\x3e\x3c/div\x3e' +
                                            '\x3c/td\x3e' +
                                        '\x3c/tr\x3e' +
                                    '\x3c/tbody\x3e' +
                                '\x3c/table\x3e' +
                            '\x3c/div\x3e' +
                            '\x3cdiv class="bangunan-card-footer"\x3e' +
                                '\x3cspan id="fb-sewa-' + id + '" class="card-feedback"\x3e' + infoFb + '\x3c/span\x3e' +
                                btnSimpan +
                            '\x3c/div\x3e' +
                        '\x3c/article\x3e'
                    );
                }).join('');
                updateKpi();
            };

            window.renderTabelRiwayatSewa = function () {
                const tbody = document.getElementById('tbody-riwayat-sewa');
                if (!tbody) return;
                const kw = (document.getElementById('input-cari-riwayat-sewa')?.value || '').toLowerCase().trim();
                const cab = document.getElementById('filter-cabang-riwayat-sewa')?.value || 'Semua';
                const rows = daftarRiwayat.filter(function (r) {
                    if (cab !== 'Semua' && String(r.cabang_nama || '') !== cab) return false;
                    if (kw) {
                        const hay = [r.waktu_fmt, r.kode_aset, r.nama_aset, r.merk, r.nama_tampil, r.cabang_nama, r.user_nama, r.user_role, r.ringkasan_perubahan].join(' ').toLowerCase();
                        if (hay.indexOf(kw) === -1) return false;
                    }
                    return true;
                });

                if (rows.length === 0) {
                    tbody.innerHTML = '\x3ctr\x3e\x3ctd colspan="4" style="text-align:center;padding:34px 16px;color:#64748b;font-weight:600;"\x3eBelum ada riwayat penyimpanan pembayaran sewa kontrak tanah dan bangunan.\x3c/td\x3e\x3c/tr\x3e';
                    return;
                }

                tbody.innerHTML = rows.map(function (r) {
                    const isMaster = String(r.user_role || '').toLowerCase().indexOf('master') !== -1;
                    const badgeJenis = r.jenis_sewa ? ('\x3cdiv style="margin-bottom:3px;"\x3e\x3cspan class="due-badge due-aman"\x3e' + esc(r.jenis_sewa) + '\x3c/span\x3e\x3c/div\x3e') : '';
                    const kosong = (!r.kontrak_tahunan_terakhir_fmt || r.kontrak_tahunan_terakhir_fmt === '-') && (!r.kontrak_tahunan_selanjutnya_fmt || r.kontrak_tahunan_selanjutnya_fmt === '-');
                    const jadwalHtml = badgeJenis + (kosong
                        ? '\x3cspan style="color:#94a3b8;font-style:italic;"\x3e' + (r.jenis_sewa === 'Milik Pribadi' ? 'Tanpa jadwal sewa' : 'Kosong') + '\x3c/span\x3e'
                        : '\x3cdiv style="font-size:12px;color:#475569;"\x3eTerakhir: \x3cstrong style="color:#0f172a;"\x3e' + esc(r.kontrak_tahunan_terakhir_fmt) + '\x3c/strong\x3e\x3c/div\x3e\x3cdiv style="font-size:12px;color:#1d4ed8;margin-top:2px;"\x3eSelanjutnya: \x3cstrong\x3e' + esc(r.kontrak_tahunan_selanjutnya_fmt) + '\x3c/strong\x3e\x3c/div\x3e');
                    return (
                        '\x3ctr\x3e' +
                            '\x3ctd style="white-space:nowrap;font-weight:700;color:#334155;"\x3e' + esc(r.waktu_fmt) + '\x3c/td\x3e' +
                            '\x3ctd\x3e\x3cdiv style="font-weight:800;color:var(--primary-color);"\x3e' + esc(r.kode_aset) + '\x3c/div\x3e\x3cdiv style="font-weight:700;margin-top:2px;"\x3e' + esc(r.nama_tampil || r.nama_aset) + '\x3c/div\x3e\x3cdiv style="font-size:11px;color:#64748b;"\x3eCabang: ' + esc(r.cabang_nama) + '\x3c/div\x3e\x3c/td\x3e' +
                            '\x3ctd\x3e' + jadwalHtml + '\x3c/td\x3e' +
                            '\x3ctd\x3e\x3cdiv style="font-weight:700;"\x3e' + esc(r.user_nama) + '\x3c/div\x3e\x3cspan class="role-pill ' + (isMaster ? 'is-master' : '') + '"\x3e' + esc(r.user_role) + '\x3c/span\x3e\x3c/td\x3e' +
                        '\x3c/tr\x3e'
                    );
                }).join('');
            };

            function sinkronLinkEkspor() {
                const kw = (document.getElementById('input-cari-laporan-sewa')?.value || '').trim();
                const cab = document.getElementById('filter-cabang-laporan-sewa')?.value || 'Semua';
                const st = document.getElementById('filter-status-laporan-sewa')?.value || 'Semua';
                const p = new URLSearchParams();
                if (kw !== '') p.set('q', kw);
                if (cab !== 'Semua') p.set('cabang', cab);
                if (st !== 'Semua') p.set('status', st);
                const qs = p.toString() ? ('?' + p.toString()) : '';
                const aEx = document.getElementById('link-export-excel-sewa-bangunan');
                const aPdf = document.getElementById('link-export-pdf-sewa-bangunan');
                if (aEx && BASE_EXCEL_URL) aEx.href = BASE_EXCEL_URL + qs;
                if (aPdf && BASE_PDF_URL) aPdf.href = BASE_PDF_URL + qs;
            }

            window.renderTabelLaporanSewa = function () {
                const tbody = document.getElementById('tbody-laporan-sewa');
                if (!tbody) return;
                const kw = (document.getElementById('input-cari-laporan-sewa')?.value || '').toLowerCase().trim();
                const cab = document.getElementById('filter-cabang-laporan-sewa')?.value || 'Semua';
                const st = document.getElementById('filter-status-laporan-sewa')?.value || 'Semua';
                sinkronLinkEkspor();
                const list = saringDaftar(kw, cab, st);

                if (list.length === 0) {
                    tbody.innerHTML = '\x3ctr\x3e\x3ctd colspan="6" style="text-align:center;padding:34px 16px;color:#64748b;font-weight:600;"\x3eTidak ada data aset bangunan yang sesuai dengan filter laporan.\x3c/td\x3e\x3c/tr\x3e';
                    return;
                }

                tbody.innerHTML = list.map(function (it, idx) {
                    const stObj = it.kontrak_tahunan_status || { kode: 'kosong', label: 'Belum Diisi' };
                    const merah = (it.status_ringkas === 'segera' || it.status_ringkas === 'lewat');
                    return (
                        '\x3ctr class="' + (merah ? 'row-laporan-merah' : '') + '"\x3e' +
                            '\x3ctd style="text-align:center;font-weight:700;color:#64748b;"\x3e' + (idx + 1) + '\x3c/td\x3e' +
                            '\x3ctd style="font-weight:800;color:var(--primary-color);white-space:nowrap;"\x3e' + esc(it.kode_aset) + '\x3c/td\x3e' +
                            '\x3ctd\x3e\x3cdiv style="font-weight:700;"\x3e' + esc(it.nama_aset) + '\x3c/div\x3e' + (it.merk ? '\x3cdiv style="font-size:11px;color:#64748b;"\x3eKeterangan: ' + esc(it.merk) + '\x3c/div\x3e' : '') + '\x3c/td\x3e' +
                            '\x3ctd style="font-weight:600;"\x3e' + esc(it.cabang_nama) + '\x3c/td\x3e' +
                            '\x3ctd\x3e' +
                                (it.jenis_sewa ? '\x3cdiv style="font-size:11.5px;font-weight:700;color:#1a4f91;margin-bottom:2px;"\x3eStatus: ' + esc(it.jenis_sewa) + '\x3c/div\x3e' : '') +
                                '\x3cdiv style="font-size:11.5px;color:#475569;"\x3eTerakhir: \x3cstrong style="color:#0f172a;"\x3e' + esc(it.kontrak_tahunan_terakhir_fmt) + '\x3c/strong\x3e\x3c/div\x3e' +
                                '\x3cdiv style="font-size:11.5px;color:#1d4ed8;margin-top:2px;"\x3eSelanjutnya: \x3cstrong\x3e' + esc(it.kontrak_tahunan_selanjutnya_fmt) + '\x3c/strong\x3e\x3c/div\x3e' +
                                '\x3cspan class="due-badge due-' + esc(stObj.kode) + '" style="margin-top:4px;"\x3e' + esc(stObj.label) + '\x3c/span\x3e' +
                            '\x3c/td\x3e' +
                            '\x3ctd style="white-space:nowrap;font-size:11.5px;color:#64748b;"\x3e' + esc(it.updated_at || '-') + '\x3c/td\x3e' +
                        '\x3c/tr\x3e'
                    );
                }).join('');
            };

            window.simpanPembayaranSewa = async function (id, btn) {
                const it = daftarGlobal.find(function (x) { return String(x.aset_id) === String(id); });
                if (!it || !adaPerubahanKartu(id)) return;
                const inpJenis = document.getElementById('sewa-jenis-' + id);
                const inpLast = document.getElementById('sewa-last-' + id);
                const inpNext = document.getElementById('sewa-next-' + id);
                const fb = document.getElementById('fb-sewa-' + id);
                const card = document.getElementById('kartu-sewa-' + id);
                const teksAwal = btn ? btn.textContent : 'Simpan Jadwal';
                if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }

                try {
                    const res = await fetch(it.simpan_url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': CSRF_TOKEN
                        },
                        body: JSON.stringify({
                            jenis_sewa: inpJenis ? inpJenis.value : '',
                            kontrak_tahunan_terakhir: inpLast ? inpLast.value : '',
                            kontrak_tahunan_selanjutnya: inpNext ? inpNext.value : ''
                        })
                    });
                    const data = await res.json();
                    if (res.ok && data && data.success) {
                        dirtyIds.delete(String(id));
                        if (data.item) {
                            const idx = daftarGlobal.findIndex(function (x) { return String(x.aset_id) === String(id); });
                            if (idx !== -1) daftarGlobal[idx] = data.item;
                        }
                        if (data.riwayat_baru) {
                            daftarRiwayat = [data.riwayat_baru].concat(daftarRiwayat.filter(function (r) { return String(r.id) !== String(data.riwayat_baru.id); })).slice(0, 300);
                        }
                        if (card) card.classList.remove('is-dirty');
                        if (btn) btn.classList.remove('is-dirty');
                        if (fb) {
                            fb.className = 'card-feedback is-success';
                            fb.textContent = 'Tersimpan & dicatat di Riwayat (' + ((data.item && data.item.updated_at) || 'Baru saja') + ')';
                        }
                        updateKpi();
                        window.renderTabelRiwayatSewa();
                        window.renderTabelLaporanSewa();
                        const toast = document.getElementById('toast-pembayaran-sewa');
                        const teksToast = document.getElementById('teks-toast-sewa');
                        if (toast && teksToast) {
                            teksToast.textContent = data.message || 'Jadwal sewa kontrak berhasil disimpan.';
                            toast.style.display = 'flex';
                            setTimeout(function () { toast.style.display = 'none'; }, 4000);
                        }
                    } else if (fb) {
                        fb.className = 'card-feedback is-error';
                        fb.textContent = (data && data.message) ? data.message : 'Gagal menyimpan jadwal sewa kontrak.';
                    }
                } catch (e) {
                    if (fb) {
                        fb.className = 'card-feedback is-error';
                        fb.textContent = 'Terjadi kesalahan jaringan saat menyimpan.';
                    }
                } finally {
                    if (btn) {
                        const masihDirty = adaPerubahanKartu(id);
                        btn.disabled = !masihDirty;
                        btn.classList.toggle('is-dirty', masihDirty);
                        btn.textContent = teksAwal;
                    }
                }
            };

            window.bukaSubTabSewa = function (tab, updateUrl = true) {
                const target = ['jadwal', 'riwayat', 'laporan'].indexOf(tab) !== -1 ? tab : 'jadwal';
                document.querySelectorAll('.btn-subtab').forEach(function (b) {
                    b.classList.toggle('active', b.getAttribute('data-subtab') === target);
                });
                document.querySelectorAll('.subpage-panel').forEach(function (p) {
                    p.classList.toggle('active', p.id === 'panel-subtab-' + target);
                });
                if (target === 'riwayat') window.renderTabelRiwayatSewa();
                else if (target === 'laporan') window.renderTabelLaporanSewa();
                if (updateUrl && window.history && window.history.replaceState) {
                    const u = new URL(window.location.href);
                    u.searchParams.set('tab', target);
                    window.history.replaceState({ tab: target }, '', u.toString());
                }
            };

            function ukurNavbar() {
                const nav = document.getElementById('psb-fixed-navbar');
                if (nav) {
                    const h = Math.ceil(nav.getBoundingClientRect().height);
                    if (h > 0) document.documentElement.style.setProperty('--psb-nav-h', h + 'px');
                }
            }

            let sedangPoll = false;
            async function pollRealtime() {
                if (sedangPoll || document.hidden || !POLL_URL) return;
                sedangPoll = true;
                try {
                    const u = new URL(POLL_URL, window.location.origin);
                    u.searchParams.set('_poll_pembayaran_sewa_bangunan_rt', Date.now());
                    const res = await fetch(u.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (res.ok) {
                        const data = await res.json();
                        if (data && data.success) {
                            const itemsDiff = Array.isArray(data.items) && JSON.stringify(daftarGlobal) !== JSON.stringify(data.items);
                            const riwDiff = Array.isArray(data.riwayat) && JSON.stringify(daftarRiwayat) !== JSON.stringify(data.riwayat);
                            if (typeof data.boleh_edit === 'boolean') bolehEdit = data.boleh_edit;
                            if (typeof data.boleh_ekspor === 'boolean') bolehEkspor = data.boleh_ekspor;
                            if (riwDiff) {
                                daftarRiwayat = data.riwayat;
                                window.renderTabelRiwayatSewa();
                            }
                            if (itemsDiff) {
                                daftarGlobal = data.items;
                                window.renderTabelLaporanSewa();
                                const act = document.activeElement;
                                const fokusInput = act && act.classList && act.classList.contains('input-tgl-bayar');
                                if (dirtyIds.size === 0 && !fokusInput) window.renderKartuSewa();
                            }
                            updateKpi();
                        }
                    }
                } catch (e) {
                } finally {
                    sedangPoll = false;
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                const p = new URLSearchParams(window.location.search);
                if (p.get('filter_urgent') === '1') {
                    const s1 = document.getElementById('filter-status-sewa');
                    const s2 = document.getElementById('filter-status-laporan-sewa');
                    if (s1) s1.value = 'urgent';
                    if (s2) s2.value = 'urgent';
                }
                window.renderKartuSewa();
                window.renderTabelRiwayatSewa();
                window.renderTabelLaporanSewa();
                updateKpi();
                window.bukaSubTabSewa(p.get('tab') || 'jadwal', false);
                ukurNavbar();
                window.addEventListener('resize', ukurNavbar);
                if (typeof ResizeObserver === 'function') {
                    const nav = document.getElementById('psb-fixed-navbar');
                    if (nav) new ResizeObserver(ukurNavbar).observe(nav);
                }
                setInterval(pollRealtime, 3000);
            });
        })();
    </script>
</body>
</html>
