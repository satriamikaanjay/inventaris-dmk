<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak PDF Laporan Data Stok - {{ $labelFilter }}</title>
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
        .btn-bar { padding: 8px 15px; border-radius: 8px; font-size: 12.5px; font-weight: 700; cursor: pointer; border: 1px solid rgba(255,255,255,0.2); background: #1e293b; color: #e2e8f0; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-bar:hover { background: #334155; }
        .btn-bar-pdf { background: #dc2626; border-color: #dc2626; color: #ffffff; }
        .btn-bar-pdf:hover { background: #b91c1c; }

        .official-paper {
            background: #ffffff;
            width: 100%;
            max-width: 1040px;
            min-height: 760px;
            margin: 0 auto;
            padding: 36px 42px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.18);
            border-radius: 4px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .kop-surat-header {
            display: grid;
            grid-template-columns: 90px 1fr 90px;
            align-items: center;
            gap: 16px;
            padding-bottom: 14px;
            border-bottom: 4px double #0f172a;
            margin-bottom: 18px;
        }
        .kop-logo-box { width: 84px; height: 84px; display: flex; align-items: center; justify-content: center; margin: 0 auto; }
        .kop-logo-box img { max-width: 82px; max-height: 82px; object-fit: contain; }
        .kop-center-info { text-align: center; display: flex; flex-direction: column; gap: 3px; }
        .kop-instansi-atas { font-size: 11px; font-weight: 700; letter-spacing: 1.1px; color: #1e3a8a; text-transform: uppercase; }
        .kop-nama-pt { font-size: 20px; font-weight: 900; color: #0f172a; letter-spacing: 0.6px; text-transform: uppercase; }
        .kop-unit-mitra { font-size: 12px; font-weight: 700; color: #334155; }
        .kop-alamat { font-size: 10.5px; color: #475569; line-height: 1.45; margin-top: 2px; }
        .kop-kontak { font-size: 10.5px; font-weight: 600; color: #1e293b; }

        .doc-title-block { text-align: center; margin-bottom: 16px; }
        .doc-title-block h1 { font-size: 15.5px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.6px; text-decoration: underline; text-underline-offset: 4px; margin-bottom: 4px; }
        .doc-title-block .doc-number { font-size: 11.5px; font-weight: 700; color: #334155; }

        .doc-meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 24px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 11px 15px;
            margin-bottom: 16px;
            font-size: 11.5px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .doc-meta-row { display: flex; gap: 8px; margin-bottom: 3px; }
        .doc-meta-label { width: 132px; font-weight: 700; color: #334155; flex-shrink: 0; }
        .doc-meta-val { font-weight: 600; color: #0f172a; }

        .doc-summary-strip { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin-bottom: 16px; }
        .doc-summary-item { border: 1px solid #94a3b8; border-radius: 6px; padding: 9px 10px; background: #ffffff; text-align: center; }
        .doc-summary-item .ds-label { font-size: 9.5px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 3px; }
        .doc-summary-item .ds-val { font-size: 14px; font-weight: 800; color: #0f172a; }
        .doc-summary-item .ds-sub { font-size: 9.5px; color: #64748b; margin-top: 2px; }

        .official-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 10.5px; }
        .official-table th {
            background: #1F573F !important;
            color: #ffffff !important;
            font-weight: 800;
            text-transform: uppercase;
            padding: 7px 8px;
            border: 1px solid #0f172a;
            text-align: left;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .official-table td { padding: 6px 8px; border: 1px solid #475569; color: #0f172a; vertical-align: top; }
        .official-table tbody tr:nth-child(even) { background: #f8fafc; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .official-table tfoot td { background: #e2e8f0 !important; font-weight: 800; border: 1px solid #0f172a; padding: 7px 8px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        .doc-signature-section { margin-top: 22px; display: grid; grid-template-columns: 1fr 1fr; gap: 40px; page-break-inside: avoid; }
        .sig-box { text-align: center; font-size: 11.5px; display: flex; flex-direction: column; align-items: center; }
        .sig-space { height: 62px; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 10px; font-style: italic; }
        .sig-name { font-weight: 800; text-decoration: underline; color: #0f172a; font-size: 12px; }
        .sig-role { font-size: 10.5px; color: #475569; margin-top: 2px; }

        /* [KUIZ-PDF] FRONTEND CSS PRINT: Mengatur ukuran kertas A4 Landscape, menyembunyikan toolbar layar (.print-toolbar), & mengulang header tabel (thead) di tiap halaman cetak */
        @media print {
            @page { size: A4 landscape; margin: 10mm 12mm; }
            body { background: #ffffff !important; padding: 0 !important; }
            .print-toolbar { display: none !important; }
            .official-paper { box-shadow: none !important; padding: 0 !important; max-width: 100% !important; min-height: 0 !important; }
            thead { display: table-header-group; }
        }
    </style>
</head>

<body>
    {{-- [KUIZ-PDF] FRONTEND TOOLBAR PREVIEW: Muncul hanya di layar (hilang saat cetak) dengan tombol trigger window.print() untuk Save as PDF --}}
    <div class="print-toolbar">
        <div>
            <div class="print-toolbar-title">Preview Cetak PDF Laporan Data Stok &amp; Permintaan</div>
            <div class="print-toolbar-sub">{{ $labelFilter }} • {{ number_format($ringkasan['total_permintaan'], 0, ',', '.') }} Pengajuan ({{ number_format($ringkasan['total_unit_diminta'], 0, ',', '.') }} Item)</div>
        </div>
        <div class="print-toolbar-actions">
            <a href="{{ $backUrl }}" class="btn-bar">&larr; Kembali</a>
            <button type="button" class="btn-bar btn-bar-pdf" onclick="window.print()">Simpan / Cetak PDF</button>
        </div>
    </div>

    <div class="official-paper">
        <div>
            <div class="kop-surat-header">
                <div class="kop-logo-box" id="box-logo-kiri">
                    <img src="{{ asset('dmklogo.png') }}" alt="Logo DMK">
                </div>
                <div class="kop-center-info">
                    <div class="kop-instansi-atas" id="teks-kop-induk">DIVISI MANAJEMEN INVENTARIS &amp; DATA STOK TERPADU</div>
                    <div class="kop-nama-pt" id="teks-kop-pt">PT MITRA ASET NUSANTARA</div>
                    <div class="kop-unit-mitra" id="teks-kop-unit">MITRA RESMI PENGELOLAAN FASILITAS &amp; PERSEDIAAN CABANG</div>
                    <div class="kop-alamat" id="teks-kop-alamat">Jl. Raya Industri No. 88, Kawasan Bisnis Terpadu, Sidoarjo, Jawa Timur 61219</div>
                    <div class="kop-kontak" id="teks-kop-kontak">Telp: (031) 8945-2210 | Email: official@mitraasetnusantara.co.id</div>
                </div>
                <div class="kop-logo-box" id="box-logo-kanan">
                    <img src="{{ asset('dmklogo.png') }}" alt="Logo DMK">
                </div>
            </div>

            <div class="doc-title-block">
                <h1>LAPORAN DATA STOK &amp; PENGAJUAN PERMINTAAN BARANG</h1>
                <div class="doc-number">Nomor: {{ str_pad((string) max(1, $rows->count()), 3, '0', STR_PAD_LEFT) }}/LAP-STK/{{ date('m/Y') }}</div>
            </div>

            <div class="doc-meta-grid">
                <div>
                    <div class="doc-meta-row">
                        <span class="doc-meta-label">Filter Aktif</span>
                        <span class="doc-meta-val">: {{ $labelFilter }}</span>
                    </div>
                    <div class="doc-meta-row">
                        <span class="doc-meta-label">Cabang Filter</span>
                        <span class="doc-meta-val">: {{ ($filter['cabang'] ?? '') !== '' ? $filter['cabang'] : 'Semua Cabang' }}</span>
                    </div>
                </div>
                <div>
                    <div class="doc-meta-row">
                        <span class="doc-meta-label">Dicetak Oleh</span>
                        <span class="doc-meta-val">: {{ $pencetak }} ({{ $isMasterAdmin ? 'Master Admin' : 'Admin' }})</span>
                    </div>
                    <div class="doc-meta-row">
                        <span class="doc-meta-label">Tanggal Cetak</span>
                        <span class="doc-meta-val">: {{ date('d/m/Y H:i') }} WIB</span>
                    </div>
                </div>
            </div>

            <div class="doc-summary-strip">
                <div class="doc-summary-item">
                    <div class="ds-label">Total Pengajuan</div>
                    <div class="ds-val">{{ number_format($ringkasan['total_permintaan'], 0, ',', '.') }}</div>
                    <div class="ds-sub">Permintaan tercatat</div>
                </div>
                <div class="doc-summary-item">
                    <div class="ds-label">Total Item Diminta</div>
                    <div class="ds-val">{{ number_format($ringkasan['total_unit_diminta'], 0, ',', '.') }}</div>
                    <div class="ds-sub">Akumulasi kuantitas</div>
                </div>
                <div class="doc-summary-item">
                    <div class="ds-label">Total Harga</div>
                    <div class="ds-val">Rp {{ number_format($ringkasan['total_harga'], 0, ',', '.') }}</div>
                    <div class="ds-sub">Disetujui: Rp {{ number_format($ringkasan['total_harga_disetujui'], 0, ',', '.') }}</div>
                </div>
                <div class="doc-summary-item">
                    <div class="ds-label">Cabang &amp; Pemohon</div>
                    <div class="ds-val">{{ number_format($ringkasan['jumlah_cabang_peminta'], 0, ',', '.') }} Cabang</div>
                    <div class="ds-sub">{{ number_format($ringkasan['jumlah_pemohon'], 0, ',', '.') }} pemohon berbeda</div>
                </div>
                <div class="doc-summary-item">
                    <div class="ds-label">Status Verifikasi</div>
                    <div class="ds-val">{{ number_format($ringkasan['disetujui'], 0, ',', '.') }} ACC</div>
                    <div class="ds-sub">{{ $ringkasan['menunggu'] }} Menunggu • {{ $ringkasan['ditolak'] }} Ditolak</div>
                </div>
            </div>

            <table class="official-table">
                <thead>
                    <tr>
                        <th style="width: 34px; text-align: center;">No</th>
                        <th>No. Pengajuan</th>
                        <th>Tanggal Minta</th>
                        <th>Pemohon</th>
                        <th>Cabang</th>
                        <th>Barang yang Diminta</th>
                        <th style="text-align: center;">Jumlah &amp; Satuan</th>
                        <th style="text-align: right;">Harga Satuan</th>
                        <th style="text-align: right;">Total Harga</th>
                        <th style="text-align: center;">Status</th>
                        <th>Sumber</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $i => $row)
                        <tr>
                            <td style="text-align: center; font-weight: 700;">{{ $i + 1 }}</td>
                            <td style="font-weight: 700; white-space: nowrap;">{{ $row['nomor_pengajuan'] }}</td>
                            <td style="white-space: nowrap;">{{ $row['tanggal_label'] }}</td>
                            <td>
                                <strong>{{ $row['pemohon'] }}</strong>
                                @if($row['divisi'] !== '-')
                                    <div style="font-size: 9px; color: #475569;">{{ $row['divisi'] }}</div>
                                @endif
                            </td>
                            <td style="font-weight: 600;">{{ $row['cabang'] }}</td>
                            <td style="font-weight: 700;">{{ $row['nama_barang'] }}</td>
                            <td style="text-align: center; font-weight: 800; white-space: nowrap;">
                                {{ number_format($row['jumlah'], 0, ',', '.') }} {{ $row['satuan'] !== '-' ? $row['satuan'] : 'Unit' }}
                            </td>
                            <td style="text-align: right; white-space: nowrap;">{{ $row['harga_satuan'] > 0 ? 'Rp ' . number_format($row['harga_satuan'], 0, ',', '.') : '-' }}</td>
                            <td style="text-align: right; white-space: nowrap; font-weight: 700;">{{ $row['total_harga'] > 0 ? 'Rp ' . number_format($row['total_harga'], 0, ',', '.') : '-' }}</td>
                            <td style="text-align: center; font-weight: 700;">{{ $row['status'] === 'Disetujui' ? 'Disetujui (ACC)' : $row['status'] }}</td>
                            <td style="white-space: nowrap;">{{ $row['sumber'] }}</td>
                            <td>{{ $row['keterangan'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" style="text-align: center; padding: 24px 12px; font-style: italic; color: #475569;">
                                NIHIL — Belum ada data pengajuan permintaan data stok sesuai filter ({{ $labelFilter }}).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" style="text-align: right;">TOTAL KESELURUHAN ({{ number_format($ringkasan['total_permintaan'], 0, ',', '.') }} PENGAJUAN)</td>
                        <td style="text-align: center;">{{ number_format($ringkasan['total_unit_diminta'], 0, ',', '.') }} Item</td>
                        <td style="text-align: right;">Tanpa Ditolak:</td>
                        <td style="text-align: right; white-space: nowrap;">Rp {{ number_format($ringkasan['total_harga'], 0, ',', '.') }}</td>
                        <td colspan="3" style="text-align: center;">{{ $ringkasan['disetujui'] }} Disetujui • {{ $ringkasan['menunggu'] }} Menunggu • {{ $ringkasan['ditolak'] }} Ditolak</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="doc-signature-section">
            <div class="sig-box">
                <div>Mengetahui &amp; Menyetujui,</div>
                <div style="font-weight: 700; margin-top: 2px;">Pimpinan Operasional / Gudang</div>
                <div class="sig-space">( Stempel &amp; Tanda Tangan Resmi )</div>
                <div class="sig-name" id="teks-sig-pimpinan">Bpk. Hendra Wijaya, S.E., M.M.</div>
                <div class="sig-role">Perwakilan Resmi PT Mitra Aset Nusantara</div>
            </div>
            <div class="sig-box">
                <div>Sidoarjo, {{ date('d F Y') }}</div>
                <div style="font-weight: 700; margin-top: 2px;">Disusun &amp; Dicetak Oleh,</div>
                <div class="sig-space">( Tanda Tangan {{ $isMasterAdmin ? 'Master Admin' : 'Admin' }} )</div>
                <div class="sig-name">{{ $pencetak }}</div>
                <div class="sig-role">{{ $isMasterAdmin ? 'Master Admin Inventaris' : 'Admin Operasional' }}</div>
            </div>
        </div>
    </div>

    <input type="hidden" id="lap-stok-pdf-autoprint" value="{{ $autoPrint ? '1' : '0' }}">
    <script>
        (function () {
            // [KUIZ-PDF] FRONTEND JS: Sinkronisasi KOP surat perusahaan dari localStorage ('pengaturan_kop_laporan') agar kop surat dinamis sesuai setting user
            try {
                const rawKop = localStorage.getItem('pengaturan_kop_laporan');
                if (rawKop) {
                    const d = JSON.parse(rawKop);
                    if (d.induk) document.getElementById('teks-kop-induk').textContent = d.induk;
                    if (d.pt) document.getElementById('teks-kop-pt').textContent = d.pt;
                    if (d.unit) document.getElementById('teks-kop-unit').textContent = d.unit;
                    if (d.alamat) document.getElementById('teks-kop-alamat').textContent = d.alamat;
                    if (d.kontak) document.getElementById('teks-kop-kontak').textContent = d.kontak;
                    if (d.pimpinan) document.getElementById('teks-sig-pimpinan').textContent = d.pimpinan;
                }
            } catch (e) {}

            // [KUIZ-PDF] FRONTEND AUTO-PRINT: Jika dikirim parameter ?autoprint=1, otomatis buka dialog Print/Save as PDF browser setelah halaman selesai dimuat
            const shouldAutoPrint = (document.getElementById('lap-stok-pdf-autoprint')?.value || '0') === '1';
            if (shouldAutoPrint) {
                window.addEventListener('load', function () {
                    setTimeout(function () { window.print(); }, 250);
                });
            }
        })();
    </script>
</body>

</html>
