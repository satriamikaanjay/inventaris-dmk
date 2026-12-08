<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\DetailAset;
use App\Models\Kategori;
use App\Models\PembayaranSewaBangunan;
use App\Models\RiwayatAktivitas;
use App\Models\RiwayatPembayaranSewaBangunan;
use App\Support\RolePermission;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PembayaranSewaBangunanController extends Controller
{
    public const JENIS_SEWA_VALID = [
        'Milik Pribadi',
        'Kontrak',
        'Rekonsiliasi',
    ];

    private const BULAN_INDO = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public static function pastikanTabelTersedia(): void
    {
        try {
            if (! Schema::hasTable('pembayaran_sewa_bangunans')) {
                Schema::create('pembayaran_sewa_bangunans', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('aset_id')->unique();
                    $table->string('jenis_sewa', 50)->nullable();
                    $table->date('kontrak_tahunan_terakhir')->nullable();
                    $table->date('kontrak_tahunan_selanjutnya')->nullable();
                    $table->unsignedBigInteger('updated_by')->nullable();
                    $table->timestamps();
                });
            } elseif (! Schema::hasColumn('pembayaran_sewa_bangunans', 'jenis_sewa')) {
                Schema::table('pembayaran_sewa_bangunans', function (Blueprint $table) {
                    $table->string('jenis_sewa', 50)->nullable()->after('aset_id');
                });
            }
        } catch (\Throwable $e) {
        }

        try {
            if (! Schema::hasTable('riwayat_pembayaran_sewa_bangunans')) {
                Schema::create('riwayat_pembayaran_sewa_bangunans', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('aset_id')->index();
                    $table->string('kode_aset', 120)->nullable();
                    $table->string('nama_aset', 180)->nullable();
                    $table->string('merk', 150)->nullable();
                    $table->string('cabang_nama', 150)->nullable();
                    $table->string('jenis_sewa', 50)->nullable();
                    $table->date('kontrak_tahunan_terakhir')->nullable();
                    $table->date('kontrak_tahunan_selanjutnya')->nullable();
                    $table->text('ringkasan_perubahan')->nullable();
                    $table->unsignedBigInteger('user_id')->nullable();
                    $table->string('user_nama', 150)->nullable();
                    $table->string('user_role', 60)->nullable();
                    $table->timestamps();
                });
            } elseif (! Schema::hasColumn('riwayat_pembayaran_sewa_bangunans', 'jenis_sewa')) {
                Schema::table('riwayat_pembayaran_sewa_bangunans', function (Blueprint $table) {
                    $table->string('jenis_sewa', 50)->nullable()->after('cabang_nama');
                });
            }
        } catch (\Throwable $e) {
        }
    }

    public static function normalisasiTanggalYmd($mentah): ?string
    {
        $teks = trim((string) ($mentah ?? ''));
        if ($teks === '') {
            return null;
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $teks, $m)) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return $teks;
            }
        }

        return null;
    }

    public static function hitungTanggalSelanjutnya(?string $tanggalTerakhirYmd): ?string
    {
        if (! $tanggalTerakhirYmd) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $tanggalTerakhirYmd)
                ->startOfDay()
                ->addYearNoOverflow()
                ->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function formatTanggalIndo(?string $ymd): string
    {
        if (! $ymd) {
            return '-';
        }
        try {
            $dt = Carbon::createFromFormat('Y-m-d', $ymd);
            $bulan = self::BULAN_INDO[(int) $dt->format('n')] ?? $dt->format('m');

            return $dt->format('d').' '.$bulan.' '.$dt->format('Y');
        } catch (\Throwable $e) {
            return (string) $ymd;
        }
    }

    public static function hitungStatusJatuhTempo(?string $selanjutnyaYmd): array
    {
        if (! $selanjutnyaYmd) {
            return ['kode' => 'kosong', 'label' => 'Belum Diisi', 'sisa_hari' => null];
        }

        try {
            $hariIni = Carbon::today();
            $target = Carbon::createFromFormat('Y-m-d', $selanjutnyaYmd)->startOfDay();
            $sisaHari = (int) $hariIni->diffInDays($target, false);

            if ($sisaHari < 0) {
                return ['kode' => 'lewat', 'label' => 'Lewat '.abs($sisaHari).' hari', 'sisa_hari' => $sisaHari];
            }
            if ($sisaHari === 0) {
                return ['kode' => 'lewat', 'label' => 'Jatuh Tempo Hari Ini', 'sisa_hari' => 0];
            }
            if ($sisaHari <= 30) {
                return ['kode' => 'segera', 'label' => $sisaHari.' hari lagi', 'sisa_hari' => $sisaHari];
            }

            return ['kode' => 'aman', 'label' => 'Aktif', 'sisa_hari' => $sisaHari];
        } catch (\Throwable $e) {
            return ['kode' => 'kosong', 'label' => 'Belum Diisi', 'sisa_hari' => null];
        }
    }

    public static function apakahAsetBangunan(DetailAset $aset): bool
    {
        $namaItem = mb_strtolower(trim((string) ($aset->item->nama_aset ?? '')), 'UTF-8');
        $namaKat = mb_strtolower(trim((string) ($aset->kategori->nama_kategori ?? '')), 'UTF-8');

        if ($namaItem !== '' && str_contains($namaItem, 'bangunan')) {
            return true;
        }

        return $namaKat !== '' && (str_contains($namaKat, 'bangunan') || str_contains($namaKat, 'tanah'));
    }

    private static function scopeQueryAsetBangunan($query)
    {
        return $query->where(function ($outer) {
            $outer->whereHas('item', function ($qIt) {
                $qIt->whereRaw('LOWER(nama_aset) LIKE ?', ['%bangunan%']);
            })->orWhereHas('kategori', function ($qKat) {
                $qKat->whereRaw('LOWER(nama_kategori) LIKE ?', ['%bangunan%'])
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%tanah%']);
            });
        });
    }

    public static function hitungRingkasanJatuhTempo(): array
    {
        $daftar = self::daftarJatuhTempo();
        $item = collect($daftar);

        return [
            'total_bangunan_urgent' => $item->pluck('aset_id')->unique()->count(),
            'total_item_urgent' => $item->count(),
            'total_lewat' => $item->where('status_kode', 'lewat')->count(),
            'total_segera' => $item->where('status_kode', 'segera')->count(),
            'contoh' => array_slice($daftar, 0, 3),
        ];
    }

    /**
     * Daftar kontrak sewa tanah & bangunan yang mendekati jatuh tempo (<= 30 hari) atau sudah lewat.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function daftarJatuhTempo(?int $cabangId = null): array
    {
        self::pastikanTabelTersedia();
        $daftarUrgent = [];

        try {
            if (! Schema::hasTable('pembayaran_sewa_bangunans') || ! Schema::hasTable('detail_aset')) {
                return [];
            }

            $rows = PembayaranSewaBangunan::with([
                'detailAset' => function ($q) {
                    $q->select('aset_id', 'item_id', 'kategori_id', 'cabang_id', 'kode_aset', 'merk')
                        ->with(['item:id,nama_aset', 'kategori:id,nama_kategori', 'cabang:id,nama_cabang']);
                },
            ])->get();

            foreach ($rows as $row) {
                $aset = $row->detailAset;
                if (! $aset || ($cabangId !== null && (int) $aset->cabang_id !== $cabangId)) {
                    continue;
                }
                if (! self::apakahAsetBangunan($aset)) {
                    continue;
                }
                $jenisSewaRow = trim((string) ($row->jenis_sewa ?? ''));
                if (mb_strtolower($jenisSewaRow, 'UTF-8') === 'milik pribadi') {
                    continue;
                }
                if (empty($row->kontrak_tahunan_selanjutnya)) {
                    continue;
                }

                $st = self::hitungStatusJatuhTempo($row->kontrak_tahunan_selanjutnya);
                if ($st['kode'] !== 'lewat' && $st['kode'] !== 'segera') {
                    continue;
                }

                $namaItem = trim((string) ($aset->item->nama_aset ?? 'Bangunan'));
                $merk = trim((string) ($aset->merk ?? ''));
                $namaCabang = trim((string) ($aset->cabang->nama_cabang ?? '-'));
                $namaTampil = ($merk !== '' && $merk !== '-') ? ($namaItem.' — '.$merk) : $namaItem;
                if ($namaCabang !== '' && $namaCabang !== '-' && ! str_contains(mb_strtolower($namaTampil, 'UTF-8'), mb_strtolower($namaCabang, 'UTF-8'))) {
                    $namaTampil .= ' ('.$namaCabang.')';
                }

                $jenisLabel = $jenisSewaRow !== '' ? ('Sewa Bangunan ('.$jenisSewaRow.')') : 'Sewa Bangunan';
                $daftarUrgent[] = [
                    'aset_id' => (int) $aset->aset_id,
                    'kode_aset' => (string) ($aset->kode_aset ?? '-'),
                    'nama_tampil' => $namaTampil,
                    'cabang_nama' => $namaCabang !== '' ? $namaCabang : '-',
                    'jenis_sewa' => $jenisSewaRow,
                    'jenis_label' => $jenisLabel,
                    'tipe_tugas' => 'sewa_bangunan',
                    'status_kode' => $st['kode'],
                    'status_lbl' => $st['label'],
                    'sisa_hari' => $st['sisa_hari'] ?? 9999,
                    'tanggal_fmt' => self::formatTanggalIndo($row->kontrak_tahunan_selanjutnya),
                ];
            }

            usort($daftarUrgent, fn ($a, $b) => ($a['sisa_hari'] <=> $b['sisa_hari']));
        } catch (\Throwable $e) {
        }

        return $daftarUrgent;
    }

    private function formatKartuBangunan(DetailAset $aset, ?PembayaranSewaBangunan $bayar, bool $isMasterAdmin): array
    {
        $jenisSewa = trim((string) ($bayar?->jenis_sewa ?? ''));
        $isMilikPribadi = mb_strtolower($jenisSewa, 'UTF-8') === 'milik pribadi';
        $lastYmd = $isMilikPribadi ? null : ($bayar?->kontrak_tahunan_terakhir ?: null);
        $nextYmd = $isMilikPribadi ? null : ($bayar?->kontrak_tahunan_selanjutnya ?: null);
        $st = $isMilikPribadi
            ? ['kode' => 'aman', 'label' => 'Milik Pribadi', 'sisa_hari' => null]
            : self::hitungStatusJatuhTempo($nextYmd);

        $namaItem = trim((string) ($aset->item->nama_aset ?? 'Bangunan'));
        $merk = trim((string) ($aset->merk ?? ''));
        $ruangan = trim((string) ($aset->Ruangan ?? ''));
        $namaTampil = ($merk !== '' && $merk !== '-') ? ($namaItem.' — '.$merk) : $namaItem;

        $simpanRoute = $isMasterAdmin
            ? 'pembayaran_sewa_bangunan.simpan'
            : 'admin.pembayaran_sewa_bangunan.simpan';

        return [
            'aset_id' => (int) $aset->aset_id,
            'kode_aset' => (string) ($aset->kode_aset ?? '-'),
            'nama_aset' => $namaItem,
            'merk' => ($merk !== '' && $merk !== '-') ? $merk : '',
            'ruangan' => ($ruangan !== '' && $ruangan !== '-') ? $ruangan : '',
            'nama_tampil' => $namaTampil,
            'kategori_nama' => (string) ($aset->kategori->nama_kategori ?? 'Tanah dan Bangunan'),
            'cabang_id' => $aset->cabang_id ? (int) $aset->cabang_id : null,
            'cabang_nama' => (string) ($aset->cabang->nama_cabang ?? '-'),
            'status_aset' => (string) ($aset->status_aset ?? 'Baik'),
            'jenis_sewa' => $jenisSewa,
            'kontrak_tahunan_terakhir' => $lastYmd ?? '',
            'kontrak_tahunan_terakhir_fmt' => self::formatTanggalIndo($lastYmd),
            'kontrak_tahunan_selanjutnya' => $nextYmd ?? '',
            'kontrak_tahunan_selanjutnya_fmt' => self::formatTanggalIndo($nextYmd),
            'kontrak_tahunan_status' => $st,
            'status_ringkas' => $st['kode'],
            'ada_isi' => (bool) ($jenisSewa !== '' || $lastYmd || $nextYmd),
            'simpan_url' => route($simpanRoute, ['asetId' => $aset->aset_id]),
            'updated_at' => $bayar?->updated_at ? $bayar->updated_at->format('d/m/Y H:i') : '',
        ];
    }

    private static function formatBarisRiwayat(RiwayatPembayaranSewaBangunan $r): array
    {
        $merk = trim((string) ($r->merk ?? ''));
        $namaAset = trim((string) ($r->nama_aset ?? 'Bangunan'));
        $namaTampil = ($merk !== '' && $merk !== '-') ? ($namaAset.' — '.$merk) : $namaAset;

        return [
            'id' => (int) $r->id,
            'aset_id' => (int) $r->aset_id,
            'kode_aset' => (string) ($r->kode_aset ?? '-'),
            'nama_aset' => $namaAset,
            'merk' => ($merk !== '' && $merk !== '-') ? $merk : '',
            'nama_tampil' => $namaTampil,
            'cabang_nama' => (string) ($r->cabang_nama ?? '-'),
            'jenis_sewa' => trim((string) ($r->jenis_sewa ?? '')),
            'kontrak_tahunan_terakhir' => $r->kontrak_tahunan_terakhir ?: '',
            'kontrak_tahunan_terakhir_fmt' => self::formatTanggalIndo($r->kontrak_tahunan_terakhir),
            'kontrak_tahunan_selanjutnya' => $r->kontrak_tahunan_selanjutnya ?: '',
            'kontrak_tahunan_selanjutnya_fmt' => self::formatTanggalIndo($r->kontrak_tahunan_selanjutnya),
            'ringkasan_perubahan' => (string) ($r->ringkasan_perubahan ?? '-'),
            'user_nama' => (string) ($r->user_nama ?? 'Sistem'),
            'user_role' => (string) ($r->user_role ?? 'Admin'),
            'waktu_fmt' => $r->created_at ? $r->created_at->format('d/m/Y H:i:s') : '-',
        ];
    }

    private function ambilDaftarBangunan(bool $isMasterAdmin): array
    {
        self::pastikanTabelTersedia();
        Kategori::selaraskanKategoriMurni();

        $query = DetailAset::with([
            'item:id,nama_aset',
            'kategori:id,nama_kategori,kode_kategori',
            'cabang:id,nama_cabang',
        ]);
        self::scopeQueryAsetBangunan($query);

        $asets = $query
            ->orderBy('kode_aset')
            ->orderBy('aset_id')
            ->get([
                'aset_id', 'item_id', 'kategori_id', 'cabang_id',
                'kode_aset', 'merk', 'Ruangan', 'status_aset',
            ]);

        $asetIds = $asets->pluck('aset_id')->all();
        $mapBayar = ! empty($asetIds)
            ? PembayaranSewaBangunan::whereIn('aset_id', $asetIds)->get()->keyBy('aset_id')
            : collect();

        return $asets->map(function (DetailAset $aset) use ($mapBayar, $isMasterAdmin) {
            return $this->formatKartuBangunan($aset, $mapBayar->get($aset->aset_id), $isMasterAdmin);
        })->values()->all();
    }

    private function ambilDaftarRiwayat(int $limit = 300): array
    {
        self::pastikanTabelTersedia();

        return RiwayatPembayaranSewaBangunan::orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (RiwayatPembayaranSewaBangunan $r) => self::formatBarisRiwayat($r))
            ->values()
            ->all();
    }

    private function terapkanFilterLaporan(array $items, Request $request): array
    {
        $keyword = mb_strtolower(trim((string) $request->query('q', '')));
        $cabang = trim((string) $request->query('cabang', 'Semua'));
        $status = trim((string) $request->query('status', 'Semua'));

        return array_values(array_filter($items, function (array $item) use ($keyword, $cabang, $status) {
            if ($cabang !== '' && $cabang !== 'Semua' && ($item['cabang_nama'] ?? '') !== $cabang) {
                return false;
            }
            $adaIsi = ! empty($item['ada_isi']);
            if ($status === 'terisi' && ! $adaIsi) {
                return false;
            }
            if ($status === 'kosong' && $adaIsi) {
                return false;
            }
            if ($status === 'urgent' && ! in_array($item['status_ringkas'] ?? '', ['segera', 'lewat'], true)) {
                return false;
            }
            if ($status === 'segera' && ($item['status_ringkas'] ?? '') !== 'segera') {
                return false;
            }
            if ($status === 'lewat' && ($item['status_ringkas'] ?? '') !== 'lewat') {
                return false;
            }
            if ($keyword !== '') {
                $hay = mb_strtolower(implode(' ', [
                    $item['kode_aset'] ?? '',
                    $item['nama_aset'] ?? '',
                    $item['merk'] ?? '',
                    $item['ruangan'] ?? '',
                    $item['nama_tampil'] ?? '',
                    $item['kategori_nama'] ?? '',
                    $item['cabang_nama'] ?? '',
                ]));
                if (! str_contains($hay, $keyword)) {
                    return false;
                }
            }

            return true;
        }));
    }

    private function hitungRingkasanItems(array $items): array
    {
        $total = count($items);
        $terisi = 0;
        $segera = 0;
        $lewat = 0;

        foreach ($items as $it) {
            if (! empty($it['ada_isi'])) {
                $terisi++;
            }
            if (($it['status_ringkas'] ?? '') === 'lewat') {
                $lewat++;
            } elseif (($it['status_ringkas'] ?? '') === 'segera') {
                $segera++;
            }
        }

        return [
            'total' => $total,
            'terisi' => $terisi,
            'kosong' => max(0, $total - $terisi),
            'segera' => $segera,
            'lewat' => $lewat,
        ];
    }

    private function buatDeskripsiFilter(Request $request): string
    {
        $parts = [];
        $cabang = trim((string) $request->query('cabang', 'Semua'));
        $status = trim((string) $request->query('status', 'Semua'));
        $q = trim((string) $request->query('q', ''));

        if ($cabang !== '' && $cabang !== 'Semua') {
            $parts[] = 'Cabang: '.$cabang;
        }
        $mapStatus = [
            'terisi' => 'Sudah Diisi',
            'kosong' => 'Belum Diisi',
            'urgent' => 'Perlu Perhatian (<= 30 Hari & Lewat)',
            'segera' => 'Mendekati Jatuh Tempo (<= 30 Hari)',
            'lewat' => 'Lewat Jatuh Tempo',
        ];
        if ($status !== '' && $status !== 'Semua' && isset($mapStatus[$status])) {
            $parts[] = 'Status: '.$mapStatus[$status];
        }
        if ($q !== '') {
            $parts[] = 'Pencarian: "'.$q.'"';
        }

        return empty($parts) ? 'Semua Aset Tanah & Bangunan' : implode(' • ', $parts);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $role = $user ? $user->role : null;
        $isMasterAdmin = RolePermission::isMasterAdmin($role);
        $bolehLihat = $isMasterAdmin || RolePermission::can($role, 'pembayaran_sewa_bangunan', 'view');
        $bolehEdit = $isMasterAdmin || RolePermission::can($role, 'pembayaran_sewa_bangunan', 'edit');
        $bolehEkspor = $isMasterAdmin || RolePermission::can($role, 'pembayaran_sewa_bangunan', 'export');

        $items = $bolehLihat ? $this->ambilDaftarBangunan($isMasterAdmin) : [];
        $riwayat = $bolehLihat ? $this->ambilDaftarRiwayat(300) : [];

        if ($request->has('_poll_pembayaran_sewa_bangunan_rt')) {
            return response()->json([
                'success' => true,
                'boleh_lihat' => $bolehLihat,
                'boleh_edit' => $bolehEdit,
                'boleh_ekspor' => $bolehEkspor,
                'items' => $items,
                'riwayat' => $riwayat,
                'sewa_bangunan_due' => self::hitungRingkasanJatuhTempo(),
            ]);
        }

        $cabangs = Cabang::orderBy('nama_cabang')->get(['id', 'nama_cabang']);
        $pollUrl = route($isMasterAdmin ? 'pembayaran_sewa_bangunan.index' : 'admin.pembayaran_sewa_bangunan.index');
        $exportExcelUrl = route($isMasterAdmin ? 'pembayaran_sewa_bangunan.export.excel' : 'admin.pembayaran_sewa_bangunan.export.excel');
        $exportPdfUrl = route($isMasterAdmin ? 'pembayaran_sewa_bangunan.export.pdf' : 'admin.pembayaran_sewa_bangunan.export.pdf');

        return view('pembayaran_sewa_bangunan', [
            'isMasterAdmin' => $isMasterAdmin,
            'bolehLihat' => $bolehLihat,
            'bolehEdit' => $bolehEdit,
            'bolehEkspor' => $bolehEkspor,
            'items' => $items,
            'riwayat' => $riwayat,
            'cabangs' => $cabangs,
            'pollUrl' => $pollUrl,
            'exportExcelUrl' => $exportExcelUrl,
            'exportPdfUrl' => $exportPdfUrl,
        ]);
    }

    public function simpan(Request $request, $asetId)
    {
        self::pastikanTabelTersedia();

        $user = Auth::user();
        $role = $user ? $user->role : null;
        $isMasterAdmin = RolePermission::isMasterAdmin($role);

        if (! $isMasterAdmin && (! RolePermission::can($role, 'pembayaran_sewa_bangunan', 'view') || ! RolePermission::can($role, 'pembayaran_sewa_bangunan', 'edit'))) {
            return RolePermission::denyResponse($request, 'Anda tidak memiliki izin mengubah jadwal Pembayaran Sewa Kontrak Tanah dan Bangunan. Hubungi Master Admin.');
        }

        $query = DetailAset::with(['item:id,nama_aset', 'kategori:id,nama_kategori,kode_kategori', 'cabang:id,nama_cabang'])
            ->where('aset_id', (int) $asetId);
        self::scopeQueryAsetBangunan($query);
        $aset = $query->first();

        if (! $aset) {
            return response()->json([
                'success' => false,
                'message' => 'Data aset bangunan tidak ditemukan.',
            ], 404);
        }

        $rawJenis = trim((string) $request->input('jenis_sewa', ''));
        $jenisSewa = null;
        if ($rawJenis !== '') {
            $cocokJenis = null;
            foreach (self::JENIS_SEWA_VALID as $opsiJenis) {
                if (mb_strtolower($rawJenis, 'UTF-8') === mb_strtolower($opsiJenis, 'UTF-8')) {
                    $cocokJenis = $opsiJenis;
                    break;
                }
            }
            if ($cocokJenis === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status Sewa Bangunan harus salah satu dari: Milik Pribadi, Kontrak, atau Rekonsiliasi.',
                ], 422);
            }
            $jenisSewa = $cocokJenis;
        }

        $isMilikPribadi = ($jenisSewa === 'Milik Pribadi');
        $rawLast = trim((string) $request->input('kontrak_tahunan_terakhir', ''));
        $lastYmd = $isMilikPribadi ? null : self::normalisasiTanggalYmd($rawLast);
        if (! $isMilikPribadi && $rawLast !== '' && $lastYmd === null) {
            return response()->json([
                'success' => false,
                'message' => 'Format tanggal Pembayaran Terakhir Sewa Bangunan tidak valid.',
            ], 422);
        }

        if ($isMilikPribadi) {
            $nextYmd = null;
        } elseif ($request->exists('kontrak_tahunan_selanjutnya')) {
            $rawNext = trim((string) $request->input('kontrak_tahunan_selanjutnya', ''));
            $nextYmd = self::normalisasiTanggalYmd($rawNext);
            if ($rawNext !== '' && $nextYmd === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format tanggal Pembayaran Selanjutnya Sewa Bangunan tidak valid.',
                ], 422);
            }
        } else {
            $nextYmd = self::hitungTanggalSelanjutnya($lastYmd);
        }

        $bayar = PembayaranSewaBangunan::updateOrCreate(
            ['aset_id' => $aset->aset_id],
            [
                'jenis_sewa' => $jenisSewa,
                'kontrak_tahunan_terakhir' => $lastYmd,
                'kontrak_tahunan_selanjutnya' => $nextYmd,
                'updated_by' => Auth::id(),
            ]
        );

        if ($isMilikPribadi) {
            $ringkasanText = 'Sewa Bangunan: Milik Pribadi (tanpa jadwal sewa).';
        } elseif ($lastYmd || $nextYmd || $jenisSewa) {
            $prefJenis = $jenisSewa ? ('['.$jenisSewa.'] ') : '';
            $ringkasanText = 'Sewa Bangunan '.$prefJenis.': '.self::formatTanggalIndo($lastYmd).' → '.self::formatTanggalIndo($nextYmd);
        } else {
            $ringkasanText = 'Jadwal sewa bangunan dikosongkan.';
        }

        $namaAsetSimpan = trim((string) ($aset->item->nama_aset ?? 'Bangunan'));
        $merkSimpan = trim((string) ($aset->merk ?? ''));
        $userNama = $user ? trim((string) ($user->nama_lengkap ?? $user->name ?? 'Admin')) : 'Sistem';
        $userRoleLabel = $isMasterAdmin ? 'Master Admin' : Str::title(str_replace('_', ' ', (string) ($role ?? 'Admin')));

        $riwayatRow = RiwayatPembayaranSewaBangunan::create([
            'aset_id' => $aset->aset_id,
            'kode_aset' => (string) ($aset->kode_aset ?? '-'),
            'nama_aset' => $namaAsetSimpan,
            'merk' => ($merkSimpan !== '' && $merkSimpan !== '-') ? $merkSimpan : null,
            'cabang_nama' => (string) ($aset->cabang->nama_cabang ?? '-'),
            'jenis_sewa' => $jenisSewa,
            'kontrak_tahunan_terakhir' => $lastYmd,
            'kontrak_tahunan_selanjutnya' => $nextYmd,
            'ringkasan_perubahan' => $ringkasanText,
            'user_id' => Auth::id(),
            'user_nama' => $userNama,
            'user_role' => $userRoleLabel,
        ]);

        try {
            if (class_exists(RiwayatAktivitas::class)) {
                RiwayatAktivitas::create([
                    'user_id' => Auth::id(),
                    'aktivitas' => 'Memperbarui Sewa Bangunan '.($aset->kode_aset ?? '-').' ('.$namaAsetSimpan.') — '.$ringkasanText,
                    'modul' => 'Pembayaran Sewa Bangunan',
                    'status' => 'Berhasil',
                ]);
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Data Sewa Bangunan '.($aset->kode_aset ?? '').' berhasil disimpan & dicatat di Riwayat.',
            'item' => $this->formatKartuBangunan($aset, $bayar, $isMasterAdmin),
            'riwayat_baru' => self::formatBarisRiwayat($riwayatRow),
            'sewa_bangunan_due' => self::hitungRingkasanJatuhTempo(),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        $role = $user ? $user->role : null;
        $isMasterAdmin = RolePermission::isMasterAdmin($role);

        if (! $isMasterAdmin && (! RolePermission::can($role, 'pembayaran_sewa_bangunan', 'view') || ! RolePermission::can($role, 'pembayaran_sewa_bangunan', 'export'))) {
            return RolePermission::denyResponse($request, 'Anda tidak memiliki izin mengekspor Excel Laporan Pembayaran Sewa Kontrak Tanah dan Bangunan. Hubungi Master Admin.');
        }

        $semuaItems = $this->ambilDaftarBangunan($isMasterAdmin);
        $items = $this->terapkanFilterLaporan($semuaItems, $request);
        $ringkasan = $this->hitungRingkasanItems($items);
        $labelFilter = $this->buatDeskripsiFilter($request);
        $pencetak = $user ? trim((string) ($user->nama_lengkap ?? $user->name ?? 'Admin')) : 'Admin';

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sewa Bangunan');

        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', 'LAPORAN PEMBAYARAN SEWA BANGUNAN');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1A4F91']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue('A2', 'Dicetak: '.now()->format('d/m/Y H:i').' WIB  |  Oleh: '.$pencetak.'  |  Filter: '.$labelFilter);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10, 'italic' => true, 'color' => ['rgb' => '334155']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $sheet->mergeCells('A3:J3');
        $sheet->setCellValue(
            'A3',
            'Ringkasan: Total Aset Bangunan = '.$ringkasan['total']
            .'  |  Sudah Terjadwal = '.$ringkasan['terisi']
            .'  |  Belum Diisi = '.$ringkasan['kosong']
            .'  |  Mendekati Jatuh Tempo (<=30 Hari) = '.$ringkasan['segera']
            .'  |  Lewat Jatuh Tempo = '.$ringkasan['lewat']
        );
        $sheet->getStyle('A3')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(22);

        $headers = [
            'No',
            'Kode Aset',
            'Nama Aset',
            'Keterangan / Tipe',
            'Cabang',
            'Status Sewa Bangunan',
            'Pembayaran Terakhir',
            'Pembayaran Selanjutnya',
            'Status Jadwal',
            'Terakhir Diperbarui',
        ];

        $headerRow = 5;
        foreach ($headers as $idx => $hText) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($colLetter.$headerRow, $hText);
        }
        $sheet->getStyle('A5:J5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F573F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension(5)->setRowHeight(28);

        $rowNum = 6;
        foreach ($items as $i => $it) {
            $vals = [
                $i + 1,
                $it['kode_aset'],
                $it['nama_aset'],
                $it['merk'] !== '' ? $it['merk'] : '-',
                $it['cabang_nama'],
                $it['jenis_sewa'] !== '' ? $it['jenis_sewa'] : '-',
                $it['kontrak_tahunan_terakhir_fmt'],
                $it['kontrak_tahunan_selanjutnya_fmt'],
                $it['kontrak_tahunan_status']['label'] ?? '-',
                $it['updated_at'] !== '' ? $it['updated_at'] : '-',
            ];

            foreach ($vals as $cIdx => $val) {
                $colLetter = Coordinate::stringFromColumnIndex($cIdx + 1);
                $sheet->setCellValue($colLetter.$rowNum, $val);
            }

            $bgHex = ($i % 2 === 1) ? 'F8FAFC' : 'FFFFFF';
            $sheet->getStyle("A{$rowNum}:J{$rowNum}")->applyFromArray([
                'font' => ['size' => 10, 'color' => ['rgb' => '0F172A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgHex]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
            ]);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $stKode = $it['kontrak_tahunan_status']['kode'] ?? 'kosong';
            $styleSt = match ($stKode) {
                'lewat' => ['bg' => 'FEE2E2', 'fg' => 'B91C1C'],
                'segera' => ['bg' => 'FEF3C7', 'fg' => 'B45309'],
                'aman' => ['bg' => 'D1FAE5', 'fg' => '047857'],
                default => ['bg' => 'F1F5F9', 'fg' => '64748B'],
            };
            $sheet->getStyle("I{$rowNum}")->applyFromArray([
                'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => $styleSt['fg']]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $styleSt['bg']]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);

            $sheet->getRowDimension($rowNum)->setRowHeight(22);
            $rowNum++;
        }

        if (empty($items)) {
            $sheet->mergeCells("A{$rowNum}:J{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", 'Tidak ada data aset bangunan yang sesuai filter.');
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        foreach (['A' => 6, 'B' => 22, 'C' => 20, 'D' => 20, 'E' => 18, 'F' => 20, 'G' => 20, 'H' => 22, 'I' => 18, 'J' => 20] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A6');

        try {
            if (class_exists(RiwayatAktivitas::class)) {
                RiwayatAktivitas::create([
                    'user_id' => Auth::id(),
                    'aktivitas' => 'Mengekspor Excel Laporan Pembayaran Sewa Kontrak Tanah dan Bangunan ('.count($items).' aset • '.$labelFilter.')',
                    'modul' => 'Pembayaran Sewa Kontrak Tanah dan Bangunan',
                    'status' => 'Berhasil',
                ]);
            }
        } catch (\Throwable $e) {
        }

        $namaFile = 'Laporan_Pembayaran_Sewa_Kontrak_Tanah_Bangunan_'.now()->format('Ymd_His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $role = $user ? $user->role : null;
        $isMasterAdmin = RolePermission::isMasterAdmin($role);

        if (! $isMasterAdmin && (! RolePermission::can($role, 'pembayaran_sewa_bangunan', 'view') || ! RolePermission::can($role, 'pembayaran_sewa_bangunan', 'export'))) {
            return RolePermission::denyResponse($request, 'Anda tidak memiliki izin mencetak PDF Laporan Pembayaran Sewa Kontrak Tanah dan Bangunan. Hubungi Master Admin.');
        }

        $semuaItems = $this->ambilDaftarBangunan($isMasterAdmin);
        $items = $this->terapkanFilterLaporan($semuaItems, $request);
        $ringkasan = $this->hitungRingkasanItems($items);
        $labelFilter = $this->buatDeskripsiFilter($request);
        $pencetak = $user ? trim((string) ($user->nama_lengkap ?? $user->name ?? 'Admin')) : 'Admin';

        try {
            if (class_exists(RiwayatAktivitas::class)) {
                RiwayatAktivitas::create([
                    'user_id' => Auth::id(),
                    'aktivitas' => 'Mencetak PDF Laporan Pembayaran Sewa Kontrak Tanah dan Bangunan ('.count($items).' aset • '.$labelFilter.')',
                    'modul' => 'Pembayaran Sewa Kontrak Tanah dan Bangunan',
                    'status' => 'Berhasil',
                ]);
            }
        } catch (\Throwable $e) {
        }

        return view('pembayaran_sewa_bangunan_pdf', [
            'isMasterAdmin' => $isMasterAdmin,
            'items' => $items,
            'ringkasan' => $ringkasan,
            'labelFilter' => $labelFilter,
            'pencetak' => $pencetak,
            'waktuCetak' => now()->format('d/m/Y H:i').' WIB',
            'kembaliUrl' => route($isMasterAdmin ? 'pembayaran_sewa_bangunan.index' : 'admin.pembayaran_sewa_bangunan.index', ['tab' => 'laporan']),
        ]);
    }
}
