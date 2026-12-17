<?php

namespace App\Services;

use App\Http\Controllers\AdminPengajuanController;
use App\Http\Controllers\PembayaranKendaraanController;
use App\Http\Controllers\PembayaranSewaBangunanController;
use App\Models\Cabang;
use App\Models\DataStok;
use App\Models\DetailAset;
use App\Models\Kategori;
use App\Models\RiwayatAktivitas;
use App\Models\User;
use App\Support\RolePermission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data dashboard yang dipakai bersama oleh Admin dan Master Admin.
 */
class DashboardRingkasan
{
    /** Waktu disimpan dalam UTC, sedangkan "hari ini" mengikuti WIB. */
    public const ZONA_WAKTU = 'Asia/Jakarta';

    private const STATUS_PERLU_SERVIS = ['Perbaikan', 'Rusak Ringan', 'Rusak Sedang', 'Rusak Berat', 'Rusak Parah'];

    private const WARNA_KONDISI = [
        'Baik' => '#0ca30c',
        'Perawatan' => '#2a78d6',
        'Rusak' => '#d03b3b',
        'Perbaikan' => '#eda100',
        'Lainnya' => '#898781',
    ];

    private const NAMA_BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];

    /**
     * @return array<string, mixed>
     */
    public function susun(?User $pengguna, mixed $cabangDipilih = null): array
    {
        try {
            Kategori::selaraskanKategoriMurni();
            Cabang::pastikanHeadOfficeSelaras();
            DataStok::selaraskanNamaStokResmi();
        } catch (\Throwable $e) {
        }

        $role = $pengguna?->role;
        $boleh = fn (string $modul): bool => RolePermission::isMasterAdmin($role) || RolePermission::can($role, $modul, 'view');

        $daftarCabang = Cabang::orderBy('nama_cabang')->get(['id', 'nama_cabang']);
        $cabang = is_scalar($cabangDipilih) ? $daftarCabang->firstWhere('id', (int) $cabangDipilih) : null;

        $queryAset = fn () => DetailAset::query()->when($cabang, fn ($query) => $query->where('cabang_id', $cabang->id));

        $jatuhTempoKendaraan = $boleh('pembayaran_kendaraan')
            ? collect(PembayaranKendaraanController::daftarJatuhTempo($cabang?->id))
                ->map(fn (array $item): array => $item + ['tipe_tugas' => 'kendaraan'])
            : collect();

        $jatuhTempoSewaBangunan = $boleh('pembayaran_sewa_bangunan')
            ? collect(PembayaranSewaBangunanController::daftarJatuhTempo($cabang?->id))
            : collect();

        $jatuhTempo = $jatuhTempoKendaraan
            ->concat($jatuhTempoSewaBangunan)
            ->sortBy('sisa_hari')
            ->values();

        $stokMenipis = collect();
        if ($boleh('data_stok') && Schema::hasTable('data_stoks')) {
            DataStok::pastikanKolomBatasRestok();
            $stokMenipis = DataStok::query()
                ->orderBy('jumlah')
                ->orderBy('nama_barang')
                ->get()
                ->filter(fn (DataStok $stok): bool => $stok->perluRestok())
                ->values();
        }

        return [
            'daftarCabang' => $daftarCabang,
            'cabangAktif' => $cabang,
            'totalAset' => $queryAset()->count(),
            'totalPerluServis' => $queryAset()->whereIn('status_aset', self::STATUS_PERLU_SERVIS)->count(),
            'jatuhTempo' => $jatuhTempo,
            'jatuhTempoKendaraan' => $jatuhTempoKendaraan,
            'jatuhTempoSewaBangunan' => $jatuhTempoSewaBangunan,
            'totalKendaraanJatuhTempo' => $jatuhTempoKendaraan->pluck('aset_id')->unique()->count(),
            'totalSewaBangunanJatuhTempo' => $jatuhTempoSewaBangunan->pluck('aset_id')->unique()->count(),
            'stokMenipis' => $stokMenipis,
            'pengajuan' => $this->ringkasanPengajuan($boleh('pengajuan'), $cabang?->nama_cabang),
            'kondisiAset' => $this->kondisiAset($queryAset()->select('status_aset', DB::raw('count(*) as total'))->groupBy('status_aset')->get()),
            'pengadaan' => $this->pengadaanBulanan($queryAset(), now(self::ZONA_WAKTU)->year),
            'aktivitas' => $this->aktivitas($boleh('riwayat_aktivitas')),
            'asetPerCabang' => DetailAset::with('cabang')->select('cabang_id', DB::raw('count(*) as total'))->groupBy('cabang_id')->get(),
        ];
    }

    public const JENIS_PENGAJUAN = [
        'lainnya_aset' => 'Pengajuan Aset',
        'perpindahan' => 'Pengajuan Perpindahan',
        'peleburan' => 'Pengajuan Peleburan',
        'servis' => 'Pengajuan Servis',
        'permintaan' => 'Pengajuan Permintaan (Data Stok)',
        'lainnya_stok' => 'Pengajuan Lainnya (Data Stok)',
    ];

    /**
     * @return array{hari_ini: int, total_menunggu: int, total_semua: int, rincian: array<string, int>, rincian_semua: array<string, int>, jenis_per_label: array<string, string>}
     */
    private function ringkasanPengajuan(bool $boleh, ?string $namaCabang): array
    {
        $rincian = array_fill_keys(array_values(self::JENIS_PENGAJUAN), 0);
        $rincianSemua = array_fill_keys(array_values(self::JENIS_PENGAJUAN), 0);
        $hariIni = 0;
        $totalSemua = 0;

        if ($boleh) {
            AdminPengajuanController::pastikanTabelTersedia();

            $baris = Schema::hasTable('pengajuan_asets')
                ? DB::table('pengajuan_asets')->when($namaCabang, fn ($query) => $query->where('cabang_asal', $namaCabang))->get()
                : collect();

            foreach ($baris as $row) {
                $totalSemua++;
                $masuk = $row->created_at ?? $row->tanggal_pengajuan ?? null;
                if ($masuk && Carbon::parse($masuk)->timezone(self::ZONA_WAKTU)->isSameDay(now(self::ZONA_WAKTU))) {
                    $hariIni++;
                }

                $jenisKode = AdminPengajuanController::normalisasiJenisUntukWeb($row->jenis ?? null, $row);
                $label = self::JENIS_PENGAJUAN[$jenisKode] ?? self::JENIS_PENGAJUAN['perpindahan'];
                $rincianSemua[$label]++;

                if (AdminPengajuanController::normalisasiStatusUntukWeb($row->status ?? null) !== 'Menunggu') {
                    continue;
                }

                $rincian[$label]++;
            }
        }

        return [
            'hari_ini' => $hariIni,
            'total_menunggu' => array_sum($rincian),
            'total_semua' => $totalSemua,
            'rincian' => $rincian,
            'rincian_semua' => $rincianSemua,
            'jenis_per_label' => array_flip(self::JENIS_PENGAJUAN),
        ];
    }

    /**
     * @return Collection<int, array{label: string, total: int, warna: string}>
     */
    private function kondisiAset(Collection $baris): Collection
    {
        $jumlah = array_fill_keys(array_keys(self::WARNA_KONDISI), 0);

        foreach ($baris as $row) {
            $status = mb_strtolower(trim((string) $row->status_aset));
            $kelompok = match (true) {
                $status === 'baik' => 'Baik',
                str_contains($status, 'rusak') => 'Rusak',
                str_contains($status, 'perbaik') => 'Perbaikan',
                str_contains($status, 'rawat'), str_contains($status, 'servis'), str_contains($status, 'maintenance') => 'Perawatan',
                default => 'Lainnya',
            };
            $jumlah[$kelompok] += (int) $row->total;
        }

        return collect($jumlah)
            ->map(fn (int $total, string $label): array => ['label' => $label, 'total' => $total, 'warna' => self::WARNA_KONDISI[$label]])
            ->filter(fn (array $item): bool => $item['total'] > 0)
            ->values();
    }

    /**
     * Realisasi pengadaan: barang baru di Data Aset menurut tanggal pengadaannya.
     *
     * @return array{tahun: int, total_barang: int, total_nilai: float, bulan: array<int, array{nama: string, jumlah: int, nilai: float}>}
     */
    private function pengadaanBulanan($query, int $tahun): array
    {
        $bulan = array_map(fn (string $nama): array => ['nama' => $nama, 'jumlah' => 0, 'nilai' => 0.0], self::NAMA_BULAN);

        $baris = $query->whereBetween('tanggal_pengadaan', ["{$tahun}-01-01", "{$tahun}-12-31 23:59:59"])
            ->toBase()
            ->get(['tanggal_pengadaan', 'harga_beli']);

        foreach ($baris as $row) {
            $indeks = (int) substr((string) $row->tanggal_pengadaan, 5, 2) - 1;
            $bulan[$indeks]['jumlah']++;
            $bulan[$indeks]['nilai'] += (float) $row->harga_beli;
        }

        return [
            'tahun' => $tahun,
            'total_barang' => array_sum(array_column($bulan, 'jumlah')),
            'total_nilai' => (float) array_sum(array_column($bulan, 'nilai')),
            'bulan' => $bulan,
        ];
    }

    /**
     * @return array{boleh: bool, hari_ini: int, tujuh_hari: int, terbaru: Collection<int, RiwayatAktivitas>}
     */
    private function aktivitas(bool $boleh): array
    {
        if (! $boleh || ! Schema::hasTable('riwayat_aktivitas')) {
            return ['boleh' => false, 'hari_ini' => 0, 'tujuh_hari' => 0, 'terbaru' => collect()];
        }

        $awalHariIni = today(self::ZONA_WAKTU)->utc();

        return [
            'boleh' => true,
            'hari_ini' => RiwayatAktivitas::where('created_at', '>=', $awalHariIni)->count(),
            'tujuh_hari' => RiwayatAktivitas::where('created_at', '>=', $awalHariIni->copy()->subDays(6))->count(),
            'terbaru' => RiwayatAktivitas::with('user')->latest()->latest('id')->limit(5)->get(),
        ];
    }
}
