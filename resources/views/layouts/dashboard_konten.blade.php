@php
    $isMaster = $isMasterAdmin ?? false;
    $urlDashboard = $isMaster ? route('masteradmin.dashboard') : route('admin.dashboard');
    $urlAset = $isMaster ? route('aset.index') : route('admin.aset.index');
    $urlStok = $isMaster ? route('stok.index') : route('admin.stok.index');
    $urlKendaraan = $isMaster ? route('pembayaran_kendaraan.index') : route('admin.pembayaran_kendaraan.index');
    $urlSewaBangunan = $isMaster ? route('pembayaran_sewa_bangunan.index') : route('admin.pembayaran_sewa_bangunan.index');
    $urlPengajuan = $isMaster ? route('masteradmin.pengajuan.index') : route('admin.pengajuan.index');
    $urlRiwayat = $isMaster ? route('riwayat_aktivitas.index') : route('admin.riwayat_aktivitas.index');
    $totalSewaJatuhTempo = (int) ($totalSewaBangunanJatuhTempo ?? 0);
    $totalGabunganJatuhTempo = $totalKendaraanJatuhTempo + $totalSewaJatuhTempo;
    $urlJatuhTempoKpi = ($totalKendaraanJatuhTempo === 0 && $totalSewaJatuhTempo > 0)
        ? ($urlSewaBangunan.'?filter_urgent=1')
        : ($urlKendaraan.'?filter_urgent=1');
    $totalTugas = $jatuhTempo->count() + $stokMenipis->count();
    $sekarang = now(\App\Services\DashboardRingkasan::ZONA_WAKTU);
    $hariIni = $sekarang->copy()->locale('id')->translatedFormat('l, d M Y');
    $maksPengadaan = max(1, max(array_column($pengadaan['bulan'], 'jumlah')));
    $rupiah = fn (float $nilai): string => 'Rp '.number_format($nilai, 0, ',', '.');
    $totalKondisi = max(1, $kondisiAset->sum('total'));
    $awalSegmen = 0;
@endphp

<style>
    .dash-atas { position: fixed; top: var(--kend-promo-bar-h, 0px); left: var(--sidebar-width, 270px); right: 0; z-index: 90; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px; padding: 14px 25px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05); }
    .dash-panel { scroll-margin-top: 130px; }
    .dash-atas h1 { font-size: 26px; font-weight: 700; color: #1a3157; }
    .dash-tanggal { font-size: 14px; color: #475569; margin-top: 2px; }
    .dash-alat { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }
    .dash-alat input, .dash-alat select { height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; padding: 0 12px; font: inherit; font-size: 13px; color: #1e293b; }
    .dash-alat input { width: 230px; max-width: 100%; }
    .dash-lonceng { position: relative; display: inline-flex; padding: 8px; color: #334155; }
    .dash-lonceng span { position: absolute; top: 0; right: 0; background: #b91c1c; color: #fff; border-radius: 999px; font-size: 10px; font-weight: 700; padding: 1px 5px; }
    .dash-update { font-size: 12px; color: #64748b; }

    .dash-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; }
    .dash-kpi { display: block; text-decoration: none; background: #fff; border: 1px solid #e2e8f0; border-top: 6px solid var(--aksen); border-radius: 10px; padding: 16px 18px; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06); }
    .dash-kpi:hover { box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12); }
    .dash-kpi-judul { font-size: 15px; font-weight: 600; color: #1e293b; }
    .dash-kpi-nilai { font-size: 34px; font-weight: 800; color: var(--angka); line-height: 1.25; }
    .dash-kpi-ket { font-size: 13px; color: var(--angka); }

    .dash-tengah { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 18px; }
    .dash-bawah { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
    .dash-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05); min-width: 0; }
    .dash-panel h2 { font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 12px; }
    .dash-gulir { max-height: 240px; overflow-y: auto; }
    .dash-kosong { padding: 24px 8px; text-align: center; font-size: 13px; color: #64748b; }

    .dash-tugas { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 11px 12px; border-radius: 8px; margin-bottom: 8px; font-size: 13px; color: #1e293b; }
    .dash-tugas.pajak { background: #e8eef5; }
    .dash-tugas.sewa { background: #eef2ff; }
    .dash-tugas.stok { background: #fdf1d8; }
    .dash-tugas-teks { flex: 1; min-width: 180px; }
    .dash-label { font-size: 11px; font-weight: 700; color: #fff; background: #b4541e; border-radius: 6px; padding: 3px 8px; white-space: nowrap; }
    .dash-label.lewat { background: #b91c1c; }
    .dash-tombol { font-size: 12px; font-weight: 600; text-decoration: none; background: #fff; border: 1px solid #94a3b8; color: #334155; border-radius: 6px; padding: 6px 14px; white-space: nowrap; }
    .dash-tombol.hijau { border-color: #5b9a8b; color: #1f6f5c; }

    .dash-baris { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 6.5px 8px; margin: 0 -8px; border-radius: 6px; font-size: 13px; color: #334155; text-decoration: none; transition: background 0.15s ease, color 0.15s ease; }
    .dash-baris:hover { background: #f1f5f9; color: #1a4f91; }
    .dash-baris strong { color: #0f172a; font-weight: 700; }
    .dash-total { display: flex; justify-content: space-between; align-items: center; background: #eef2f7; border-radius: 8px; padding: 10px 12px; margin-top: 8px; font-size: 13.5px; font-weight: 700; color: #0f172a; }
    .dash-tautan { font-size: 12.5px; font-weight: 600; color: #1a4f91; text-decoration: none; }

    .dash-donat { display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 18px; }
    .dash-donat svg { width: 160px; height: 160px; }
    .dash-legenda { list-style: none; flex: 1; min-width: 130px; }
    .dash-legenda li { display: flex; align-items: center; gap: 8px; padding: 4px 0; font-size: 13px; color: #334155; }
    .dash-legenda i { width: 12px; height: 12px; border-radius: 3px; }
    .dash-legenda strong { margin-left: auto; color: #0f172a; }

    .dash-ringkas { font-size: 12.5px; color: #475569; margin-bottom: 10px; }
    .dash-batang { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 4px; }
    .dash-kolom { display: flex; flex-direction: column; align-items: center; gap: 4px; }
    .dash-kolom-area { height: 130px; width: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; border-bottom: 1px solid #cbd5e1; }
    .dash-kolom-angka { font-size: 10px; font-weight: 700; color: #0f172a; margin-bottom: 2px; }
    .dash-kolom-isi { width: 70%; max-width: 18px; background: #2a78d6; border-radius: 4px 4px 0 0; }
    .dash-kolom:hover .dash-kolom-isi { background: #1a4f91; }
    .dash-kolom-nama { font-size: 10px; color: #64748b; }

    .dash-aktivitas { list-style: none; }
    .dash-aktivitas li { position: relative; padding: 0 0 12px 22px; font-size: 13px; color: #1e293b; overflow-wrap: anywhere; }
    .dash-aktivitas li::before { content: ''; position: absolute; left: 0; top: 4px; width: 10px; height: 10px; border-radius: 50%; background: #cbd5e1; }
    .dash-aktivitas small { display: block; color: #64748b; font-size: 11.5px; margin-top: 2px; }

    @media (max-width: 1200px) {
        .dash-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dash-tengah, .dash-bawah { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 768px) {
        /* Di HP sudah ada topbar menu, jadi header dashboard ikut bergulir. */
        .dash-atas { position: static; padding: 0; border: none; box-shadow: none; background: transparent; }
        .dash-atas-ruang { display: none; }
    }
    @media (max-width: 520px) {
        .dash-kpi-grid { gap: 10px; }
        .dash-kpi-nilai { font-size: 26px; }
        .dash-alat, .dash-alat form, .dash-alat input { width: 100%; }
    }
</style>

<div class="dash-atas">
    <div>
        <h1>{{ $judul }}</h1>
        <p class="dash-tanggal">{{ $hariIni }}</p>
    </div>
    <div class="dash-alat">
        <form method="GET" action="{{ $urlAset }}">
            <input type="search" name="search" placeholder="Cari aset di sini..." aria-label="Cari aset">
        </form>
        @php
            $__pisahCabangDash = \App\Models\Cabang::pisahkanHeadOfficeDanCabang($daftarCabang);
            $__hoDash = $__pisahCabangDash['head_office'];
            $__cabangRegulerDash = $__pisahCabangDash['cabangs'];
        @endphp
        <form method="GET" action="{{ $urlDashboard }}">
            <select name="cabang" aria-label="Pilih lokasi atau cabang" onchange="this.form.requestSubmit()">
                <option value="">Semua Lokasi &amp; Cabang</option>
                @if($__hoDash)
                    <optgroup label="Kantor Pusat (Berdiri Sendiri)">
                        <option value="{{ $__hoDash->id }}" @selected($cabangAktif?->id === $__hoDash->id)>{{ $__hoDash->nama_cabang }}</option>
                    </optgroup>
                @endif
                <optgroup label="Daftar Cabang">
                    @foreach($__cabangRegulerDash as $pilihan)
                        <option value="{{ $pilihan->id }}" @selected($cabangAktif?->id === $pilihan->id)>{{ $pilihan->nama_cabang }}</option>
                    @endforeach
                </optgroup>
            </select>
        </form>
        <a class="dash-lonceng" href="#panel-tugas" title="{{ $totalTugas }} pengingat" data-no-loader>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/></svg>
            @if($totalTugas > 0)<span>{{ $totalTugas }}</span>@endif
        </a>
        <div class="dash-update">Update: {{ $sekarang->format('H:i') }} WIB</div>
    </div>
</div>
<div class="dash-atas-ruang" aria-hidden="true"></div>
<script>
    (function () {
        const header = document.querySelector('.dash-atas');
        const ruang = document.querySelector('.dash-atas-ruang');
        // Tinggi header berubah saat isinya turun baris, jadi ruang di bawahnya mengikuti.
        const samakan = function () {
            ruang.style.height = Math.max(0, header.offsetHeight - 25) + 'px';
        };
        samakan();
        if (window.ResizeObserver) new ResizeObserver(samakan).observe(header);
    })();
</script>

<div class="dash-kpi-grid">
    <a class="dash-kpi" href="{{ $urlAset }}{{ $cabangAktif ? '?filter_cabang='.$cabangAktif->id : '' }}" style="--aksen: #3b6ea5; --angka: #1a3157;">
        <div class="dash-kpi-judul">Total Aset</div>
        <div class="dash-kpi-nilai" data-kpi="aset">{{ $totalAset }}</div>
        <div class="dash-kpi-ket">{{ $totalAset }} Aset Terkelola</div>
    </a>
    <a class="dash-kpi" href="{{ $urlAset }}{{ $cabangAktif ? '?filter_cabang='.$cabangAktif->id : '' }}" style="--aksen: #a93b2f; --angka: #99362b;">
        <div class="dash-kpi-judul">Aset Perlu Servis</div>
        <div class="dash-kpi-nilai" data-kpi="servis">{{ $totalPerluServis }}</div>
        <div class="dash-kpi-ket">{{ $totalPerluServis }} Perlu Perhatian</div>
    </a>
    <a class="dash-kpi" href="{{ $urlJatuhTempoKpi }}" style="--aksen: #c8a33a; --angka: #8a6d1d;">
        <div class="dash-kpi-judul">Jatuh Tempo Pajak &amp; Sewa</div>
        <div class="dash-kpi-nilai" data-kpi="jatuh-tempo">{{ $totalGabunganJatuhTempo }}</div>
        <div class="dash-kpi-ket">{{ $totalKendaraanJatuhTempo }} Kendaraan • {{ $totalSewaJatuhTempo }} Sewa Bangunan</div>
    </a>
    <a class="dash-kpi" href="{{ $urlPengajuan }}" style="--aksen: #3d4f7c; --angka: #1a3157;">
        <div class="dash-kpi-judul">Menunggu ACC</div>
        <div class="dash-kpi-nilai" data-kpi="pengajuan-menunggu">{{ $pengajuan['total_menunggu'] }}</div>
        <div class="dash-kpi-ket" data-kpi="pengajuan-hari-ini">{{ $pengajuan['hari_ini'] }} Pengajuan Masuk Hari Ini</div>
    </a>
</div>

<div class="dash-tengah">
    <section class="dash-panel" id="panel-tugas">
        <h2>Pemberitahuan &amp; Tugas Operasional (To-Do)</h2>
        <div class="dash-gulir custom-scroll">
            @foreach($jatuhTempo as $tempo)
                @php
                    $isTugasSewa = ($tempo['tipe_tugas'] ?? '') === 'sewa_bangunan';
                @endphp
                <div class="dash-tugas {{ $isTugasSewa ? 'sewa' : 'pajak' }}">
                    <span class="dash-tugas-teks">{{ $tempo['jenis_label'] }} Jatuh Tempo - {{ $tempo['nama_tampil'] }} ({{ $tempo['kode_aset'] }}) • {{ $tempo['tanggal_fmt'] }}</span>
                    <span class="dash-label {{ $tempo['status_kode'] === 'lewat' ? 'lewat' : '' }}">{{ $tempo['status_lbl'] }}</span>
                    <a class="dash-tombol" href="{{ $isTugasSewa ? $urlSewaBangunan : $urlKendaraan }}?filter_urgent=1">{{ $isTugasSewa ? 'Cek Sewa' : 'Cek Pajak' }}</a>
                </div>
            @endforeach
            @foreach($stokMenipis as $stok)
                <div class="dash-tugas stok">
                    <span class="dash-tugas-teks">{{ $stok->jumlah <= 0 ? 'Stok Habis' : 'Stok Menipis' }}: {{ $stok->nama_barang }} (Sisa {{ $stok->jumlah }} {{ $stok->satuan }}) • Batas Restok: {{ $stok->deskripsiBatasRestok() }}</span>
                    <a class="dash-tombol hijau" href="{{ $urlStok }}?search={{ urlencode($stok->nama_barang) }}">Restok</a>
                </div>
            @endforeach
            @if($totalTugas === 0)
                <div class="dash-kosong">Tidak ada jadwal pajak, sewa kontrak bangunan, maupun stok perlu restok.</div>
            @endif
        </div>
    </section>

    <section class="dash-panel">
        <h2>Ringkasan Pengajuan Menunggu</h2>
        @foreach($pengajuan['rincian'] as $label => $jumlah)
            @php
                $kodeJenisBaris = $pengajuan['jenis_per_label'][$label] ?? 'perpindahan';
            @endphp
            <a class="dash-baris" href="{{ $urlPengajuan }}?jenis={{ $kodeJenisBaris }}">
                <span>{{ $label }}:</span>
                <strong>{{ $jumlah }}</strong>
            </a>
        @endforeach
        <div class="dash-total">
            <span>Total Menunggu: {{ $pengajuan['total_menunggu'] }}</span>
            <a class="dash-tautan" href="{{ $urlPengajuan }}?jenis=semua">Lihat Semua</a>
        </div>
    </section>
</div>

<div class="dash-bawah">
    <section class="dash-panel">
        <h2>Distribusi Aset Berdasarkan Kondisi</h2>
        @if($kondisiAset->isEmpty())
            <div class="dash-kosong">Belum ada data aset.</div>
        @else
            <div class="dash-donat">
                <svg viewBox="0 0 42 42" role="img" aria-label="Grafik lingkaran kondisi aset">
                    @foreach($kondisiAset as $kondisi)
                        @php
                            $porsi = $kondisi['total'] / $totalKondisi * 100;
                            $celah = $kondisiAset->count() > 1 ? min(0.6, $porsi / 2) : 0;
                        @endphp
                        <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $kondisi['warna'] }}" stroke-width="7"
                            stroke-dasharray="{{ round($porsi - $celah, 3) }} {{ round(100 - $porsi + $celah, 3) }}" stroke-dashoffset="{{ round(25 - $awalSegmen, 3) }}">
                            <title>{{ $kondisi['label'] }}: {{ $kondisi['total'] }} aset ({{ number_format($porsi, 1, ',', '.') }}%)</title>
                        </circle>
                        @php $awalSegmen += $porsi; @endphp
                    @endforeach
                    <text x="21" y="21.5" text-anchor="middle" font-size="7" font-weight="800" fill="#1a3157">{{ $totalAset }}</text>
                    <text x="21" y="27" text-anchor="middle" font-size="3.6" fill="#64748b">Total</text>
                </svg>
                <ul class="dash-legenda">
                    @foreach($kondisiAset as $kondisi)
                        <li><i style="background: {{ $kondisi['warna'] }};"></i>{{ $kondisi['label'] }}<strong>{{ $kondisi['total'] }}</strong></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>

    <section class="dash-panel">
        <h2>Realisasi Anggaran Pengadaan {{ $pengadaan['tahun'] }}</h2>
        <p class="dash-ringkas"><strong data-kpi="pengadaan-barang">{{ $pengadaan['total_barang'] }} barang baru</strong> • {{ $rupiah($pengadaan['total_nilai']) }}</p>
        <div class="dash-batang">
            @foreach($pengadaan['bulan'] as $bulan)
                <div class="dash-kolom" title="{{ $bulan['nama'] }} {{ $pengadaan['tahun'] }}: {{ $bulan['jumlah'] }} barang baru, {{ $rupiah($bulan['nilai']) }}">
                    <div class="dash-kolom-area">
                        @if($bulan['jumlah'] > 0)
                            <span class="dash-kolom-angka">{{ $bulan['jumlah'] }}</span>
                            <div class="dash-kolom-isi" style="height: {{ max(3, round($bulan['jumlah'] / $maksPengadaan * 108)) }}px;"></div>
                        @endif
                    </div>
                    <span class="dash-kolom-nama">{{ $bulan['nama'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="dash-panel">
        <h2>Aktivitas Terbaru</h2>
        @if(! $aktivitas['boleh'])
            <div class="dash-kosong">Anda tidak memiliki izin melihat riwayat aktivitas.</div>
        @else
            <p class="dash-ringkas"><strong data-kpi="aktivitas-hari-ini">{{ $aktivitas['hari_ini'] }} aktivitas hari ini</strong> • {{ $aktivitas['tujuh_hari'] }} dalam 7 hari</p>
            <ul class="dash-aktivitas">
                @forelse($aktivitas['terbaru'] as $catatan)
                    <li>
                        <strong>{{ $catatan->user->nama_lengkap ?? 'Sistem' }}</strong> - {{ $catatan->aktivitas }}
                        <small>{{ $catatan->created_at?->locale('id')->diffForHumans() }}</small>
                    </li>
                @empty
                    <li>Belum ada aktivitas.</li>
                @endforelse
            </ul>
            <a class="dash-tautan" href="{{ $urlRiwayat }}">Lihat Semua</a>
        @endif
    </section>
</div>

<section class="dash-panel" style="padding: 0; overflow: hidden;">
    <h2 style="padding: 18px 18px 0; margin: 0;">Distribusi Aset per Cabang</h2>
    @include('layouts.dashboard_grafik_cabang')
</section>
