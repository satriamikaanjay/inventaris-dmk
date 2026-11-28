<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak PDF Laporan Pembayaran Kendaraan - {{ $labelFilter }}</title>
    <link rel="icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" />

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', Arial, sans-serif; background: #e2e8f0; color: #0f172a; padding: 72px 20px 36px; }

        .print-toolbar {
            position: fixed;
            top: 0; left: 0; right: 0;
            background: #0f172a;
            color: #f8fafc;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            z-index: 100;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.25);
        }
        .print-toolbar-title { font-size: 13.5px; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        .print-toolbar-sub { font-size: 11.5px; color: #94a3b8; font-weight: 500; }
        .print-toolbar-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .btn-bar { padding: 8px 15px; border-radius: 8px; font-size: 12.5px; font-weight: 700; cursor: pointer; border: 1px solid rgba(255,255,255,0.2); background: #1e293b; color: #e2e8f0; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; font-family: inherit; }
        .btn-bar:hover { background: #334155; }
        .btn-bar-pdf { background: #dc2626; border-color: #dc2626; color: #ffffff; }
        .btn-bar-pdf:hover { background: #b91c1c; }

        .official-paper {
            background: #ffffff;
            width: 100%;
            max-width: 1100px;
            min-height: 760px;
            margin: 0 auto;
            padding: 34px 38px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.18);
            border-radius: 4px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .kop-surat-header {
            display: grid;
            grid-template-columns: 84px 1fr 84px;
            align-items: center;
            gap: 14px;
            padding-bottom: 14px;
            border-bottom: 4px double #0f172a;
            margin-bottom: 18px;
        }
        .kop-logo-box { width: 78px; height: 78px; display: flex; align-items: center; justify-content: center; margin: 0 auto; }
        .kop-logo-box img { max-width: 76px; max-height: 76px; object-fit: contain; }
        .kop-center-info { text-align: center; display: flex; flex-direction: column; gap: 3px; }
        .kop-instansi-atas { font-size: 10.5px; font-weight: 700; letter-spacing: 1px; color: #1e3a8a; text-transform: uppercase; }
        .kop-nama-pt { font-size: 19px; font-weight: 900; color: #0f172a; letter-spacing: 0.6px; text-transform: uppercase; }
        .kop-unit-mitra { font-size: 11.5px; font-weight: 700; color: #334155; }

        .doc-title-block { text-align: center; margin-bottom: 14px; }
        .doc-title-block h1 { font-size: 15px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.5px; text-decoration: underline; text-underline-offset: 4px; margin-bottom: 4px; }
        .doc-title-block .doc-sub { font-size: 11px; font-weight: 600; color: #475569; }

        .doc-meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 24px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 14px;
            font-size: 11px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .doc-meta-row { display: flex; gap: 8px; margin-bottom: 2px; }
        .doc-meta-label { width: 120px; font-weight: 700; color: #334155; flex-shrink: 0; }
        .doc-meta-val { font-weight: 600; color: #0f172a; }

        .doc-summary-strip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 16px; }
        .doc-summary-item { border: 1px solid #94a3b8; border-radius: 6px; padding: 8px 10px; background: #ffffff; text-align: center; }
        .doc-summary-item .ds-label { font-size: 9px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 2px; }
        .doc-summary-item .ds-val { font-size: 14px; font-weight: 800; color: #0f172a; }

        .official-table { width: 100%; border-collapse: collapse; margin-bottom: 22px; font-size: 10px; }
        .official-table th {
            background: #1a4f91 !important;
            color: #ffffff !important;
            font-weight: 700;
            text-transform: uppercase;
            padding: 8px 6px;
            border: 1px solid #1e3a8a;
            text-align: center;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .official-table td {
            padding: 7px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            line-height: 1.4;
        }
        .official-table tbody tr:nth-child(even) {
            background: #f8fafc;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .official-table tbody tr.row-pdf-merah {
            background: #fef2f2 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .official-table tbody tr.row-pdf-merah td {
            border-color: #fca5a5;
            color: #7f1d1d;
        }

        .pill-pdf {
            display: inline-block;
            padding: 1.5px 6px;
            border-radius: 999px;
            font-size: 8.5px;
            font-weight: 700;
            margin-top: 2px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .pill-aman { background: #d1fae5; color: #047857; }
        .pill-segera { background: #fef3c7; color: #b45309; }
        .pill-lewat { background: #fee2e2; color: #dc2626; }
        .pill-kosong { background: #f1f5f9; color: #64748b; }

        .ttd-section {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 10px;
        }
        .ttd-box {
            text-align: center;
            width: 240px;
            font-size: 11px;
        }
        .ttd-space {
            height: 62px;
        }
        .ttd-name {
            font-weight: 800;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        /* [KUIZ-PDF] FRONTEND CSS PRINT: Set kertas A4 Landscape margin 10mm & sembunyikan tombol toolbar saat dicetak ke PDF */
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        @media print {
            body { background: #ffffff; padding: 0; }
            .print-toolbar { display: none !important; }
            .official-paper { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
        }
    </style>
</head>

<body>
    {{-- [KUIZ-PDF] FRONTEND PREVIEW PDF: Data $items, $ringkasan, $labelFilter dikirim dari PembayaranKendaraanController@exportPdf; cetak via window.print() --}}
    <div class="print-toolbar">
        <div>
            <div class="print-toolbar-title">Pratinjau Cetak PDF — Laporan Pembayaran Kendaraan</div>
            <div class="print-toolbar-sub">{{ count($items) }} unit kendaraan • {{ $labelFilter }}</div>
        </div>
        <div class="print-toolbar-actions">
            <a href="{{ $kembaliUrl }}" class="btn-bar">← Kembali</a>
            <button type="button" class="btn-bar btn-bar-pdf" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="official-paper">
        <div>
            <div class="kop-surat-header">
                <div class="kop-logo-box">
                    <img src="{{ asset('dmklogo.png') }}" alt="Logo">
                </div>
                <div class="kop-center-info">
                    <div class="kop-instansi-atas">Sistem Manajemen Inventaris &amp; Aset</div>
                    <div class="kop-nama-pt">Laporan Pembayaran Kendaraan</div>
                    <div class="kop-unit-mitra">Rekapitulasi Jadwal Pajak Tahunan, Pajak 5 Tahunan, dan Uji KIR Kendaraan</div>
                </div>
                <div></div>
            </div>

            <div class="doc-title-block">
                <h1>Laporan Jadwal Pajak &amp; KIR Kendaraan</h1>
                <div class="doc-sub">Filter Aktif: {{ $labelFilter }}</div>
            </div>

            <div class="doc-meta-grid">
                <div>
                    <div class="doc-meta-row"><span class="doc-meta-label">Tanggal Cetak</span><span class="doc-meta-val">: {{ $waktuCetak }}</span></div>
                    <div class="doc-meta-row"><span class="doc-meta-label">Dicetak Oleh</span><span class="doc-meta-val">: {{ $pencetak }} ({{ $isMasterAdmin ? 'Master Admin' : 'Admin' }})</span></div>
                </div>
                <div>
                    <div class="doc-meta-row"><span class="doc-meta-label">Kategori Aset</span><span class="doc-meta-val">: Kendaraan Operasional / Kendaraan</span></div>
                    <div class="doc-meta-row"><span class="doc-meta-label">Jumlah Kendaraan</span><span class="doc-meta-val">: {{ $ringkasan['total'] }} Unit</span></div>
                </div>
            </div>

            <div class="doc-summary-strip">
                <div class="doc-summary-item">
                    <div class="ds-label">Total Kendaraan</div>
                    <div class="ds-val">{{ $ringkasan['total'] }}</div>
                </div>
                <div class="doc-summary-item">
                    <div class="ds-label">Sudah Terjadwal</div>
                    <div class="ds-val" style="color: #047857;">{{ $ringkasan['terisi'] }}</div>
                </div>
                <div class="doc-summary-item">
                    <div class="ds-label">Mendekati Jatuh Tempo</div>
                    <div class="ds-val" style="color: #b45309;">{{ $ringkasan['segera'] }}</div>
                </div>
                <div class="doc-summary-item">
                    <div class="ds-label">Lewat Jatuh Tempo</div>
                    <div class="ds-val" style="color: #dc2626;">{{ $ringkasan['lewat'] }}</div>
                </div>
            </div>

            <table class="official-table">
                <thead>
                    <tr>
                        <th style="width: 34px;">No</th>
                        <th>Kode Aset</th>
                        <th>Nama Kendaraan &amp; Merk</th>
                        <th>Cabang</th>
                        <th>Pajak per Tahun<br><span style="font-weight:500;font-size:8.5px;">Terakhir / Selanjutnya</span></th>
                        <th>Pajak per 5 Tahun<br><span style="font-weight:500;font-size:8.5px;">Terakhir / Selanjutnya</span></th>
                        <th>KIR<br><span style="font-weight:500;font-size:8.5px;">Terakhir / Selanjutnya</span></th>
                        <th>Diperbarui</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $idx => $it)
                        @php
                            $isUrgentPdf = in_array($it['status_ringkas'] ?? '', ['segera', 'lewat'], true);
                        @endphp
                        <tr class="{{ $isUrgentPdf ? 'row-pdf-merah' : '' }}">
                            <td style="text-align: center; font-weight: 700;">{{ $idx + 1 }}</td>
                            <td style="font-weight: 800; color: #1d4ed8; white-space: nowrap;">{{ $it['kode_aset'] }}</td>
                            <td>
                                <div style="font-weight: 700;">{{ $it['nama_aset'] }}</div>
                                @if(!empty($it['merk']))
                                    <div style="color: #475569; font-size: 9px;">Merk: {{ $it['merk'] }}</div>
                                @endif
                            </td>
                            <td>{{ $it['cabang_nama'] }}</td>
                            <td>
                                <div>Terakhir: <strong>{{ $it['pajak_tahunan_terakhir_fmt'] }}</strong></div>
                                <div>Selanjutnya: <strong>{{ $it['pajak_tahunan_selanjutnya_fmt'] }}</strong></div>
                                <span class="pill-pdf pill-{{ $it['pajak_tahunan_status']['kode'] ?? 'kosong' }}">{{ $it['pajak_tahunan_status']['label'] ?? 'Belum Diisi' }}</span>
                            </td>
                            <td>
                                <div>Terakhir: <strong>{{ $it['pajak_5_tahunan_terakhir_fmt'] }}</strong></div>
                                <div>Selanjutnya: <strong>{{ $it['pajak_5_tahunan_selanjutnya_fmt'] }}</strong></div>
                                <span class="pill-pdf pill-{{ $it['pajak_5_tahunan_status']['kode'] ?? 'kosong' }}">{{ $it['pajak_5_tahunan_status']['label'] ?? 'Belum Diisi' }}</span>
                            </td>
                            <td>
                                <div>Terakhir: <strong>{{ $it['kir_terakhir_fmt'] }}</strong></div>
                                <div>Selanjutnya: <strong>{{ $it['kir_selanjutnya_fmt'] }}</strong></div>
                                <span class="pill-pdf pill-{{ $it['kir_status']['kode'] ?? 'kosong' }}">{{ $it['kir_status']['label'] ?? 'Belum Diisi' }}</span>
                            </td>
                            <td style="white-space: nowrap; font-size: 9px; color: #475569;">{{ $it['updated_at'] !== '' ? $it['updated_at'] : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 24px; color: #64748b;">Tidak ada data kendaraan yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ttd-section">
            <div class="ttd-box">
                <div>Dicetak pada {{ $waktuCetak }}</div>
                <div style="margin-top: 4px; font-weight: 700;">Penanggung Jawab Inventaris</div>
                <div class="ttd-space"></div>
                <div class="ttd-name">{{ $pencetak }}</div>
                <div style="color: #64748b; font-size: 10px;">{{ $isMasterAdmin ? 'Master Admin' : 'Admin Inventaris' }}</div>
            </div>
        </div>
    </div>
</body>

</html>
