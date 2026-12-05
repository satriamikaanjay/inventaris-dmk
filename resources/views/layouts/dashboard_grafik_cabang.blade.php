@php
    $dataGrafikCabang = collect($asetPerCabang)
        ->map(fn ($baris) => [
            'nama' => $baris->cabang->nama_cabang ?? 'Tanpa Cabang',
            'total' => (int) $baris->total,
        ])
        ->sortBy([['total', 'desc'], ['nama', 'asc']])
        ->values();

    $totalGrafikCabang = $dataGrafikCabang->sum('total');
    $nilaiTertinggiCabang = max(1, (int) $dataGrafikCabang->max('total'));
@endphp

<style>
    .grafik-cabang { list-style: none; margin: 0; padding: 8px 12px; }
    .grafik-cabang-baris { padding: 10px 8px; border-radius: 8px; }
    .grafik-cabang-baris:hover { background: #f1f5f9; }
    .grafik-cabang-label { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; margin-bottom: 6px; font-size: 13px; }
    .grafik-cabang-nama { font-weight: 600; color: #334155; min-width: 0; overflow-wrap: anywhere; }
    .grafik-cabang-nilai { font-weight: 700; color: #0f172a; white-space: nowrap; }
    .grafik-cabang-persen { font-weight: 500; color: #64748b; }
    .grafik-cabang-lintasan { height: 12px; background: #eef2f7; border-radius: 0 4px 4px 0; }
    .grafik-cabang-batang { height: 100%; min-width: 4px; background: #2a78d6; border-radius: 0 4px 4px 0; }
    .grafik-cabang-baris:hover .grafik-cabang-batang { background: #1a4f91; }
</style>

@if($dataGrafikCabang->isEmpty())
    <div style="padding: 30px 20px; text-align: center; color: #94a3b8; font-size: 13px;">Belum ada distribusi aset.</div>
@else
    <div class="custom-scroll" style="max-height: 450px; overflow-y: auto;">
        <ul class="grafik-cabang">
            @foreach($dataGrafikCabang as $data)
                @php
                    $persenCabang = number_format($data['total'] / max(1, $totalGrafikCabang) * 100, 1, ',', '.');
                    $lebarBatang = round($data['total'] / $nilaiTertinggiCabang * 100, 2);
                @endphp
                <li class="grafik-cabang-baris" title="{{ $data['nama'] }}: {{ $data['total'] }} aset ({{ $persenCabang }}% dari total)">
                    <div class="grafik-cabang-label">
                        <span class="grafik-cabang-nama">{{ $data['nama'] }}</span>
                        <span class="grafik-cabang-nilai">{{ $data['total'] }} Aset <span class="grafik-cabang-persen">({{ $persenCabang }}%)</span></span>
                    </div>
                    <div class="grafik-cabang-lintasan" aria-hidden="true">
                        <div class="grafik-cabang-batang" style="width: {{ $lebarBatang }}%;"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endif
