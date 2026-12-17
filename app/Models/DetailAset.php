<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DetailAset extends Model
{
    use HasFactory;

    protected $table = 'detail_aset';

    protected $primaryKey = 'aset_id';

    public static bool $autoSinkronUnit = true;

    private static array $kelompokSebelumUpdate = [];

    /**
     * Ringkasan jumlah master (item/kategori/cabang) yang ikut terhapus pada pembersihan terakhir.
     *
     * @var array{items: int, kategoris: int, cabangs: int}
     */
    public static array $pembersihanTerakhir = [
        'items' => 0,
        'kategoris' => 0,
        'cabangs' => 0,
    ];

    protected $fillable = [
        'item_id',
        'kode_aset',
        'kategori_id',
        'cabang_id',
        'merk',
        'nomor_seri',
        'unit',
        'tanggal_pengadaan',
        'harga_beli',
        'Ruangan',
        'vendor_pengadaan',
        'lokasi_saat_ini',
        'penanggung_jawab',
        'status_aset',
        'status_berjalan',
        'status_maintenance',
        'servis_terakhir',
        'biaya_servis',
        'teknisi',
        'servis_berikutnya',
        'riwayat_mutasi',
        'tanggal_mutasi',
        'status_peleburan',
        'tanggal_peleburan',
        'metode_peleburan',
        'nilai_jual',
        'no_berita_acara',
        'lampiran',
        'foto_barang',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    /**
     * Atur ukuran & margin QR Code hanya dari codingan di sini (tidak bisa diubah dari frontend).
     */
    // [KUIZ-QR] MODEL: Konstanta ukuran default QR Code (300x300 px) & margin (1) agar konsisten di semua label cetak
    public const QR_SIZE = 300;

    public const QR_MARGIN = 1;

    // [KUIZ-QR] MODEL ACCESSOR ($aset->kode_barang): Mengambil nilai kode_aset sebagai teks payload yang ditanam ke dalam QR Code (di-uppercase)
    public function getKodeBarangAttribute(): string
    {
        $kode = $this->attributes['kode_barang'] ?? $this->attributes['kode_aset'] ?? '';
        $clean = strtoupper(trim((string) $kode));

        return $clean !== '' ? $clean : '0000';
    }

    // [KUIZ-QR] MESIN GENERATOR QR: Menggunakan library SimpleSoftwareIO\QrCode (format SVG vektor agar tajam saat dicetak & ringan tanpa ekstensi Imagick)
    public function qrSvg(int $size = self::QR_SIZE,
        int $margin = self::QR_MARGIN): string
    {
        return (string) QrCode::format('svg')
            ->margin($margin)
            ->size($size)
            ->generate($this->kode_barang);
    }

    protected static function booted(): void
    {
        static::creating(function (DetailAset $detail) {
            if ($detail->unit === null || (int) $detail->unit < 1) {
                $detail->unit = 1;
            }
        });

        static::updating(function (DetailAset $detail) {
            if (! self::$autoSinkronUnit) {
                return;
            }
            if ($detail->isDirty(['item_id', 'kategori_id', 'cabang_id'])) {
                self::$kelompokSebelumUpdate[$detail->getKey()] = [
                    $detail->getOriginal('item_id'),
                    $detail->getOriginal('kategori_id'),
                    $detail->getOriginal('cabang_id'),
                ];
            }
        });

        static::saved(function (DetailAset $detail) {
            if (! self::$autoSinkronUnit) {
                return;
            }
            self::sinkronkanUnitKelompok($detail->item_id, $detail->kategori_id, $detail->cabang_id);

            $key = $detail->getKey();
            if (isset(self::$kelompokSebelumUpdate[$key])) {
                $lama = self::$kelompokSebelumUpdate[$key];
                unset(self::$kelompokSebelumUpdate[$key]);
                self::sinkronkanUnitKelompok($lama[0], $lama[1], $lama[2]);
            }
        });

        static::deleted(function (DetailAset $detail) {
            if (self::$autoSinkronUnit) {
                self::sinkronkanUnitKelompok($detail->item_id, $detail->kategori_id, $detail->cabang_id);
            }

            self::$pembersihanTerakhir = self::bersihkanIndukTanpaDetail(
                [$detail->item_id],
                [$detail->kategori_id],
                [$detail->cabang_id]
            );
        });
    }

    /**
     * Hapus master Item, Kategori, dan Cabang yang tidak lagi dipakai di tabel detail_aset.
     *
     * @return array{items: int, kategoris: int, cabangs: int}
     */
    public static function bersihkanIndukTanpaDetail(
        array $itemIds = [],
        array $kategoriIds = [],
        array $cabangIds = []
    ): array {
        $normalisasiId = static function (array $ids): array {
            $hasil = [];
            foreach ($ids as $id) {
                if ($id === null || $id === '') {
                    continue;
                }
                $intId = (int) $id;
                if ($intId > 0) {
                    $hasil[$intId] = $intId;
                }
            }

            return array_values($hasil);
        };

        $kandidatItem = $normalisasiId($itemIds);
        $kandidatKategori = $normalisasiId($kategoriIds);
        $kandidatCabang = $normalisasiId($cabangIds);

        $ringkasan = [
            'items' => 0,
            'kategoris' => 0,
            'cabangs' => 0,
        ];

        if (empty($kandidatItem) && empty($kandidatKategori) && empty($kandidatCabang)) {
            return $ringkasan;
        }

        // Hapus Item lebih dulu sebelum cek Kategori agar relasi kategori pada item terlepas bersih
        foreach ($kandidatItem as $itemId) {
            if (! static::query()->where('item_id', $itemId)->exists()) {
                $item = Item::find($itemId);
                if ($item) {
                    if (! empty($item->kategori_id)) {
                        $kandidatKategori[] = (int) $item->kategori_id;
                    }
                    $ringkasan['items'] += Item::whereKey($itemId)->delete();
                }
            }
        }

        foreach ($normalisasiId($kandidatKategori) as $kategoriId) {
            $masihDipakaiDetail = static::query()->where('kategori_id', $kategoriId)->exists();
            $masihDipakaiViaItem = Item::query()
                ->where('kategori_id', $kategoriId)
                ->whereHas('details')
                ->exists();

            if (! $masihDipakaiDetail && ! $masihDipakaiViaItem) {
                $ringkasan['kategoris'] += Kategori::whereKey($kategoriId)->delete();
            }
        }

        foreach ($kandidatCabang as $cabangId) {
            if (! static::query()->where('cabang_id', $cabangId)->exists()) {
                $ringkasan['cabangs'] += Cabang::whereKey($cabangId)->delete();
            }
        }

        return $ringkasan;
    }

    /**
     * Hapus massal DetailAset sekaligus sinkronkan unit kelompok dan bersihkan master tanpa detail.
     *
     * @return array{deleted: int, kodes: array<int, string>, cleanup: array{items: int, kategoris: int, cabangs: int}}
     */
    public static function hapusMassalDanBersihkan(array $ids): array
    {
        $idsBersih = array_values(array_filter(array_map(
            fn ($v) => trim((string) $v),
            $ids
        ), fn (string $v) => $v !== ''));

        if (empty($idsBersih)) {
            return [
                'deleted' => 0,
                'kodes' => [],
                'cleanup' => ['items' => 0, 'kategoris' => 0, 'cabangs' => 0],
            ];
        }

        return DB::transaction(function () use ($idsBersih) {
            $inst = new static;
            $pk = $inst->getKeyName();
            $rows = collect();
            foreach (array_chunk($idsBersih, 1000) as $chunkIds) {
                $chunkRows = static::query()
                    ->whereIn($pk, $chunkIds)
                    ->get([$pk, 'kode_aset', 'item_id', 'kategori_id', 'cabang_id', 'Ruangan']);
                if ($chunkRows->isNotEmpty()) {
                    $rows = $rows->concat($chunkRows);
                }
            }

            if ($rows->isEmpty()) {
                return [
                    'deleted' => 0,
                    'kodes' => [],
                    'cleanup' => ['items' => 0, 'kategoris' => 0, 'cabangs' => 0],
                ];
            }

            $kodes = [];
            $itemIds = [];
            $kategoriIds = [];
            $cabangIds = [];
            $kelompok = [];

            foreach ($rows as $row) {
                if (! empty($row->kode_aset)) {
                    $kodes[] = (string) $row->kode_aset;
                }
                if (! empty($row->item_id)) {
                    $itemIds[] = (int) $row->item_id;
                }
                if (! empty($row->kategori_id)) {
                    $kategoriIds[] = (int) $row->kategori_id;
                }
                if (! empty($row->cabang_id)) {
                    $cabangIds[] = (int) $row->cabang_id;
                }

                $kunci = self::kunciKelompokUnit($row->item_id, $row->kategori_id, $row->cabang_id);
                $kelompok[$kunci] = [$row->item_id, $row->kategori_id, $row->cabang_id];
            }

            $deletedCount = 0;
            foreach (array_chunk($rows->pluck($pk)->all(), 1000) as $chunkDeleteIds) {
                $deletedCount += static::query()->whereIn($pk, $chunkDeleteIds)->delete();
            }

            foreach ($kelompok as $grp) {
                self::sinkronkanUnitKelompok($grp[0], $grp[1], $grp[2]);
            }

            $cleanup = self::bersihkanIndukTanpaDetail($itemIds, $kategoriIds, $cabangIds);
            self::$pembersihanTerakhir = $cleanup;

            return [
                'deleted' => $deletedCount,
                'kodes' => $kodes,
                'cleanup' => $cleanup,
            ];
        });
    }

    /**
     * Query daftar DetailAset sesuai parameter search, filter_tipe, dan sort dari halaman Data Aset.
     */
    public static function queryTerfilter(?string $search = null, ?string $filterTipe = null, ?string $sort = null, array $filter = [])
    {
        $query = static::with(['item', 'kategori', 'cabang'])
            ->orderBy('aset_id', $sort === 'terlama' ? 'asc' : 'desc');

        $searchTrim = trim((string) ($search ?? ''));
        if ($searchTrim !== '') {
            $query->where(function ($q) use ($searchTrim) {
                $q->where('kode_aset', 'like', "%{$searchTrim}%")
                    ->orWhere('merk', 'like', "%{$searchTrim}%")
                    ->orWhere('nomor_seri', 'like', "%{$searchTrim}%")
                    ->orWhere('Ruangan', 'like', "%{$searchTrim}%")
                    ->orWhere('lokasi_saat_ini', 'like', "%{$searchTrim}%")
                    ->orWhere('penanggung_jawab', 'like', "%{$searchTrim}%")
                    ->orWhere('status_aset', 'like', "%{$searchTrim}%")
                    ->orWhereHas('item', function ($qItem) use ($searchTrim) {
                        $qItem->where('nama_aset', 'like', "%{$searchTrim}%");
                    })
                    ->orWhereHas('kategori', function ($qKat) use ($searchTrim) {
                        $qKat->where('nama_kategori', 'like', "%{$searchTrim}%");
                    })
                    ->orWhereHas('cabang', function ($qCab) use ($searchTrim) {
                        $qCab->where('nama_cabang', 'like', "%{$searchTrim}%");
                    });
            });
        }

        $tipeTrim = trim((string) ($filterTipe ?? ''));
        if ($tipeTrim !== '' && strcasecmp($tipeTrim, 'Semua') !== 0) {
            $tipeLower = mb_strtolower($tipeTrim, 'UTF-8');
            if ($tipeLower === 'tidak ada') {
                $query->where(function ($q) {
                    $q->whereNull('status_berjalan')
                        ->orWhere('status_berjalan', '')
                        ->orWhere('status_berjalan', 'Tidak Ada');
                });
            } elseif (in_array($tipeLower, ['aset tidak terpakai', 'aset tidak dipakai'], true)) {
                $query->whereRaw('LOWER(TRIM(status_berjalan)) IN (?, ?)', ['aset tidak terpakai', 'aset tidak dipakai']);
            } else {
                $query->whereRaw('LOWER(TRIM(status_berjalan)) = ?', [$tipeLower]);
            }
        }

        $filter = self::normalisasiFilterTambahan($filter);

        if ($filter['filter_cabang'] !== null) {
            $query->where('cabang_id', $filter['filter_cabang']);
        }
        if ($filter['filter_tahun'] !== null) {
            $query->whereYear('tanggal_pengadaan', $filter['filter_tahun']);
        }
        if ($filter['filter_bulan'] !== null) {
            $query->whereMonth('tanggal_pengadaan', $filter['filter_bulan']);
        }

        return $query;
    }

    /**
     * Rapikan filter cabang, tahun, dan bulan pengadaan dari input halaman Data Aset.
     *
     * @param  array<string, mixed>  $input
     * @return array{filter_cabang: ?int, filter_tahun: ?int, filter_bulan: ?int}
     */
    public static function normalisasiFilterTambahan(array $input): array
    {
        $angka = static function (mixed $nilai, int $min, int $maks): ?int {
            $teks = is_scalar($nilai) ? trim((string) $nilai) : '';

            return ctype_digit($teks) && (int) $teks >= $min && (int) $teks <= $maks ? (int) $teks : null;
        };

        return [
            'filter_cabang' => $angka($input['filter_cabang'] ?? null, 1, PHP_INT_MAX),
            'filter_tahun' => $angka($input['filter_tahun'] ?? null, 1900, 9999),
            'filter_bulan' => $angka($input['filter_bulan'] ?? null, 1, 12),
        ];
    }

    /**
     * Total harga aset sesuai query. Harga diinput per barang dan satu baris adalah satu barang,
     * sehingga kolom unit (jumlah barang sejenis di cabang) tidak ikut dikalikan.
     */
    public static function totalHarga(Builder $query): float
    {
        return (float) (clone $query)->reorder()->sum('harga_beli');
    }

    /**
     * Daftar tahun pengadaan yang tersedia untuk pilihan filter, terbaru lebih dulu.
     *
     * @return array<int, int>
     */
    public static function daftarTahunPengadaan(): array
    {
        return static::query()
            ->whereNotNull('tanggal_pengadaan')
            ->distinct()
            ->pluck('tanggal_pengadaan')
            ->map(fn ($tanggal): int => (int) substr((string) $tanggal, 0, 4))
            ->filter(fn (int $tahun): bool => $tahun >= 1900)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * Mengambil daftar ID DetailAset yang akan dihapus untuk mode centang biasa maupun centang semua halaman.
     *
     * @return array<int, string>
     */
    public static function resolveIdsUntukBulkDelete(
        array $ids = [],
        bool $selectAll = false,
        array $excludedIds = [],
        ?string $search = null,
        ?string $filterTipe = null,
        array $filter = []
    ): array {
        if ($selectAll) {
            $inst = new static;
            $pk = $inst->getKeyName();
            $query = self::queryTerfilter($search, $filterTipe, null, $filter);

            $excludedNorm = array_values(array_filter(array_map(
                fn ($v) => trim((string) $v),
                $excludedIds
            ), fn (string $v) => $v !== ''));

            if (! empty($excludedNorm)) {
                foreach (array_chunk($excludedNorm, 1000) as $chunkExcl) {
                    $query->whereNotIn($pk, $chunkExcl);
                }
            }

            return $query->pluck($pk)->map(fn ($v) => (string) $v)->all();
        }

        return array_values(array_filter(array_map(
            fn ($v) => trim((string) $v),
            $ids
        ), fn (string $v) => $v !== ''));
    }

    /**
     * Format ringkasan penghapusan master otomatis untuk pesan notifikasi.
     *
     * @param  array{items?: int, kategoris?: int, cabangs?: int}  $cleanup
     */
    public static function formatRingkasanPembersihan(array $cleanup): string
    {
        $bagian = [];
        if (($cleanup['items'] ?? 0) > 0) {
            $bagian[] = $cleanup['items'].' nama aset';
        }
        if (($cleanup['kategoris'] ?? 0) > 0) {
            $bagian[] = $cleanup['kategoris'].' kategori';
        }
        if (($cleanup['cabangs'] ?? 0) > 0) {
            $bagian[] = $cleanup['cabangs'].' cabang';
        }

        return empty($bagian)
            ? ''
            : ' ('.implode(', ', $bagian).' yang tidak terpakai ikut terhapus)';
    }

    public static function normalisasiRuangan($ruangan): string
    {
        $teks = trim((string) ($ruangan ?? ''));

        return ($teks === '' || $teks === '-') ? '-' : $teks;
    }

    /**
     * Mengecek apakah aset termasuk kategori Kendaraan Operasional (satu-satunya kategori yang boleh "Aset Berjalan").
     */
    public static function apakahKendaraanOperasional(?string $namaAset = null, $kategori = null): bool
    {
        $namaKat = null;
        if ($kategori instanceof Kategori) {
            $namaKat = (string) $kategori->nama_kategori;
        } elseif (is_int($kategori) || (is_string($kategori) && ctype_digit(trim($kategori)))) {
            $katId = (int) $kategori;
            if ($katId > 0 && \Illuminate\Support\Facades\Schema::hasTable('kategoris')) {
                $namaKat = (string) (DB::table('kategoris')->where('id', $katId)->value('nama_kategori') ?? '');
            }
        } elseif (is_string($kategori) && trim($kategori) !== '' && trim($kategori) !== '-') {
            $namaKat = $kategori;
        }

        if ($namaKat !== null && trim($namaKat) !== '') {
            return str_contains(mb_strtolower(trim($namaKat), 'UTF-8'), 'kendaraan');
        }

        $norm = mb_strtolower(trim((string) $namaAset), 'UTF-8');
        if ($norm === '' || str_contains($norm, 'miniatur')) {
            return false;
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('items') && \Illuminate\Support\Facades\Schema::hasTable('kategoris')) {
            $katDariItem = DB::table('items as it')
                ->join('kategoris as kt', 'it.kategori_id', '=', 'kt.id')
                ->whereRaw('LOWER(TRIM(it.nama_aset)) = ?', [$norm])
                ->value('kt.nama_kategori');
            if (is_string($katDariItem) && trim($katDariItem) !== '') {
                return str_contains(mb_strtolower(trim($katDariItem), 'UTF-8'), 'kendaraan');
            }
        }

        return preg_match('/\b(mobil|motor|truck|truk|bus|kendaraan|pickup|pick\s*up)\b/u', $norm) === 1;
    }

    /**
     * Alias kompatibilitas lama: kini mengecek seluruh Kendaraan Operasional (bukan hanya Mobil).
     */
    public static function apakahAsetMobil(?string $namaAset, $kategori = null): bool
    {
        return self::apakahKendaraanOperasional($namaAset, $kategori);
    }

    /**
     * Mengecek apakah ruangan atau lokasi spesifik aset berada di Gudang.
     */
    public static function apakahDiGudang(?string $ruangan, ?string $lokasiSaatIni = null): bool
    {
        $rNorm = mb_strtolower(trim((string) $ruangan), 'UTF-8');
        $lNorm = mb_strtolower(trim((string) $lokasiSaatIni), 'UTF-8');

        return ($rNorm !== '' && str_contains($rNorm, 'gudang'))
            || ($lNorm !== '' && str_contains($lNorm, 'gudang'));
    }

    /**
     * Menentukan Tipe Aset (status_berjalan) otomatis sesuai aturan bisnis:
     * - Aset di Gudang => "Aset Tidak Terpakai"
     * - Kategori Kendaraan Operasional (tidak di Gudang) => "Aset Berjalan"
     * - Aset kategori lainnya => "Aset Tidak Berjalan"
     */
    public static function tentukanTipeAsetOtomatis(?string $namaAset, ?string $ruangan = null, ?string $lokasiSaatIni = null, $kategori = null): string
    {
        if (self::apakahDiGudang($ruangan, $lokasiSaatIni)) {
            return 'Aset Tidak Terpakai';
        }
        if (self::apakahKendaraanOperasional($namaAset, $kategori)) {
            return 'Aset Berjalan';
        }

        return 'Aset Tidak Berjalan';
    }

    /**
     * Daftar Tipe Aset (status_berjalan) yang diizinkan berdasarkan kategori (Kendaraan Operasional vs Lainnya).
     * "Aset Berjalan" khusus untuk kategori Kendaraan Operasional.
     *
     * @return array<int, string>
     */
    public static function tipeAsetDiizinkan(?string $namaAset = null, ?string $ruangan = null, ?string $lokasiSaatIni = null, $kategori = null): array
    {
        if (self::apakahKendaraanOperasional($namaAset, $kategori)) {
            return ['Aset Berjalan', 'Aset Tidak Berjalan', 'Aset Tidak Terpakai'];
        }

        return ['Aset Tidak Berjalan', 'Aset Tidak Terpakai'];
    }

    /**
     * Menyeragamkan penulisan Tipe Aset (status_berjalan).
     */
    public static function normalisasiTipeAset(?string $statusBerjalan): string
    {
        $norm = mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $statusBerjalan)), 'UTF-8');

        return match ($norm) {
            'aset berjalan' => 'Aset Berjalan',
            'aset tidak berjalan' => 'Aset Tidak Berjalan',
            'aset tidak dipakai',
            'aset tidak terpakai' => 'Aset Tidak Terpakai',
            default => trim((string) $statusBerjalan),
        };
    }

    /**
     * Memvalidasi atau menyelaraskan Tipe Aset sesuai aturan:
     * - Aset di Gudang => default "Aset Tidak Terpakai"
     * - Kategori Kendaraan Operasional => boleh "Aset Berjalan", "Aset Tidak Berjalan", atau "Aset Tidak Terpakai" (default "Aset Berjalan")
     * - Kategori lainnya => hanya boleh "Aset Tidak Berjalan" atau "Aset Tidak Terpakai" (default "Aset Tidak Berjalan")
     */
    public static function validasiAtauSelaraskanTipeAset(
        ?string $namaAset,
        ?string $statusBerjalan,
        bool $paksaSelaras = false,
        ?string $ruangan = null,
        ?string $lokasiSaatIni = null,
        $kategori = null
    ): ?string {
        $diizinkan = self::tipeAsetDiizinkan($namaAset, $ruangan, $lokasiSaatIni, $kategori);
        $nilaiNorm = self::normalisasiTipeAset($statusBerjalan);

        if ($nilaiNorm === '') {
            return self::tentukanTipeAsetOtomatis($namaAset, $ruangan, $lokasiSaatIni, $kategori);
        }

        if (in_array($nilaiNorm, $diizinkan, true)) {
            return $nilaiNorm;
        }

        return $paksaSelaras ? self::tentukanTipeAsetOtomatis($namaAset, $ruangan, $lokasiSaatIni, $kategori) : null;
    }

    /**
     * Menyelaraskan nilai status_berjalan pada database agar:
     * - Seluruh non-Kendaraan Operasional tidak ada yang memakai "Aset Berjalan".
     * - Kendaraan Operasional (Mobil, Mobil Box, Motor, Truck, dll.) yang belum sinkron otomatis menjadi "Aset Berjalan" (kecuali di Gudang).
     */
    public static function selaraskanTipeBerjalanDatabase(bool $paksaKendaraanKeBerjalan = false): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('detail_aset') || ! \Illuminate\Support\Facades\Schema::hasTable('kategoris')) {
            return;
        }

        $flagPath = storage_path('app/sync_kendaraan_operasional_v1.flag');
        $jalankanMigrasiAwal = $paksaKendaraanKeBerjalan;
        if (! $jalankanMigrasiAwal && ! app()->runningUnitTests() && ! is_file($flagPath)) {
            $jalankanMigrasiAwal = true;
        }

        $rows = DB::table('detail_aset as da')
            ->leftJoin('kategoris as kt', 'da.kategori_id', '=', 'kt.id')
            ->leftJoin('items as it', 'da.item_id', '=', 'it.id')
            ->get([
                'da.aset_id',
                'da.status_berjalan',
                'da.Ruangan',
                'da.lokasi_saat_ini',
                'da.status_aset',
                'kt.nama_kategori',
                'it.nama_aset',
            ]);

        foreach ($rows as $row) {
            $isKendaraan = self::apakahKendaraanOperasional(
                (string) ($row->nama_aset ?? ''),
                (string) ($row->nama_kategori ?? '')
            );
            $normStatus = self::normalisasiTipeAset((string) ($row->status_berjalan ?? ''));
            $diGudang = self::apakahDiGudang($row->Ruangan ?? null, $row->lokasi_saat_ini ?? null);

            if (! $isKendaraan && $normStatus === 'Aset Berjalan') {
                DB::table('detail_aset')
                    ->where('aset_id', $row->aset_id)
                    ->update(['status_berjalan' => $diGudang ? 'Aset Tidak Terpakai' : 'Aset Tidak Berjalan']);
                continue;
            }

            if ($isKendaraan) {
                $kosong = ($normStatus === '' || $normStatus === '-');
                $rusakBeratDilebur = str_contains(mb_strtolower((string) ($row->status_aset ?? ''), 'UTF-8'), 'dilebur');
                if ($kosong || ($jalankanMigrasiAwal && $normStatus === 'Aset Tidak Berjalan' && ! $diGudang && ! $rusakBeratDilebur)) {
                    DB::table('detail_aset')
                        ->where('aset_id', $row->aset_id)
                        ->update(['status_berjalan' => $diGudang ? 'Aset Tidak Terpakai' : 'Aset Berjalan']);
                }
            }
        }

        if ($jalankanMigrasiAwal && ! $paksaKendaraanKeBerjalan && ! app()->runningUnitTests()) {
            @file_put_contents($flagPath, date('c'));
        }
    }

    /**
     * Membentuk kunci pengelompokan unit berdasarkan item, kategori, dan cabang (tanpa memisahkan ruangan).
     */
    private static function kunciKelompokUnit($itemId, $kategoriId, $cabangId): string
    {
        $itemKey = ($itemId !== null && $itemId !== '') ? (string) (int) $itemId : 'null';
        $katKey = ($kategoriId !== null && $kategoriId !== '') ? (string) (int) $kategoriId : 'null';
        $cabKey = ($cabangId !== null && $cabangId !== '') ? (string) (int) $cabangId : 'null';

        return $itemKey.'|'.$katKey.'|'.$cabKey;
    }

    /**
     * Menyelaraskan kolom unit untuk aset dengan nama aset & kategori yang sama di satu cabang.
     */
    public static function sinkronkanUnitKelompok($itemId, $kategoriId, $cabangId): void
    {
        $query = static::query();

        if ($itemId !== null && $itemId !== '') {
            $query->where('item_id', (int) $itemId);
        } else {
            $query->whereNull('item_id');
        }

        if ($kategoriId !== null && $kategoriId !== '') {
            $query->where('kategori_id', (int) $kategoriId);
        } else {
            $query->whereNull('kategori_id');
        }

        if ($cabangId !== null && $cabangId !== '') {
            $query->where('cabang_id', (int) $cabangId);
        } else {
            $query->whereNull('cabang_id');
        }

        $total = (int) (clone $query)->count();
        if ($total > 0) {
            (clone $query)
                ->where(function ($q) use ($total) {
                    $q->whereNull('unit')
                        ->orWhere('unit', '!=', $total);
                })
                ->update(['unit' => $total]);
        }
    }

    /**
     * Menghitung ulang kolom unit seluruh detail_aset per nama aset & kategori di masing-masing cabang.
     */
    public static function sinkronkanSemuaUnit(): int
    {
        $semua = static::query()->get(['aset_id', 'item_id', 'kategori_id', 'cabang_id', 'unit']);
        $kelompok = [];

        foreach ($semua as $row) {
            $kunci = self::kunciKelompokUnit($row->item_id, $row->kategori_id, $row->cabang_id);
            $kelompok[$kunci][] = $row;
        }

        $diperbarui = 0;
        foreach ($kelompok as $daftar) {
            $total = count($daftar);
            $idsUntukUpdate = [];
            foreach ($daftar as $item) {
                if ((int) $item->unit !== $total) {
                    $idsUntukUpdate[] = $item->aset_id;
                }
            }
            if (! empty($idsUntukUpdate)) {
                static::query()->whereIn('aset_id', $idsUntukUpdate)->update(['unit' => $total]);
                $diperbarui += count($idsUntukUpdate);
            }
        }

        return $diperbarui;
    }

    /**
     * Pastikan tabel riwayat_perpindahans tersedia agar pencatatan mutasi (mis. Gudang -> HRD) selalu tersimpan.
     */
    public static function pastikanTabelRiwayatPerpindahan(): bool
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('riwayat_perpindahans')) {
                \Illuminate\Support\Facades\Schema::create('riwayat_perpindahans', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->unsignedBigInteger('aset_id')->nullable()->index();
                    $table->string('kode_aset', 120)->nullable()->index();
                    $table->string('nama_aset', 255)->nullable();
                    $table->unsignedBigInteger('kategori_id')->nullable();
                    $table->string('kategori_nama', 120)->nullable();
                    $table->unsignedBigInteger('cabang_asal_id')->nullable();
                    $table->string('cabang_asal', 120)->nullable();
                    $table->string('ruangan_asal', 120)->nullable();
                    $table->unsignedBigInteger('cabang_tujuan_id')->nullable();
                    $table->string('cabang_tujuan', 120)->nullable();
                    $table->string('ruangan_tujuan', 120)->nullable();
                    $table->string('penanggung_jawab', 150)->nullable();
                    $table->string('sumber', 60)->default('Edit Aset');
                    $table->string('nomor_referensi', 100)->nullable();
                    $table->text('keterangan')->nullable();
                    $table->date('tanggal_perpindahan')->nullable()->index();
                    $table->unsignedBigInteger('created_by')->nullable();
                    $table->timestamps();
                });
            }

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Mencatat 1 baris log riwayat perpindahan aset ke tabel riwayat_perpindahans.
     *
     * @param  array<string, mixed>  $data
     */
    public static function catatRiwayatPerpindahan(array $data): void
    {
        try {
            if (! self::pastikanTabelRiwayatPerpindahan()) {
                return;
            }

            $cabAsal = trim((string) ($data['cabang_asal'] ?? '-')) ?: '-';
            $ruangAsal = self::normalisasiRuangan($data['ruangan_asal'] ?? '-');
            $cabTujuan = trim((string) ($data['cabang_tujuan'] ?? $cabAsal)) ?: $cabAsal;
            $ruangTujuan = self::normalisasiRuangan($data['ruangan_tujuan'] ?? '-');
            $ket = trim((string) ($data['keterangan'] ?? ''));
            if ($ket === '' || $ket === '-') {
                $ket = 'Perpindahan dari '.$ruangAsal.' ('.$cabAsal.') ke '.$ruangTujuan.' ('.$cabTujuan.')';
            }

            DB::table('riwayat_perpindahans')->insert([
                'aset_id' => ! empty($data['aset_id']) ? (int) $data['aset_id'] : null,
                'kode_aset' => trim((string) ($data['kode_aset'] ?? '-')) ?: '-',
                'nama_aset' => trim((string) ($data['nama_aset'] ?? '-')) ?: '-',
                'kategori_id' => ! empty($data['kategori_id']) ? (int) $data['kategori_id'] : null,
                'kategori_nama' => trim((string) ($data['kategori_nama'] ?? '-')) ?: '-',
                'cabang_asal_id' => ! empty($data['cabang_asal_id']) ? (int) $data['cabang_asal_id'] : null,
                'cabang_asal' => $cabAsal,
                'ruangan_asal' => $ruangAsal,
                'cabang_tujuan_id' => ! empty($data['cabang_tujuan_id']) ? (int) $data['cabang_tujuan_id'] : null,
                'cabang_tujuan' => $cabTujuan,
                'ruangan_tujuan' => $ruangTujuan,
                'penanggung_jawab' => trim((string) ($data['penanggung_jawab'] ?? '-')) ?: '-',
                'sumber' => trim((string) ($data['sumber'] ?? 'Edit Aset')) ?: 'Edit Aset',
                'nomor_referensi' => trim((string) ($data['nomor_referensi'] ?? '-')) ?: '-',
                'keterangan' => $ket,
                'tanggal_perpindahan' => ! empty($data['tanggal_perpindahan'])
                    ? substr(trim((string) $data['tanggal_perpindahan']), 0, 10)
                    : date('Y-m-d'),
                'created_by' => $data['created_by'] ?? (\Illuminate\Support\Facades\Auth::check() ? \Illuminate\Support\Facades\Auth::id() : null),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
        }
    }
}
