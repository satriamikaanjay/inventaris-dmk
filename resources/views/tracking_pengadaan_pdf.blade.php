<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak PDF Tracking Pengadaan Aset - {{ $labelDetailAktif }}</title>
    <link rel="icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('dmklogo.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" />

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', Arial, sans-serif; background: #e2e8f0; color: #0f172a; padding: 72px 20px 36px; }

        .print-toolbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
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
        .btn-bar {
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid rgba(255,255,255,0.2);
            background: #1e293b;
            color: #e2e8f0;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-bar:hover { background: #334155; }
        .btn-bar-pdf { background: #dc2626; border-color: #dc2626; color: #ffffff; }
        .btn-bar-pdf:hover { background: #b91c1c; }

        .official-paper {
            background: #ffffff;
            width: 100%;
            max-width: 980px;
            min-height: 1120px;
            margin: 0 auto;
            padding: 40px 46px;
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
            margin-bottom: 20px;
        }
        .kop-logo-box { width: 84px; height: 84px; display: flex; align-items: center; justify-content: center; margin: 0 auto; }
        .kop-logo-box img { max-width: 82px; max-height: 82px; object-fit: contain; }
        .kop-center-info { text-align: center; display: flex; flex-direction: column; gap: 3px; }
        .kop-instansi-atas { font-size: 11px; font-weight: 700; letter-spacing: 1.1px; color: #1e3a8a; text-transform: uppercase; }
        .kop-nama-pt { font-size: 20px; font-weight: 900; color: #0f172a; letter-spacing: 0.6px; text-transform: uppercase; }
        .kop-unit-mitra { font-size: 12px; font-weight: 700; color: #334155; }
        .kop-alamat { font-size: 10.5px; color: #475569; line-height: 1.45; margin-top: 2px; }
        .kop-kontak { font-size: 10.5px; font-weight: 600; color: #1e293b; }

        .doc-title-block { text-align: center; margin-bottom: 18px; }
        .doc-title-block h1 { font-size: 16px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.7px; text-decoration: underline; text-underline-offset: 4px; margin-bottom: 4px; }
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

        .doc-summary-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }
        .doc-summary-item { border: 1px solid #94a3b8; border-radius: 6px; padding: 9px 10px; background: #ffffff; text-align: center; }
        .doc-summary-item .ds-label { font-size: 9.5px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 3px; }
        .doc-summary-item .ds-val { font-size: 14px; font-weight: 800; color: #0f172a; }
        .doc-summary-item .ds-sub { font-size: 9.5px; color: #64748b; margin-top: 2px; }

        .section-caption { font-size: 12.5px; font-weight: 800; color: #0f172a; text-transform: uppercase; margin: 14px 0 8px; letter-spacing: 0.3px; }

        .official-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 10.5px; }
        .official-table th {
            background: #1a4f91 !important;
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
        .official-table tfoot td {
            background: #e2e8f0 !important;
            font-weight: 800;
            border: 1px solid #0f172a;
            padding: 7px 8px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .mono-txt { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700; }

        .doc-signature-section {
            margin-top: 24px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            page-break-inside: avoid;
        }
        .sig-box { text-align: center; font-size: 11.5px; display: flex; flex-direction: column; align-items: center; }
        .sig-space { height: 64px; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 10px; font-style: italic; }
        .sig-name { font-weight: 800; text-decoration: underline; color: #0f172a; font-size: 12px; }
        .sig-role { font-size: 10.5px; color: #475569; margin-top: 2px; }

        @media print {
            @page { size: A4 portrait; margin: 10mm 12mm; }
            body { background: #ffffff !important; padding: 0 !important; }
            .print-toolbar { display: none !important; }
            .official-paper { box-shadow: none !important; padding: 0 !important; max-width: 100% !important; min-height: 0 !important; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>

<body>
    <div class="print-toolbar">
        <div>
            <div class="print-toolbar-title">Pratinjau Cetak PDF — Tracking Pengadaan Aset</div>
            <div class="print-toolbar-sub">Menampilkan {{ count($rekapTanggal) }} tanggal pengadaan dan {{ $detailRows->count() }} rincian aset (seluruh halaman terfilter).</div>
        </div>
        <div class="print-toolbar-actions">
            <a href="{{ route($routeName, request()->except('export', 'autoprint')) }}" class="btn-bar">Kembali ke Tracking</a>
            <button type="button" class="btn-bar btn-bar-pdf" onclick="window.print()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    <div class="official-paper">
        <div>
            <div class="kop-surat-header">
                <div class="kop-logo-box" id="box-logo-kiri">
                    <svg width="78" height="78" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="gradLogoKiriTrk" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#1e3a8a"/>
                                <stop offset="100%" stop-color="#1a4f91"/>
                            </linearGradient>
                        </defs>
                        <circle cx="50" cy="50" r="46" fill="url(#gradLogoKiriTrk)" stroke="#f59e0b" stroke-width="4"/>
                        <circle cx="50" cy="50" r="39" fill="none" stroke="#ffffff" stroke-width="1.2" stroke-dasharray="3,2"/>
                        <path d="M28 62 L50 26 L72 62 Z" fill="none" stroke="#f59e0b" stroke-width="3.5" stroke-linejoin="round"/>
                        <text x="50" y="58" text-anchor="middle" fill="#ffffff" font-family="Inter, Arial, sans-serif" font-size="20" font-weight="900">SM</text>
                        <text x="50" y="77" text-anchor="middle" fill="#fde68a" font-family="Inter, Arial, sans-serif" font-size="7.5" font-weight="800" letter-spacing="1">ASET CORP</text>
                    </svg>
                </div>

                <div class="kop-center-info">
                    <div class="kop-instansi-atas" id="teks-kop-induk">DIVISI MANAJEMEN INVENTARIS &amp; ASET TERPADU</div>
                    <div class="kop-nama-pt" id="teks-kop-pt">PT MITRA ASET NUSANTARA</div>
                    <div class="kop-unit-mitra" id="teks-kop-unit">MITRA RESMI PENGELOLAAN FASILITAS &amp; INVENTARIS CABANG</div>
                    <div class="kop-alamat" id="teks-kop-alamat">Jl. Raya Industri No. 88, Kawasan Bisnis Terpadu, Sidoarjo, Jawa Timur 61219</div>
                    <div class="kop-kontak" id="teks-kop-kontak">Telp: (031) 8945-2210 | Email: official@mitraasetnusantara.co.id | Web: www.mitraasetnusantara.co.id</div>
                </div>

                <div class="kop-logo-box" id="box-logo-kanan">
                    <svg width="78" height="78" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="gradLogoKananTrk" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#065f46"/>
                                <stop offset="100%" stop-color="#10b981"/>
                            </linearGradient>
                        </defs>
                        <polygon points="50,5 89,27 89,73 50,95 11,73 11,27" fill="url(#gradLogoKananTrk)" stroke="#0f172a" stroke-width="3"/>
                        <polygon points="50,12 82,31 82,69 50,88 18,69 18,31" fill="none" stroke="#ffffff" stroke-width="1.2"/>
                        <path d="M36 51 L46 61 L66 39" fill="none" stroke="#ffffff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                        <text x="50" y="76" text-anchor="middle" fill="#ecfdf5" font-family="Inter, Arial, sans-serif" font-size="8" font-weight="800" letter-spacing="0.8">MITRA RESMI</text>
                    </svg>
                </div>
            </div>

            <div class="doc-title-block">
                <h1>LAPORAN TRACKING PENGADAAN &amp; PENAMBAHAN ASET</h1>
                <div class="doc-number">Nomor: {{ str_pad((string) max(1, $detailRows->count()), 3, '0', STR_PAD_LEFT) }}/TRK-PGD/{{ date('m/Y') }}</div>
            </div>

            <div class="doc-meta-grid">
                <div>
                    <div class="doc-meta-row">
                        <span class="doc-meta-label">Periode Pengadaan</span>
                        <span class="doc-meta-val">: {{ $periodeLabel }}</span>
                    </div>
                    <div class="doc-meta-row">
                        <span class="doc-meta-label">Cakupan Rincian</span>
                        <span class="doc-meta-val">: {{ $labelDetailAktif }}</span>
                    </div>
                    <div class="doc-meta-row">
                        <span class="doc-meta-label">Cakupan Cabang</span>
                        <span class="doc-meta-val">: {{ $cabangLabel }}</span>
                    </div>
                </div>
                <div>
                    <div class="doc-meta-row">
                        <span class="doc-meta-label">Filter Kategori</span>
                        <span class="doc-meta-val">: {{ $kategoriLabel }}</span>
                    </div>
                    <div class="doc-meta-row">
                        <span class="doc-meta-label">Kata Kunci</span>
                        <span class="doc-meta-val">: {{ $filter['q'] !== '' ? $filter['q'] : '-' }}</span>
                    </div>
                    <div class="doc-meta-row">
                        <span class="doc-meta-label">Tanggal Cetak</span>
                        <span class="doc-meta-val">: {{ date('d/m/Y H:i') }} WIB &middot; {{ $namaUserCetak }}</span>
                    </div>
                </div>
            </div>

            <div class="doc-summary-strip">
                <div class="doc-summary-item">
                    <div class="ds-label">Total Pengadaan (Filter)</div>
                    <div class="ds-val">{{ number_format($ringkasan['total_aset'], 0, ',', '.') }} Unit</div>
                    <div class="ds-sub">Aset tercatat</div>
                </div>
                <div class="doc-summary-item">
                    <div class="ds-label">Jumlah Tanggal</div>
                    <div class="ds-val">{{ number_format($ringkasan['jumlah_tanggal'], 0, ',', '.') }} Tanggal</div>
                    <div class="ds-sub">Berdasarkan kode aset</div>
                </div>
                <div class="doc-summary-item">
                    <div class="ds-label">Total Nilai Beli</div>
                    <div class="ds-val">Rp {{ number_format($ringkasan['total_nilai'], 0, ',', '.') }}</div>
                    <div class="ds-sub">Akumulasi harga beli</div>
                </div>
                <div class="doc-summary-item">
                    <div class="ds-label">Pengadaan Terbanyak</div>
                    <div class="ds-val">{{ !empty($ringkasan['tanggal_terbanyak']) ? ($ringkasan['tanggal_terbanyak']['jumlah'] . ' Unit') : '-' }}</div>
                    <div class="ds-sub">{{ !empty($ringkasan['tanggal_terbanyak']) ? $ringkasan['tanggal_terbanyak']['label'] : 'Belum ada data' }}</div>
                </div>
            </div>

            <div class="section-caption">I. Rekap Jumlah Pengadaan per Tanggal</div>
            <table class="official-table">
                <thead>
                    <tr>
                        <th style="width: 34px; text-align: center;">NO</th>
                        <th style="width: 118px;">TANGGAL / KODE</th>
                        <th style="width: 78px; text-align: center;">JUMLAH</th>
                        <th>RINCIAN ASET &amp; KODE</th>
                        <th>KATEGORI</th>
                        <th>CABANG</th>
                        <th style="width: 110px; text-align: right;">TOTAL NILAI (RP)</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $sumRekapUnit = 0;
                        $sumRekapNilai = 0.0;
                    @endphp
                    @forelse($rekapTanggal as $idx => $rekap)
                        @php
                            $sumRekapUnit += (int) $rekap['jumlah_aset'];
                            $sumRekapNilai += (float) $rekap['total_nilai'];
                            $itemTxt = collect($rekap['per_item'])->map(fn ($c, $n) => "{$n} ({$c})")->implode(', ');
                            $katTxt = collect($rekap['per_kategori'])->map(fn ($c, $n) => "{$n} ({$c})")->implode(', ');
                            $cabTxt = collect($rekap['per_cabang'])->map(fn ($c, $n) => "{$n} ({$c})")->implode(', ');
                        @endphp
                        <tr>
                            <td style="text-align: center; font-weight: 700;">{{ $idx + 1 }}</td>
                            <td>
                                <div style="font-weight: 700;">{{ $rekap['label_tanggal'] }}</div>
                                <div class="mono-txt" style="font-size: 9.5px; color: #1e40af;">Kode: {{ $rekap['dmy'] }}</div>
                            </td>
                            <td style="text-align: center; font-weight: 800;">{{ number_format($rekap['jumlah_aset'], 0, ',', '.') }} Unit</td>
                            <td>{{ $itemTxt ?: '-' }}</td>
                            <td>{{ $katTxt ?: '-' }}</td>
                            <td>{{ $cabTxt ?: '-' }}</td>
                            <td style="text-align: right; font-weight: 700; white-space: nowrap;">Rp {{ number_format($rekap['total_nilai'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 16px; color: #475569; font-style: italic;">Tidak ada data rekap pengadaan pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align: right;">TOTAL REKAP ({{ count($rekapTanggal) }} TANGGAL)</td>
                        <td style="text-align: center;">{{ number_format($sumRekapUnit, 0, ',', '.') }} Unit</td>
                        <td colspan="3"></td>
                        <td style="text-align: right; white-space: nowrap;">Rp {{ number_format($sumRekapNilai, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>

            <div class="section-caption">II. Rincian Lengkap Aset Hasil Pengadaan ({{ $labelDetailAktif }})</div>
            <table class="official-table">
                <thead>
                    <tr>
                        <th style="width: 32px; text-align: center;">NO</th>
                        <th style="width: 112px;">KODE ASET</th>
                        <th style="width: 82px;">TGL KODE</th>
                        <th>NAMA ASET &amp; MERK</th>
                        <th>KATEGORI</th>
                        <th>CABANG / RUANGAN</th>
                        <th style="width: 48px; text-align: center;">UNIT</th>
                        <th>NO. B.A.</th>
                        <th>STATUS</th>
                        <th style="width: 102px; text-align: right;">HARGA BELI</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalDetailNilai = 0.0; @endphp
                    @forelse($detailRows as $idx => $row)
                        @php $totalDetailNilai += (float) $row['harga_beli']; @endphp
                        <tr>
                            <td style="text-align: center; font-weight: 700;">{{ $idx + 1 }}</td>
                            <td class="mono-txt" style="color: #1a4f91;">{{ $row['kode_aset'] }}</td>
                            <td>
                                <div style="font-weight: 700;">{{ $row['label_tanggal'] }}</div>
                                <div style="font-size: 9px; color: #475569;">{{ $row['dmy'] }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 700;">{{ $row['nama_aset'] }}</div>
                                <div style="font-size: 9.5px; color: #475569;">Merk: {{ $row['merk'] }}</div>
                            </td>
                            <td>{{ $row['nama_kategori'] }}</td>
                            <td>
                                <div style="font-weight: 700;">{{ $row['nama_cabang'] }}</div>
                                <div style="font-size: 9.5px; color: #475569;">Ruang: {{ $row['ruangan'] }}</div>
                            </td>
                            <td style="text-align: center; font-weight: 700;">{{ $row['unit_cabang'] }}</td>
                            <td>{{ $row['no_berita_acara'] }}</td>
                            <td style="font-weight: 700;">{{ $row['status_aset'] }}</td>
                            <td style="text-align: right; font-weight: 700; white-space: nowrap;">{{ $row['harga_beli'] > 0 ? 'Rp ' . number_format($row['harga_beli'], 0, ',', '.') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 16px; color: #475569; font-style: italic;">Tidak ada rincian aset untuk filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="9" style="text-align: right;">TOTAL KESELURUHAN ({{ $detailRows->count() }} ASET TERCATAT)</td>
                        <td style="text-align: right; white-space: nowrap;">Rp {{ number_format($totalDetailNilai, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="doc-signature-section">
            <div class="sig-box">
                <div>Mengetahui &amp; Menyetujui,</div>
                <div style="font-weight: 700; margin-top: 2px;">Pimpinan Operasional / Mitra</div>
                <div class="sig-space">( Stempel &amp; Tanda Tangan Resmi )</div>
                <div class="sig-name" id="teks-sig-pimpinan">Bpk. Hendra Wijaya, S.E., M.M.</div>
                <div class="sig-role">Perwakilan Resmi PT Mitra Aset Nusantara</div>
            </div>

            <div class="sig-box">
                <div>Sidoarjo, {{ date('d F Y') }}</div>
                <div style="font-weight: 700; margin-top: 2px;">Disusun &amp; Disahkan Oleh,</div>
                <div class="sig-space">( Tanda Tangan {{ $isMasterAdmin ? 'Master Admin' : 'Admin' }} )</div>
                <div class="sig-name">{{ $namaUserCetak }}</div>
                <div class="sig-role">{{ $jabatanUserCetak }}</div>
            </div>
        </div>
    </div>

    <input type="hidden" id="tracking-pdf-autoprint" value="{{ $autoPrint ? '1' : '0' }}">
    <script>
        (function () {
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
                const logoKiri = localStorage.getItem('logo_kop_kiri');
                if (logoKiri) {
                    const imgKiri = document.createElement('img');
                    imgKiri.src = logoKiri;
                    imgKiri.alt = 'Logo Kiri';
                    const boxKiri = document.getElementById('box-logo-kiri');
                    if (boxKiri) {
                        boxKiri.innerHTML = '';
                        boxKiri.appendChild(imgKiri);
                    }
                }
                const logoKanan = localStorage.getItem('logo_kop_kanan');
                if (logoKanan) {
                    const imgKanan = document.createElement('img');
                    imgKanan.src = logoKanan;
                    imgKanan.alt = 'Logo Kanan';
                    const boxKanan = document.getElementById('box-logo-kanan');
                    if (boxKanan) {
                        boxKanan.innerHTML = '';
                        boxKanan.appendChild(imgKanan);
                    }
                }
            } catch (e) {}

            // [KUIZ-PDF] FRONTEND AUTO-PRINT: Jika $autoPrint=true (dari TrackingPengadaanController::renderCetakPdf), otomatis panggil window.print() setelah 250ms agar gambar logo selesai dimuat
            const shouldAutoPrint = (document.getElementById('tracking-pdf-autoprint')?.value || '0') === '1';
            if (shouldAutoPrint) {
                window.addEventListener('load', function () {
                    setTimeout(function () { window.print(); }, 250);
                });
            }
        })();
    </script>
</body>

</html>
