<?php

namespace App\Services;

use App\Http\Controllers\AdminPengajuanController;
use App\Models\Cabang;
use App\Models\DataStok;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LaporanDataStokService
{
    private const BULAN_INDO = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    /**
     * Ambil daftar pengajuan permintaan data stok yang sudah dinormalisasi & difilter.
     *
     * @param  array<string, string>  $filter
     * @return Collection<int, array<string, mixed>>
     */
    public function ambilDaftarPermintaan(array $filter = []): Collection
    {
        AdminPengajuanController::pastikanTabelTersedia();

        if (! Schema::hasTable('pengajuan_asets')) {
            return collect();
        }

        $stokById = collect();
        $stokByNameLower = collect();
        if (Schema::hasTable('data_stoks')) {
            $allStok = DataStok::orderBy('urutan')->orderBy('id')->get();
            $stokById = $allStok->keyBy('id');
            $stokByNameLower = $allStok->keyBy(fn (DataStok $s) => mb_strtolower(trim((string) $s->nama_barang)));
        }

        $cabangById = Schema::hasTable('cabangs')
            ? Cabang::orderBy('nama_cabang')->get()->keyBy('id')
            : collect();

        $rows = DB::table('pengajuan_asets')
            ->whereIn(DB::raw("LOWER(TRIM(COALESCE(jenis, '')))"), ['permintaan', 'lainnya_stok', 'stok_lainnya'])
            ->orderByDesc(DB::raw('COALESCE(tanggal_pengajuan, DATE(created_at))'))
            ->orderByDesc('id')
            ->get();

        $mapped = $rows->map(function (object $r) use ($stokById, $stokByNameLower, $cabangById) {
            $stokId = isset($r->data_stok_id) && (int) $r->data_stok_id > 0 ? (int) $r->data_stok_id : null;
            $stokObj = $stokId ? $stokById->get($stokId) : null;

            $namaMentah = trim((string) ($r->nama_aset ?? ''));
            if (! $stokObj && empty($r->aset_id) && $namaMentah !== '' && $namaMentah !== '-') {
                $stokObj = $stokByNameLower->get(mb_strtolower($namaMentah));
            }

            $cabAsal = trim((string) ($r->cabang_asal ?? ''));
            $cabTujuan = trim((string) ($r->cabang_tujuan ?? ''));
            $cabMaster = ! empty($r->cabang_tujuan_id) ? $cabangById->get((int) $r->cabang_tujuan_id) : null;

            $cabangTampil = '-';
            if ($cabAsal !== '' && $cabAsal !== '-') {
                $cabangTampil = $cabAsal;
            } elseif ($cabTujuan !== '' && $cabTujuan !== '-') {
                $cabangTampil = $cabTujuan;
            } elseif ($cabMaster) {
                $cabangTampil = (string) $cabMaster->nama_cabang;
            }

            $ruangTampil = trim((string) ($r->ruangan_tujuan ?? ''));
            if ($ruangTampil === '' || $ruangTampil === '-') {
                $ruangTampil = trim((string) ($r->ruangan_asal ?? ''));
            }
            if ($ruangTampil === '') {
                $ruangTampil = '-';
            }

            $namaBarang = ($namaMentah !== '' && $namaMentah !== '-')
                ? $namaMentah
                : ($stokObj ? (string) $stokObj->nama_barang : '-');

            $satuanRow = trim((string) ($r->satuan ?? ''));
            $satuan = ($satuanRow !== '' && $satuanRow !== '-')
                ? $satuanRow
                : ($stokObj && trim((string) ($stokObj->satuan ?? '')) !== '' ? trim((string) $stokObj->satuan) : '-');

            $tglRaw = trim((string) ($r->tanggal_pengajuan ?? ''));
            if ($tglRaw === '' && ! empty($r->created_at)) {
                $tglRaw = substr((string) $r->created_at, 0, 10);
            }
            $tglYmd = preg_match('/^\d{4}-\d{2}-\d{2}/', $tglRaw) ? substr($tglRaw, 0, 10) : '';

            $katLower = mb_strtolower(trim((string) ($r->kategori_nama ?? '')));
            $kodeUpper = mb_strtoupper(trim((string) ($r->kode_aset ?? '')));
            $isStokItem = ($stokObj !== null)
                || $stokId !== null
                || str_contains($katLower, 'stok')
                || str_starts_with($kodeUpper, 'STK');

            $lampiranFile = trim((string) ($r->lampiran ?? ''));
            $jumlah = max(1, (int) ($r->unit_jumlah ?? 1));
            $jumlahDisetujui = (isset($r->jumlah_disetujui) && $r->jumlah_disetujui !== null)
                ? max(1, (int) $r->jumlah_disetujui)
                : null;
            $statusStr = trim((string) ($r->status ?? '')) ?: 'Menunggu';
            $qtyEfektifHarga = (in_array(strtolower($statusStr), ['disetujui', 'selesai'], true) && $jumlahDisetujui !== null)
                ? $jumlahDisetujui
                : $jumlah;
            [$hargaSatuan, $totalHarga] = $this->hitungHargaPermintaan($r, $stokObj, $qtyEfektifHarga);

            return [
                'id' => (int) $r->id,
                'nomor_pengajuan' => (string) ($r->nomor_pengajuan ?? '-'),
                'pemohon' => trim((string) ($r->pemohon ?? '')) ?: '-',
                'divisi' => trim((string) ($r->divisi ?? '')) ?: '-',
                'cabang' => $cabangTampil,
                'cabang_asal' => $cabAsal !== '' ? $cabAsal : '-',
                'cabang_tujuan' => $cabTujuan !== '' ? $cabTujuan : $cabangTampil,
                'ruangan' => $ruangTampil,
                'data_stok_id' => $stokObj ? (int) $stokObj->id : $stokId,
                'stok_saat_ini' => $stokObj ? max(0, (int) $stokObj->jumlah) : null,
                'is_stok_item' => $isStokItem,
                'kode_item' => trim((string) ($r->kode_aset ?? '')) ?: ($stokObj ? ('STK-'.str_pad((string) $stokObj->id, 3, '0', STR_PAD_LEFT)) : '-'),
                'nama_barang' => $namaBarang,
                'kategori' => trim((string) ($r->kategori_nama ?? '')) ?: ($isStokItem ? 'Data Stok' : '-'),
                'jumlah' => $jumlah,
                'jumlah_disetujui' => $jumlahDisetujui,
                'harga_satuan' => $hargaSatuan,
                'total_harga' => $totalHarga,
                'satuan' => $satuan,
                'tanggal_minta' => $tglYmd,
                'tanggal_label' => $this->formatTanggalIndo($tglYmd),
                'waktu_input' => ! empty($r->created_at) ? substr((string) $r->created_at, 11, 5) : '',
                'prioritas' => trim((string) ($r->prioritas ?? '')) ?: 'Normal',
                'status' => $statusStr,
                'sumber' => trim((string) ($r->sumber ?? '')) ?: 'User Mobile',
                'keterangan' => trim((string) ($r->keterangan ?? '')) ?: '-',
                'catatan_admin' => trim((string) ($r->catatan_admin ?? '')),
                'stok_sudah_dipotong' => ! empty($r->stok_sudah_dipotong),
                'lampiran' => $lampiranFile,
                'lampiran_nama' => trim((string) ($r->lampiran_nama ?? $lampiranFile)),
            ];
        });

        return $this->terapkanFilter($mapped, $filter)->values();
    }

    /**
     * Harga yang tersimpan di pengajuan (nilai_estimasi) adalah total untuk seluruh jumlah yang diminta.
     * Jika kosong, dipakai harga satuan barang di Data Stok saat ini.
     *
     * @return array{0: float, 1: float} harga satuan dan total harga
     */
    private function hitungHargaPermintaan(object $pengajuan, ?DataStok $stok, int $jumlah): array
    {
        $totalTersimpan = (float) ($pengajuan->nilai_estimasi ?? 0);
        if ($totalTersimpan > 0) {
            return [round($totalTersimpan / $jumlah, 2), $totalTersimpan];
        }

        $hargaSatuan = (float) ($stok?->harga ?? 0);

        return [$hargaSatuan, $hargaSatuan * $jumlah];
    }

    /**
     * Ubah pilihan tahun / bulan / minggu menjadi rentang tanggal. Minggu dihitung per tanggal dalam bulan:
     * minggu ke-1 tanggal 1-7, ke-2 tanggal 8-14, dan seterusnya; ke-5 berisi sisa tanggal.
     * Bulan tanpa tahun memakai tahun berjalan, minggu tanpa bulan memakai bulan berjalan.
     *
     * @return array{0: string, 1: string}|null tanggal awal dan akhir, null jika tidak ada pilihan periode
     */
    public function rentangPeriode(string $tahun, string $bulan, string $minggu): ?array
    {
        if ($tahun === '' && $bulan === '' && $minggu === '') {
            return null;
        }

        $nomorTahun = $tahun !== '' ? (int) $tahun : (int) now()->year;

        if ($bulan === '' && $minggu === '') {
            return [sprintf('%04d-01-01', $nomorTahun), sprintf('%04d-12-31', $nomorTahun)];
        }

        $awalBulan = Carbon::create($nomorTahun, $bulan !== '' ? (int) $bulan : (int) now()->month, 1)->startOfDay();
        $akhirBulan = $awalBulan->copy()->endOfMonth()->startOfDay();

        if ($minggu === '') {
            return [$awalBulan->toDateString(), $akhirBulan->toDateString()];
        }

        $awal = $awalBulan->copy()->addDays(((int) $minggu - 1) * 7);
        $akhir = (int) $minggu >= 5 ? $akhirBulan : $awal->copy()->addDays(6);

        // Februari 28 hari tidak punya minggu ke-5: awal > akhir sehingga hasilnya kosong.
        return [$awal->toDateString(), $akhir->toDateString()];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, string>  $filter
     * @return Collection<int, array<string, mixed>>
     */
    public function terapkanFilter(Collection $rows, array $filter): Collection
    {
        $cakupan = strtolower(trim((string) ($filter['cakupan'] ?? 'semua')));
        $cabang = trim((string) ($filter['cabang'] ?? ''));
        $barang = trim((string) ($filter['barang'] ?? ''));
        $status = trim((string) ($filter['status'] ?? ''));
        $dari = $this->normalisasiTanggal((string) ($filter['dari'] ?? ''));
        $sampai = $this->normalisasiTanggal((string) ($filter['sampai'] ?? ''));
        $q = mb_strtolower(trim((string) ($filter['q'] ?? '')));

        return $rows->filter(function (array $row) use ($cakupan, $cabang, $barang, $status, $dari, $sampai, $q) {
            if ($cakupan === 'stok_saja' && empty($row['is_stok_item'])) {
                return false;
            }
            if ($cabang !== '' && strcasecmp($row['cabang'], $cabang) !== 0 && ! str_contains(mb_strtolower($row['cabang']), mb_strtolower($cabang))) {
                return false;
            }
            if ($barang !== '') {
                $barangLower = mb_strtolower($barang);
                if (ctype_digit($barang)) {
                    if ((string) ($row['data_stok_id'] ?? '') !== $barang && ! str_contains(mb_strtolower($row['nama_barang']), $barangLower)) {
                        return false;
                    }
                } elseif (strcasecmp($row['nama_barang'], $barang) !== 0 && ! str_contains(mb_strtolower($row['nama_barang']), $barangLower)) {
                    return false;
                }
            }
            if ($status !== '' && strcasecmp($row['status'], $status) !== 0) {
                return false;
            }
            if ($dari !== '' && ($row['tanggal_minta'] === '' || $row['tanggal_minta'] < $dari)) {
                return false;
            }
            if ($sampai !== '' && ($row['tanggal_minta'] === '' || $row['tanggal_minta'] > $sampai)) {
                return false;
            }
            if ($q !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $row['nomor_pengajuan'],
                    $row['pemohon'],
                    $row['divisi'],
                    $row['cabang'],
                    $row['ruangan'],
                    $row['nama_barang'],
                    $row['kode_item'],
                    $row['satuan'],
                    $row['status'],
                    $row['sumber'],
                    $row['keterangan'],
                    $row['tanggal_minta'],
                    $row['tanggal_label'],
                ]));
                if (! str_contains($haystack, $q)) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, int|float>
     */
    public function susunRingkasan(Collection $rows): array
    {
        $cabangUnik = $rows->pluck('cabang')
            ->filter(fn ($c) => $c !== '' && $c !== '-')
            ->map(fn ($c) => mb_strtolower(trim((string) $c)))
            ->unique()
            ->count();

        $pemohonUnik = $rows->pluck('pemohon')
            ->filter(fn ($p) => $p !== '' && $p !== '-')
            ->map(fn ($p) => mb_strtolower(trim((string) $p)))
            ->unique()
            ->count();

        return [
            'total_permintaan' => $rows->count(),
            'total_unit_diminta' => (int) $rows->sum('jumlah'),
            'total_harga' => (float) $rows->reject(fn ($r) => strcasecmp((string) $r['status'], 'Ditolak') === 0)->sum('total_harga'),
            'total_harga_disetujui' => (float) $rows->filter(fn ($r) => in_array(strtolower((string) $r['status']), ['disetujui', 'selesai'], true))->sum('total_harga'),
            'jumlah_cabang_peminta' => $cabangUnik,
            'jumlah_pemohon' => $pemohonUnik,
            'menunggu' => $rows->filter(fn ($r) => strcasecmp((string) $r['status'], 'Menunggu') === 0)->count(),
            'disetujui' => $rows->filter(fn ($r) => in_array(strtolower((string) $r['status']), ['disetujui', 'selesai'], true))->count(),
            'ditolak' => $rows->filter(fn ($r) => strcasecmp((string) $r['status'], 'Ditolak') === 0)->count(),
        ];
    }

    /**
     * @param  array<string, string>  $filter
     */
    public function buatDeskripsiFilter(array $filter): string
    {
        $parts = [];
        $dari = $this->normalisasiTanggal((string) ($filter['dari'] ?? ''));
        $sampai = $this->normalisasiTanggal((string) ($filter['sampai'] ?? ''));

        if ($dari !== '' && $sampai !== '') {
            $parts[] = 'Periode '.$this->formatTanggalIndo($dari).' s/d '.$this->formatTanggalIndo($sampai);
        } elseif ($dari !== '') {
            $parts[] = 'Mulai '.$this->formatTanggalIndo($dari);
        } elseif ($sampai !== '') {
            $parts[] = 'Sampai '.$this->formatTanggalIndo($sampai);
        }

        if (! empty($filter['cabang'])) {
            $parts[] = 'Cabang: '.$filter['cabang'];
        }
        if (! empty($filter['barang'])) {
            $parts[] = 'Barang: '.$filter['barang'];
        }
        if (! empty($filter['status'])) {
            $parts[] = 'Status: '.$filter['status'];
        }
        if (! empty($filter['q'])) {
            $parts[] = 'Cari: "'.$filter['q'].'"';
        }

        return empty($parts) ? 'Semua Periode & Semua Cabang' : implode(' • ', $parts);
    }

    public function formatTanggalIndo(?string $ymd): string
    {
        $clean = trim((string) $ymd);
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $clean, $m)) {
            return $clean !== '' ? $clean : '-';
        }
        $bulan = self::BULAN_INDO[(int) $m[2]] ?? $m[2];

        return (int) $m[3].' '.$bulan.' '.$m[1];
    }

    public function normalisasiTanggal(string $mentah): string
    {
        $teks = trim($mentah);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $teks, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $teks;
        }

        return '';
    }
}
