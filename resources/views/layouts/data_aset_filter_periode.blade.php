@php
    $__gayaSelectFilter = 'padding: 6px 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 13px; outline: none; cursor: pointer;';
    $__gayaLabelFilter = 'font-size: 13px; font-weight: 600; color: var(--text-muted);';
    $__namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
@endphp
<div style="display: flex; align-items: center; gap: 10px;">
    <label for="filterCabangAset" style="{{ $__gayaLabelFilter }}">Cabang:</label>
    <select name="filter_cabang" id="filterCabangAset" onchange="this.form.submit()" style="{{ $__gayaSelectFilter }}">
        <option value="">Semua Cabang</option>
        @foreach($cabangs as $cabang)
            <option value="{{ $cabang->getKey() }}" @selected((string) request('filter_cabang') === (string) $cabang->getKey())>{{ $cabang->nama_cabang }}</option>
        @endforeach
    </select>
</div>

<div style="display: flex; align-items: center; gap: 10px;">
    <label for="filterTahunAset" style="{{ $__gayaLabelFilter }}">Pengadaan:</label>
    <select name="filter_tahun" id="filterTahunAset" onchange="this.form.submit()" style="{{ $__gayaSelectFilter }}">
        <option value="">Semua Tahun</option>
        @foreach($daftarTahun ?? [] as $tahun)
            <option value="{{ $tahun }}" @selected((string) request('filter_tahun') === (string) $tahun)>{{ $tahun }}</option>
        @endforeach
    </select>
    <select name="filter_bulan" aria-label="Bulan pengadaan" onchange="this.form.submit()" style="{{ $__gayaSelectFilter }}">
        <option value="">Semua Bulan</option>
        @foreach($__namaBulan as $nomor => $nama)
            <option value="{{ $nomor }}" @selected((string) request('filter_bulan') === (string) $nomor)>{{ $nama }}</option>
        @endforeach
    </select>
</div>
