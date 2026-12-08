<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak PDF Laporan Pembayaran Sewa Bangunan - {{ $labelFilter }}</title>
    <link rel="icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', Arial, sans-serif; background: #e2e8f0; color: #0f172a; padding: 72px 20px 36px; }
        .print-toolbar { position: fixed; top: 0; left: 0; right: 0; background: #0f172a; color: #f8fafc; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; z-index: 100; }
        .toolbar-title { font-size: 13.5px; font-weight: 700; }
        .toolbar-sub { font-size: 11.5px; color: #94a3b8; }
        .toolbar-actions { display: flex; gap: 10px; align-items: center; }
        .btn-bar { padding: 8px 15px; border-radius: 8px; font-size: 12.5px; font-weight: 700; cursor: pointer; border: 1px solid rgba(255,255,255,0.2); background: #1e293b; color: #e2e8f0; text-decoration: none; font-family: inherit; }
        .btn-bar-pdf { background: #dc2626; border-color: #dc2626; color: #fff; }
        .paper { background: #fff; width: 100%; max-width: 1050px; min-height: 720px; margin: 0 auto; padding: 34px 38px; box-shadow: 0 12px 32px rgba(15,23,42,0.18); border-radius: 4px; display: flex; flex-direction: column; justify-content: space-between; }
        .kop-header { display: grid; grid-template-columns: 84px 1fr 84px; align-items: center; gap: 14px; padding-bottom: 14px; border-bottom: 4px double #0f172a; margin-bottom: 18px; }
        .kop-logo { width: 78px; height: 78px; display: flex; align-items: center; justify-content: center; margin: 0 auto; }
        .kop-logo img { max-width: 76px; max-height: 76px; object-fit: contain; }
        .kop-center { text-align: center; }
        .kop-top { font-size: 10.5px; font-weight: 700; letter-spacing: 1px; color: #1e3a8a; text-transform: uppercase; }
        .kop-main { font-size: 18px; font-weight: 900; color: #0f172a; text-transform: uppercase; margin: 3px 0; }
        .kop-sub { font-size: 11.5px; font-weight: 700; color: #334155; }
        .doc-title { text-align: center; margin-bottom: 14px; }
        .doc-title h1 { font-size: 15px; font-weight: 900; text-transform: uppercase; text-decoration: underline; margin-bottom: 4px; }
        .doc-title div { font-size: 11px; color: #475569; font-weight: 600; }
        .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 14px; margin-bottom: 14px; font-size: 11px; }
        .meta-row { display: flex; gap: 8px; }
        .meta-lbl { width: 125px; font-weight: 700; color: #334155; }
        .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 16px; }
        .summary-box { border: 1px solid #94a3b8; border-radius: 6px; padding: 8px 10px; text-align: center; }
        .summary-box .lbl { font-size: 9px; font-weight: 700; color: #475569; text-transform: uppercase; }
        .summary-box .val { font-size: 14px; font-weight: 800; margin-top: 2px; }
        .report-table { width: 100%; border-collapse: collapse; margin-bottom: 22px; font-size: 10.5px; }
        .report-table th { background: #1a4f91 !important; color: #fff !important; font-weight: 700; text-transform: uppercase; padding: 8px 6px; border: 1px solid #1e3a8a; text-align: center; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .report-table td { padding: 7px 6px; border: 1px solid #cbd5e1; vertical-align: top; line-height: 1.4; }
        .report-table tbody tr:nth-child(even) { background: #f8fafc; }
        .report-table tbody tr.row-merah { background: #fef2f2 !important; }
        .pill { display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 8.5px; font-weight: 700; margin-top: 2px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .pill-aman { background: #d1fae5; color: #047857; }
        .pill-segera { background: #fef3c7; color: #b45309; }
        .pill-lewat { background: #fee2e2; color: #dc2626; }
        .pill-kosong { background: #f1f5f9; color: #64748b; }
        .ttd-wrap { display: flex; justify-content: flex-end; margin-top: 20px; }
        .ttd-box { text-align: center; width: 240px; font-size: 11px; }
        .ttd-space { height: 62px; }
        .ttd-name { font-weight: 800; text-decoration: underline; }
        @page { size: A4 landscape; margin: 10mm; }
        @media print {
            body { background: #fff; padding: 0; }
            .print-toolbar { display: none !important; }
            .paper { box-shadow: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <div>
            <div class="toolbar-title">Pratinjau Cetak PDF — Laporan Pembayaran Sewa Bangunan</div>
            <div class="toolbar-sub">{{ count($items) }} aset bangunan • {{ $labelFilter }}</div>
        </div>
        <div class="toolbar-actions">
            <a href="{{ $kembaliUrl }}" class="btn-bar">&larr; Kembali</a>
            <button type="button" class="btn-bar btn-bar-pdf" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="paper">
        <div>
            <div class="kop-header">
                <div class="kop-logo"><img src="{{ asset('dmklogo.png') }}" alt="Logo DMK"></div>
                <div class="kop-center">
                    <div class="kop-top">Sistem Manajemen Inventaris &amp; Aset</div>
                    <div class="kop-main">Laporan Pembayaran Sewa Bangunan</div>
                    <div class="kop-sub">Rekapitulasi Status (Milik Pribadi, Kontrak, Rekonsiliasi) &amp; Jadwal Sewa Bangunan</div>
                </div>
                <div></div>
            </div>

            <div class="doc-title">
                <h1>Laporan Jadwal Sewa Bangunan</h1>
                <div>Filter Aktif: {{ $labelFilter }}</div>
            </div>

            <div class="meta-grid">
                <div>
                    <div class="meta-row"><span class="meta-lbl">Tanggal Cetak</span><span>: {{ $waktuCetak }}</span></div>
                    <div class="meta-row"><span class="meta-lbl">Dicetak Oleh</span><span>: {{ $pencetak }} ({{ $isMasterAdmin ? 'Master Admin' : 'Admin' }})</span></div>
                </div>
                <div>
                    <div class="meta-row"><span class="meta-lbl">Kategori Aset</span><span>: Tanah dan Bangunan (Sewa Bangunan)</span></div>
                    <div class="meta-row"><span class="meta-lbl">Jumlah Aset</span><span>: {{ $ringkasan['total'] }} Unit</span></div>
                </div>
            </div>

            <div class="summary-grid">
                <div class="summary-box"><div class="lbl">Total Aset Bangunan</div><div class="val">{{ $ringkasan['total'] }}</div></div>
                <div class="summary-box"><div class="lbl">Sudah Terjadwal</div><div class="val" style="color:#047857;">{{ $ringkasan['terisi'] }}</div></div>
                <div class="summary-box"><div class="lbl">Mendekati Jatuh Tempo</div><div class="val" style="color:#b45309;">{{ $ringkasan['segera'] }}</div></div>
                <div class="summary-box"><div class="lbl">Lewat Jatuh Tempo</div><div class="val" style="color:#dc2626;">{{ $ringkasan['lewat'] }}</div></div>
            </div>

            <table class="report-table">
                <thead>
                    <tr>
                        <th style="width:36px;">No</th>
                        <th>Kode Aset</th>
                        <th>Nama Bangunan &amp; Keterangan</th>
                        <th>Cabang</th>
                        <th>Status Sewa Bangunan</th>
                        <th>Pembayaran Terakhir</th>
                        <th>Pembayaran Selanjutnya</th>
                        <th>Status Jadwal</th>
                        <th>Diperbarui</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $idx => $it)
                        @php $isUrgent = in_array($it['status_ringkas'] ?? '', ['segera', 'lewat'], true); @endphp
                        <tr class="{{ $isUrgent ? 'row-merah' : '' }}">
                            <td style="text-align:center;font-weight:700;">{{ $idx + 1 }}</td>
                            <td style="font-weight:800;color:#1d4ed8;white-space:nowrap;">{{ $it['kode_aset'] }}</td>
                            <td>
                                <div style="font-weight:700;">{{ $it['nama_aset'] }}</div>
                                @if(!empty($it['merk']))
                                    <div style="color:#475569;font-size:9.5px;">Keterangan: {{ $it['merk'] }}</div>
                                @endif
                            </td>
                            <td>{{ $it['cabang_nama'] }}</td>
                            <td style="text-align:center;font-weight:700;">{{ $it['jenis_sewa'] !== '' ? $it['jenis_sewa'] : '-' }}</td>
                            <td style="text-align:center;font-weight:700;">{{ $it['kontrak_tahunan_terakhir_fmt'] }}</td>
                            <td style="text-align:center;font-weight:700;">{{ $it['kontrak_tahunan_selanjutnya_fmt'] }}</td>
                            <td style="text-align:center;">
                                <span class="pill pill-{{ $it['kontrak_tahunan_status']['kode'] ?? 'kosong' }}">{{ $it['kontrak_tahunan_status']['label'] ?? 'Belum Diisi' }}</span>
                            </td>
                            <td style="white-space:nowrap;font-size:9.5px;color:#475569;">{{ $it['updated_at'] !== '' ? $it['updated_at'] : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align:center;padding:24px;color:#64748b;">Tidak ada data aset bangunan yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ttd-wrap">
            <div class="ttd-box">
                <div>Dicetak pada {{ $waktuCetak }}</div>
                <div style="margin-top:4px;font-weight:700;">Penanggung Jawab Inventaris</div>
                <div class="ttd-space"></div>
                <div class="ttd-name">{{ $pencetak }}</div>
                <div style="color:#64748b;font-size:10px;">{{ $isMasterAdmin ? 'Master Admin' : 'Admin Inventaris' }}</div>
            </div>
        </div>
    </div>
</body>
</html>
