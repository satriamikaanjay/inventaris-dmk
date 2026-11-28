<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\DetailAset;
use App\Models\PembayaranKendaraan;
use App\Models\RiwayatAktivitas;
use App\Models\RiwayatPembayaranKendaraan;
use App\Support\RolePermission;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PembayaranKendaraanController extends Controller
{
    private const BULAN_INDO = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public static function pastikanTabelTersedia(): void
    {
        try {
            if (!Schema::hasTable('pembayaran_kendaraans')) {
                Schema::create('pembayaran_kendaraans', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('aset_id')->unique();
                    $table->date('pajak_tahunan_terakhir')->nullable();
                    $table->date('pajak_tahunan_selanjutnya')->nullable();
                    $table->date('pajak_5_tahunan_terakhir')->nullable();
                    $table->date('pajak_5_tahunan_selanjutnya')->nullable();
                    $table->date('kir_terakhir')->nullable();
                    $table->date('kir_selanjutnya')->nullable();
                    $table->unsignedBigInteger('updated_by')->nullable();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
        }

        try {
            if (!Schema::hasTable('riwayat_pembayaran_kendaraans')) {
                Schema::create('riwayat_pembayaran_kendaraans', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('aset_id')->index();
                    $table->string('kode_aset', 120)->nullable();
                    $table->string('nama_aset', 180)->nullable();
                    $table->string('merk', 150)->nullable();
                    $table->string('cabang_nama', 150)->nullable();
                    $table->date('pajak_tahunan_terakhir')->nullable();
                    $table->date('pajak_tahunan_selanjutnya')->nullable();
                    $table->date('pajak_5_tahunan_terakhir')->nullable();
                    $table->date('pajak_5_tahunan_selanjutnya')->nullable();
                    $table->date('kir_terakhir')->nullable();
                    $table->date('kir_selanjutnya')->nullable();
                    $table->text('ringkasan_perubahan')->nullable();
                    $table->unsignedBigInteger('user_id')->nullable();
                    $table->string('user_nama', 150)->nullable();
                    $table->string('user_role', 60)->nullable();
                    $table->timestamps();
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

    /**
     * Hitung tanggal pembayaran selanjutnya:
     * - Pajak per tahun   : +1 tahun
     * - Pajak per 5 tahun : +5 tahun
     * - KIR               : +6 bulan
     */
    public static function hitungTanggalSelanjutnya(?string $tanggalTerakhirYmd, string $jenis): ?string
    {
        if ($tanggalTerakhirYmd === null || $tanggalTerakhirYmd === '') {
            return null;
        }

        try {
            $dt = Carbon::createFromFormat('Y-m-d', $tanggalTerakhirYmd)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }

        return match ($jenis) {
            'pajak_tahunan'   => $dt->copy()->addYearNoOverflow()->format('Y-m-d'),
            'pajak_5_tahunan' => $dt->copy()->addYearsNoOverflow(5)->format('Y-m-d'),
            'kir'             => $dt->copy()->addMonthsNoOverflow(6)->format('Y-m-d'),
            default           => null,
        };
    }

    public static function formatTanggalIndo(?string $ymd): string
    {
        if (!$ymd) {
            return '-';
        }
        try {
            $dt = Carbon::createFromFormat('Y-m-d', $ymd);
            $bulan = self::BULAN_INDO[(int) $dt->format('n')] ?? $dt->format('m');
            return $dt->format('d') . ' ' . $bulan . ' ' . $dt->format('Y');
        } catch (\Throwable $e) {
            return (string) $ymd;
        }
    }

    private static function hitungStatusJatuhTempo(?string $selanjutnyaYmd): array
    {
        if (!$selanjutnyaYmd) {
            return ['kode' => 'kosong', 'label' => 'Belum Diisi', 'sisa_hari' => null];
        }

        try {
            $hariIni = Carbon::today();
            $target = Carbon::createFromFormat('Y-m-d', $selanjutnyaYmd)->startOfDay();
            $sisaHari = (int) $hariIni->diffInDays($target, false);

            if ($sisaHari < 0) {
                return [
                    'kode'      => 'lewat',
                    'label'     => 'Lewat ' . abs($sisaHari) . ' hari',
                    'sisa_hari' => $sisaHari,
                ];
            }
            if ($sisaHari === 0) {
                return [
                    'kode'      => 'lewat',
                    'label'     => 'Jatuh Tempo Hari Ini',
                    'sisa_hari' => 0,
                ];
            }
            if ($sisaHari <= 30) {
                return [
                    'kode'      => 'segera',
                    'label'     => $sisaHari . ' hari lagi',
                    'sisa_hari' => $sisaHari,
                ];
            }
            return [
                'kode'      => 'aman',
                'label'     => 'Aktif',
                'sisa_hari' => $sisaHari,
            ];
        } catch (\Throwable $e) {
            return ['kode' => 'kosong', 'label' => 'Belum Diisi', 'sisa_hari' => null];
        }
    }

    /**
     * Hitung ringkasan kendaraan yang Pajak 1 Thn / Pajak 5 Thn / KIR nya mendekati jatuh tempo (<= 30 hari) atau sudah lewat.
     */
    public static function hitungRingkasanJatuhTempo(): array
    {
        self::pastikanTabelTersedia();

        $totalKendaraanUrgent = 0;
        $totalItemUrgent = 0;
        $totalLewat = 0;
        $totalSegera = 0;
        $daftarUrgent = [];

        try {
            if (!Schema::hasTable('pembayaran_kendaraans') || !Schema::hasTable('detail_aset')) {
                return [
                    'total_kendaraan_urgent' => 0,
                    'total_item_urgent'      => 0,
                    'total_lewat'            => 0,
                    'total_segera'           => 0,
                    'contoh'                 => [],
                ];
            }

            $rows = PembayaranKendaraan::with([
                'detailAset' => function ($q) {
                    $q->select('aset_id', 'item_id', 'kategori_id', 'cabang_id', 'kode_aset', 'merk')
                        ->with(['item:id,nama_aset', 'kategori:id,nama_kategori', 'cabang:id,nama_cabang']);
                },
            ])->get();

            foreach ($rows as $row) {
                $aset = $row->detailAset;
                if (!$aset) {
                    continue;
                }
                $katNama = mb_strtolower((string) ($aset->kategori->nama_kategori ?? ''));
                if ($katNama !== '' && !str_contains($katNama, 'kendaraan')) {
                    continue;
                }

                $cekList = [
                    ['label' => 'Pajak 1 Thn', 'tgl' => $row->pajak_tahunan_selanjutnya],
                    ['label' => 'Pajak 5 Thn', 'tgl' => $row->pajak_5_tahunan_selanjutnya],
                    ['label' => 'KIR', 'tgl' => $row->kir_selanjutnya],
                ];

                $kendaraanIniUrgent = false;
                $namaItem = trim((string) ($aset->item->nama_aset ?? 'Kendaraan'));
                $merk = trim((string) ($aset->merk ?? ''));
                $namaTampil = ($merk !== '' && $merk !== '-') ? ($namaItem . ' — ' . $merk) : $namaItem;

                foreach ($cekList as $c) {
                    if (empty($c['tgl'])) {
                        continue;
                    }
                    $st = self::hitungStatusJatuhTempo($c['tgl']);
                    if ($st['kode'] === 'lewat' || $st['kode'] === 'segera') {
                        $kendaraanIniUrgent = true;
                        $totalItemUrgent++;
                        if ($st['kode'] === 'lewat') {
                            $totalLewat++;
                        } else {
                            $totalSegera++;
                        }
                        $daftarUrgent[] = [
                            'aset_id'     => (int) $aset->aset_id,
                            'kode_aset'   => (string) ($aset->kode_aset ?? '-'),
                            'nama_tampil' => $namaTampil,
                            'cabang_nama' => (string) ($aset->cabang->nama_cabang ?? '-'),
                            'jenis_label' => $c['label'],
                            'status_kode' => $st['kode'],
                            'status_lbl'  => $st['label'],
                            'sisa_hari'   => $st['sisa_hari'] ?? 9999,
                            'tanggal_fmt' => self::formatTanggalIndo($c['tgl']),
                        ];
                    }
                }

                if ($kendaraanIniUrgent) {
                    $totalKendaraanUrgent++;
                }
            }

            usort($daftarUrgent, fn ($a, $b) => ($a['sisa_hari'] <=> $b['sisa_hari']));
        } catch (\Throwable $e) {
        }

        return [
            'total_kendaraan_urgent' => $totalKendaraanUrgent,
            'total_item_urgent'      => $totalItemUrgent,
            'total_lewat'            => $totalLewat,
            'total_segera'           => $totalSegera,
            'contoh'                 => array_slice($daftarUrgent, 0, 3),
        ];
    }

    private function formatKartuKendaraan(DetailAset $aset, ?PembayaranKendaraan $bayar, bool $isMasterAdmin): array
    {
        $p1Last = $bayar?->pajak_tahunan_terakhir ?: null;
        $p1Next = $bayar?->pajak_tahunan_selanjutnya ?: null;

        $p5Last = $bayar?->pajak_5_tahunan_terakhir ?: null;
        $p5Next = $bayar?->pajak_5_tahunan_selanjutnya ?: null;

        $kirLast = $bayar?->kir_terakhir ?: null;
        $kirNext = $bayar?->kir_selanjutnya ?: null;

        $st1 = self::hitungStatusJatuhTempo($p1Next);
        $st5 = self::hitungStatusJatuhTempo($p5Next);
        $stKir = self::hitungStatusJatuhTempo($kirNext);

        $semuaStatus = [$st1['kode'], $st5['kode'], $stKir['kode']];
        $statusRingkas = 'kosong';
        if (in_array('lewat', $semuaStatus, true)) {
            $statusRingkas = 'lewat';
        } elseif (in_array('segera', $semuaStatus, true)) {
            $statusRingkas = 'segera';
        } elseif (in_array('aman', $semuaStatus, true)) {
            $statusRingkas = 'aman';
        }

        $namaItem = trim((string) ($aset->item->nama_aset ?? 'Kendaraan'));
        $merk = trim((string) ($aset->merk ?? ''));
        $namaTampil = ($merk !== '' && $merk !== '-')
            ? ($namaItem . ' — ' . $merk)
            : $namaItem;

        $simpanRoute = $isMasterAdmin ? 'pembayaran_kendaraan.simpan' : 'admin.pembayaran_kendaraan.simpan';

        return [
            'aset_id'                         => (int) $aset->aset_id,
            'kode_aset'                       => (string) ($aset->kode_aset ?? '-'),
            'nama_aset'                       => $namaItem,
            'merk'                            => ($merk !== '' && $merk !== '-') ? $merk : '',
            'nama_tampil'                     => $namaTampil,
            'kategori_nama'                   => (string) ($aset->kategori->nama_kategori ?? 'Kendaraan'),
            'cabang_id'                       => $aset->cabang_id ? (int) $aset->cabang_id : null,
            'cabang_nama'                     => (string) ($aset->cabang->nama_cabang ?? '-'),
            'status_aset'                     => (string) ($aset->status_aset ?? 'Baik'),
            'pajak_tahunan_terakhir'          => $p1Last ?? '',
            'pajak_tahunan_terakhir_fmt'      => self::formatTanggalIndo($p1Last),
            'pajak_tahunan_selanjutnya'       => $p1Next ?? '',
            'pajak_tahunan_selanjutnya_fmt'   => self::formatTanggalIndo($p1Next),
            'pajak_tahunan_status'            => $st1,
            'pajak_5_tahunan_terakhir'        => $p5Last ?? '',
            'pajak_5_tahunan_terakhir_fmt'    => self::formatTanggalIndo($p5Last),
            'pajak_5_tahunan_selanjutnya'     => $p5Next ?? '',
            'pajak_5_tahunan_selanjutnya_fmt' => self::formatTanggalIndo($p5Next),
            'pajak_5_tahunan_status'          => $st5,
            'kir_terakhir'                    => $kirLast ?? '',
            'kir_terakhir_fmt'                => self::formatTanggalIndo($kirLast),
            'kir_selanjutnya'                 => $kirNext ?? '',
            'kir_selanjutnya_fmt'             => self::formatTanggalIndo($kirNext),
            'kir_status'                      => $stKir,
            'status_ringkas'                  => $statusRingkas,
            'ada_isi'                         => (bool) ($p1Last || $p1Next || $p5Last || $p5Next || $kirLast || $kirNext),
            'simpan_url'                      => route($simpanRoute, ['asetId' => $aset->aset_id], false),
            'updated_at'                      => $bayar?->updated_at ? $bayar->updated_at->format('d/m/Y H:i') : '',
        ];
    }

    private static function formatBarisRiwayat(RiwayatPembayaranKendaraan $r): array
    {
        $merk = trim((string) ($r->merk ?? ''));
        $namaAset = trim((string) ($r->nama_aset ?? 'Kendaraan'));
        $namaTampil = ($merk !== '' && $merk !== '-') ? ($namaAset . ' — ' . $merk) : $namaAset;

        return [
            'id'                              => (int) $r->id,
            'aset_id'                         => (int) $r->aset_id,
            'kode_aset'                       => (string) ($r->kode_aset ?? '-'),
            'nama_aset'                       => $namaAset,
            'merk'                            => ($merk !== '' && $merk !== '-') ? $merk : '',
            'nama_tampil'                     => $namaTampil,
            'cabang_nama'                     => (string) ($r->cabang_nama ?? '-'),
            'pajak_tahunan_terakhir'          => $r->pajak_tahunan_terakhir ?: '',
            'pajak_tahunan_terakhir_fmt'      => self::formatTanggalIndo($r->pajak_tahunan_terakhir),
            'pajak_tahunan_selanjutnya'       => $r->pajak_tahunan_selanjutnya ?: '',
            'pajak_tahunan_selanjutnya_fmt'   => self::formatTanggalIndo($r->pajak_tahunan_selanjutnya),
            'pajak_5_tahunan_terakhir'        => $r->pajak_5_tahunan_terakhir ?: '',
            'pajak_5_tahunan_terakhir_fmt'    => self::formatTanggalIndo($r->pajak_5_tahunan_terakhir),
            'pajak_5_tahunan_selanjutnya'     => $r->pajak_5_tahunan_selanjutnya ?: '',
            'pajak_5_tahunan_selanjutnya_fmt' => self::formatTanggalIndo($r->pajak_5_tahunan_selanjutnya),
            'kir_terakhir'                    => $r->kir_terakhir ?: '',
            'kir_terakhir_fmt'                => self::formatTanggalIndo($r->kir_terakhir),
            'kir_selanjutnya'                 => $r->kir_selanjutnya ?: '',
            'kir_selanjutnya_fmt'             => self::formatTanggalIndo($r->kir_selanjutnya),
            'ringkasan_perubahan'             => (string) ($r->ringkasan_perubahan ?? '-'),
            'user_nama'                       => (string) ($r->user_nama ?? 'Sistem'),
            'user_role'                       => (string) ($r->user_role ?? 'Admin'),
            'waktu_fmt'                       => $r->created_at ? $r->created_at->format('d/m/Y H:i:s') : '-',
        ];
    }

    private function ambilDaftarKendaraan(bool $isMasterAdmin): array
    {
        self::pastikanTabelTersedia();

        $asets = DetailAset::with([
                'item:id,nama_aset',
                'kategori:id,nama_kategori,kode_kategori',
                'cabang:id,nama_cabang',
            ])
            ->whereHas('kategori', function ($q) {
                $q->whereRaw('LOWER(nama_kategori) LIKE ?', ['%kendaraan%']);
            })
            ->orderBy('kode_aset')
            ->orderBy('aset_id')
            ->get([
                'aset_id', 'item_id', 'kategori_id', 'cabang_id',
                'kode_aset', 'merk', 'status_aset',
            ]);

        $asetIds = $asets->pluck('aset_id')->all();
        $mapBayar = !empty($asetIds)
            ? PembayaranKendaraan::whereIn('aset_id', $asetIds)->get()->keyBy('aset_id')
            : collect();

        return $asets->map(function (DetailAset $aset) use ($mapBayar, $isMasterAdmin) {
            return $this->formatKartuKendaraan($aset, $mapBayar->get($aset->aset_id), $isMasterAdmin);
        })->values()->all();
    }

    private function ambilDaftarRiwayat(int $limit = 300): array
    {
        self::pastikanTabelTersedia();

        return RiwayatPembayaranKendaraan::orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (RiwayatPembayaranKendaraan $r) => self::formatBarisRiwayat($r))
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
            $adaIsi = !empty($item['ada_isi']);
            if ($status === 'terisi' && !$adaIsi) {
                return false;
            }
            if ($status === 'kosong' && $adaIsi) {
                return false;
            }
            if ($status === 'urgent' && !in_array($item['status_ringkas'] ?? '', ['segera', 'lewat'], true)) {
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
                    $item['nama_tampil'] ?? '',
                    $item['kategori_nama'] ?? '',
                    $item['cabang_nama'] ?? '',
                ]));
                if (!str_contains($hay, $keyword)) {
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
            if (!empty($it['ada_isi'])) {
                $terisi++;
            }
            if (($it['status_ringkas'] ?? '') === 'lewat') {
                $lewat++;
            } elseif (($it['status_ringkas'] ?? '') === 'segera') {
                $segera++;
            }
        }

        return [
            'total'   => $total,
            'terisi'  => $terisi,
            'kosong'  => max(0, $total - $terisi),
            'segera'  => $segera,
            'lewat'   => $lewat,
        ];
    }

    private function buatDeskripsiFilter(Request $request): string
    {
        $parts = [];
        $cabang = trim((string) $request->query('cabang', 'Semua'));
        $status = trim((string) $request->query('status', 'Semua'));
        $q = trim((string) $request->query('q', ''));

        if ($cabang !== '' && $cabang !== 'Semua') {
            $parts[] = 'Cabang: ' . $cabang;
        }
        $mapStatus = [
            'terisi' => 'Sudah Diisi',
            'kosong' => 'Belum Diisi',
            'urgent' => 'Perlu Perhatian (<= 30 Hari & Lewat)',
            'segera' => 'Mendekati Jatuh Tempo (<= 30 Hari)',
            'lewat'  => 'Lewat Jatuh Tempo',
        ];
        if ($status !== '' && $status !== 'Semua' && isset($mapStatus[$status])) {
            $parts[] = 'Status: ' . $mapStatus[$status];
        }
        if ($q !== '') {
            $parts[] = 'Pencarian: "' . $q . '"';
        }

        return empty($parts) ? 'Semua Kendaraan' : implode(' • ', $parts);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $role = $user ? $user->role : null;
        $isMasterAdmin = RolePermission::isMasterAdmin($role);
        $bolehLihat = $isMasterAdmin || RolePermission::can($role, 'pembayaran_kendaraan', 'view');
        $bolehEdit = $isMasterAdmin || RolePermission::can($role, 'pembayaran_kendaraan', 'edit');
        $bolehEkspor = $isMasterAdmin || RolePermission::can($role, 'pembayaran_kendaraan', 'export');

        $items = $bolehLihat ? $this->ambilDaftarKendaraan($isMasterAdmin) : [];
        $riwayat = $bolehLihat ? $this->ambilDaftarRiwayat(300) : [];

        if ($request->has('_poll_pembayaran_kendaraan_rt')) {
            return response()->json([
                'success'       => true,
                'boleh_lihat'   => $bolehLihat,
                'boleh_edit'    => $bolehEdit,
                'boleh_ekspor'  => $bolehEkspor,
                'items'         => $items,
                'riwayat'       => $riwayat,
                'kendaraan_due' => self::hitungRingkasanJatuhTempo(),
            ]);
        }

        $cabangs = Cabang::orderBy('nama_cabang')->get(['id', 'nama_cabang']);
        $pollUrl = route($isMasterAdmin ? 'pembayaran_kendaraan.index' : 'admin.pembayaran_kendaraan.index', [], false);
        $exportExcelUrl = route($isMasterAdmin ? 'pembayaran_kendaraan.export.excel' : 'admin.pembayaran_kendaraan.export.excel', [], false);
        $exportPdfUrl = route($isMasterAdmin ? 'pembayaran_kendaraan.export.pdf' : 'admin.pembayaran_kendaraan.export.pdf', [], false);

        return view('pembayaran_kendaraan', [
            'isMasterAdmin'  => $isMasterAdmin,
            'bolehLihat'     => $bolehLihat,
            'bolehEdit'      => $bolehEdit,
            'bolehEkspor'    => $bolehEkspor,
            'items'          => $items,
            'riwayat'        => $riwayat,
            'cabangs'        => $cabangs,
            'pollUrl'        => $pollUrl,
            'exportExcelUrl' => $exportExcelUrl,
            'exportPdfUrl'   => $exportPdfUrl,
        ]);
    }

    public function simpan(Request $request, $asetId)
    {
        self::pastikanTabelTersedia();

        $user = Auth::user();
        $role = $user ? $user->role : null;
        $isMasterAdmin = RolePermission::isMasterAdmin($role);

        if (!$isMasterAdmin && (!RolePermission::can($role, 'pembayaran_kendaraan', 'view') || !RolePermission::can($role, 'pembayaran_kendaraan', 'edit'))) {
            return RolePermission::denyResponse($request, 'Anda tidak memiliki izin mengubah jadwal Pembayaran Kendaraan. Hubungi Master Admin.');
        }

        $aset = DetailAset::with(['item:id,nama_aset', 'kategori:id,nama_kategori,kode_kategori', 'cabang:id,nama_cabang'])
            ->where('aset_id', (int) $asetId)
            ->whereHas('kategori', function ($q) {
                $q->whereRaw('LOWER(nama_kategori) LIKE ?', ['%kendaraan%']);
            })
            ->first();

        if (!$aset) {
            return response()->json([
                'success' => false,
                'message' => 'Data aset kendaraan tidak ditemukan.',
            ], 404);
        }

        $rawP1 = trim((string) $request->input('pajak_tahunan_terakhir', ''));
        $rawP5 = trim((string) $request->input('pajak_5_tahunan_terakhir', ''));
        $rawKir = trim((string) $request->input('kir_terakhir', ''));

        $p1Last = self::normalisasiTanggalYmd($rawP1);
        $p5Last = self::normalisasiTanggalYmd($rawP5);
        $kirLast = self::normalisasiTanggalYmd($rawKir);

        if ($rawP1 !== '' && $p1Last === null) {
            return response()->json(['success' => false, 'message' => 'Format tanggal Pembayaran Terakhir Pajak per tahun tidak valid.'], 422);
        }
        if ($rawP5 !== '' && $p5Last === null) {
            return response()->json(['success' => false, 'message' => 'Format tanggal Pembayaran Terakhir Pajak per 5 tahun tidak valid.'], 422);
        }
        if ($rawKir !== '' && $kirLast === null) {
            return response()->json(['success' => false, 'message' => 'Format tanggal Pembayaran Terakhir KIR tidak valid.'], 422);
        }

        // Pembayaran Selanjutnya: bisa diedit manual oleh Admin/Master Admin, atau otomatis ter-generate jika tidak dikirim.
        if ($request->exists('pajak_tahunan_selanjutnya')) {
            $rawP1Next = trim((string) $request->input('pajak_tahunan_selanjutnya', ''));
            $p1Next = self::normalisasiTanggalYmd($rawP1Next);
            if ($rawP1Next !== '' && $p1Next === null) {
                return response()->json(['success' => false, 'message' => 'Format tanggal Pembayaran Selanjutnya Pajak per tahun tidak valid.'], 422);
            }
        } else {
            $p1Next = self::hitungTanggalSelanjutnya($p1Last, 'pajak_tahunan');
        }

        if ($request->exists('pajak_5_tahunan_selanjutnya')) {
            $rawP5Next = trim((string) $request->input('pajak_5_tahunan_selanjutnya', ''));
            $p5Next = self::normalisasiTanggalYmd($rawP5Next);
            if ($rawP5Next !== '' && $p5Next === null) {
                return response()->json(['success' => false, 'message' => 'Format tanggal Pembayaran Selanjutnya Pajak per 5 tahun tidak valid.'], 422);
            }
        } else {
            $p5Next = self::hitungTanggalSelanjutnya($p5Last, 'pajak_5_tahunan');
        }

        if ($request->exists('kir_selanjutnya')) {
            $rawKirNext = trim((string) $request->input('kir_selanjutnya', ''));
            $kirNext = self::normalisasiTanggalYmd($rawKirNext);
            if ($rawKirNext !== '' && $kirNext === null) {
                return response()->json(['success' => false, 'message' => 'Format tanggal Pembayaran Selanjutnya KIR tidak valid.'], 422);
            }
        } else {
            $kirNext = self::hitungTanggalSelanjutnya($kirLast, 'kir');
        }

        $bayar = PembayaranKendaraan::updateOrCreate(
            ['aset_id' => $aset->aset_id],
            [
                'pajak_tahunan_terakhir'      => $p1Last,
                'pajak_tahunan_selanjutnya'   => $p1Next,
                'pajak_5_tahunan_terakhir'    => $p5Last,
                'pajak_5_tahunan_selanjutnya' => $p5Next,
                'kir_terakhir'                => $kirLast,
                'kir_selanjutnya'             => $kirNext,
                'updated_by'                  => Auth::id(),
            ]
        );

        $ringkasanParts = [];
        if ($p1Last || $p1Next) {
            $ringkasanParts[] = 'Pajak 1 Thn: ' . self::formatTanggalIndo($p1Last) . ' → ' . self::formatTanggalIndo($p1Next);
        }
        if ($p5Last || $p5Next) {
            $ringkasanParts[] = 'Pajak 5 Thn: ' . self::formatTanggalIndo($p5Last) . ' → ' . self::formatTanggalIndo($p5Next);
        }
        if ($kirLast || $kirNext) {
            $ringkasanParts[] = 'KIR: ' . self::formatTanggalIndo($kirLast) . ' → ' . self::formatTanggalIndo($kirNext);
        }
        $ringkasanText = empty($ringkasanParts)
            ? 'Semua jadwal pajak & KIR dikosongkan.'
            : implode(' | ', $ringkasanParts);

        $namaAsetSimpan = trim((string) ($aset->item->nama_aset ?? 'Kendaraan'));
        $merkSimpan = trim((string) ($aset->merk ?? ''));
        $userNama = $user ? trim((string) ($user->nama_lengkap ?? $user->name ?? 'Admin')) : 'Sistem';
        $userRoleLabel = $isMasterAdmin ? 'Master Admin' : Str::title(str_replace('_', ' ', (string) ($role ?? 'Admin')));

        $riwayatRow = RiwayatPembayaranKendaraan::create([
            'aset_id'                     => $aset->aset_id,
            'kode_aset'                   => (string) ($aset->kode_aset ?? '-'),
            'nama_aset'                   => $namaAsetSimpan,
            'merk'                        => ($merkSimpan !== '' && $merkSimpan !== '-') ? $merkSimpan : null,
            'cabang_nama'                 => (string) ($aset->cabang->nama_cabang ?? '-'),
            'pajak_tahunan_terakhir'      => $p1Last,
            'pajak_tahunan_selanjutnya'   => $p1Next,
            'pajak_5_tahunan_terakhir'    => $p5Last,
            'pajak_5_tahunan_selanjutnya' => $p5Next,
            'kir_terakhir'                => $kirLast,
            'kir_selanjutnya'             => $kirNext,
            'ringkasan_perubahan'         => $ringkasanText,
            'user_id'                     => Auth::id(),
            'user_nama'                   => $userNama,
            'user_role'                   => $userRoleLabel,
        ]);

        try {
            if (class_exists(RiwayatAktivitas::class)) {
                RiwayatAktivitas::create([
                    'user_id'   => Auth::id(),
                    'aktivitas' => 'Memperbarui jadwal pembayaran kendaraan ' . ($aset->kode_aset ?? '-') . ' (' . $namaAsetSimpan . ') — ' . $ringkasanText,
                    'modul'     => 'Pembayaran Kendaraan',
                    'status'    => 'Berhasil',
                ]);
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success'       => true,
            'message'       => 'Jadwal pembayaran kendaraan ' . ($aset->kode_aset ?? '') . ' berhasil disimpan & dicatat di Riwayat.',
            'item'          => $this->formatKartuKendaraan($aset, $bayar, $isMasterAdmin),
            'riwayat_baru'  => self::formatBarisRiwayat($riwayatRow),
            'kendaraan_due' => self::hitungRingkasanJatuhTempo(),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        $role = $user ? $user->role : null;
        $isMasterAdmin = RolePermission::isMasterAdmin($role);

        if (!$isMasterAdmin && (!RolePermission::can($role, 'pembayaran_kendaraan', 'view') || !RolePermission::can($role, 'pembayaran_kendaraan', 'export'))) {
            return RolePermission::denyResponse($request, 'Anda tidak memiliki izin mengekspor Excel Laporan Pembayaran Kendaraan. Hubungi Master Admin.');
        }

        $semuaItems = $this->ambilDaftarKendaraan($isMasterAdmin);
        $items = $this->terapkanFilterLaporan($semuaItems, $request);
        $ringkasan = $this->hitungRingkasanItems($items);
        $labelFilter = $this->buatDeskripsiFilter($request);
        $pencetak = $user ? trim((string) ($user->nama_lengkap ?? $user->name ?? 'Admin')) : 'Admin';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Pembayaran Kendaraan');

        $sheet->mergeCells('A1:O1');
        $sheet->setCellValue('A1', 'LAPORAN PEMBAYARAN KENDARAAN (PAJAK TAHUNAN, PAJAK 5 TAHUNAN & KIR)');
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1A4F91']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->mergeCells('A2:O2');
        $sheet->setCellValue('A2', 'Dicetak: ' . now()->format('d/m/Y H:i') . ' WIB  |  Oleh: ' . $pencetak . '  |  Filter: ' . $labelFilter);
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['size' => 10, 'italic' => true, 'color' => ['rgb' => '334155']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFF6FF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $sheet->mergeCells('A3:O3');
        $sheet->setCellValue(
            'A3',
            'Ringkasan: Total Kendaraan = ' . $ringkasan['total']
            . '  |  Sudah Terjadwal = ' . $ringkasan['terisi']
            . '  |  Belum Diisi = ' . $ringkasan['kosong']
            . '  |  Mendekati Jatuh Tempo (<=30 Hari) = ' . $ringkasan['segera']
            . '  |  Lewat Jatuh Tempo = ' . $ringkasan['lewat']
        );
        $sheet->getStyle('A3')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(22);

        $headers = [
            'No',
            'Kode Aset',
            'Nama Aset',
            'Merk / Tipe',
            'Cabang',
            'Pajak 1 Thn (Terakhir)',
            'Pajak 1 Thn (Selanjutnya)',
            'Status Pajak 1 Thn',
            'Pajak 5 Thn (Terakhir)',
            'Pajak 5 Thn (Selanjutnya)',
            'Status Pajak 5 Thn',
            'KIR (Terakhir)',
            'KIR (Selanjutnya)',
            'Status KIR',
            'Terakhir Diperbarui',
        ];

        $headerRow = 5;
        foreach ($headers as $idx => $hText) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($colLetter . $headerRow, $hText);
        }
        $sheet->getStyle('A5:O5')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F573F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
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
                $it['pajak_tahunan_terakhir_fmt'],
                $it['pajak_tahunan_selanjutnya_fmt'],
                $it['pajak_tahunan_status']['label'] ?? '-',
                $it['pajak_5_tahunan_terakhir_fmt'],
                $it['pajak_5_tahunan_selanjutnya_fmt'],
                $it['pajak_5_tahunan_status']['label'] ?? '-',
                $it['kir_terakhir_fmt'],
                $it['kir_selanjutnya_fmt'],
                $it['kir_status']['label'] ?? '-',
                $it['updated_at'] !== '' ? $it['updated_at'] : '-',
            ];

            foreach ($vals as $cIdx => $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx + 1);
                $sheet->setCellValue($colLetter . $rowNum, $val);
            }

            $bgHex = ($i % 2 === 1) ? 'F8FAFC' : 'FFFFFF';
            $sheet->getStyle("A{$rowNum}:O{$rowNum}")->applyFromArray([
                'font'      => ['size' => 10, 'color' => ['rgb' => '0F172A']],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgHex]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
            ]);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $statusCols = [
                'H' => $it['pajak_tahunan_status']['kode'] ?? 'kosong',
                'K' => $it['pajak_5_tahunan_status']['kode'] ?? 'kosong',
                'N' => $it['kir_status']['kode'] ?? 'kosong',
            ];
            foreach ($statusCols as $col => $stKode) {
                $styleSt = match ($stKode) {
                    'lewat'  => ['bg' => 'FEE2E2', 'fg' => 'B91C1C'],
                    'segera' => ['bg' => 'FEF3C7', 'fg' => 'B45309'],
                    'aman'   => ['bg' => 'D1FAE5', 'fg' => '047857'],
                    default  => ['bg' => 'F1F5F9', 'fg' => '64748B'],
                };
                $sheet->getStyle("{$col}{$rowNum}")->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => $styleSt['fg']]],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $styleSt['bg']]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
            }

            $sheet->getRowDimension($rowNum)->setRowHeight(22);
            $rowNum++;
        }

        if (empty($items)) {
            $sheet->mergeCells("A{$rowNum}:O{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", 'Tidak ada data kendaraan yang sesuai filter.');
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $widths = [
            'A' => 6, 'B' => 20, 'C' => 18, 'D' => 18, 'E' => 16,
            'F' => 19, 'G' => 21, 'H' => 18,
            'I' => 19, 'J' => 21, 'K' => 18,
            'L' => 18, 'M' => 20, 'N' => 18, 'O' => 19,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }
        $sheet->freezePane('A6');

        try {
            if (class_exists(RiwayatAktivitas::class)) {
                RiwayatAktivitas::create([
                    'user_id'   => Auth::id(),
                    'aktivitas' => 'Mengekspor Excel Laporan Pembayaran Kendaraan (' . count($items) . ' kendaraan • ' . $labelFilter . ')',
                    'modul'     => 'Pembayaran Kendaraan',
                    'status'    => 'Berhasil',
                ]);
            }
        } catch (\Throwable $e) {
        }

        $namaFile = 'Laporan_Pembayaran_Kendaraan_' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $namaFile, [
            'Content-Type'           => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // [KUIZ-PDF] BACKEND: Ekspor PDF Laporan Jadwal Pajak & KIR Kendaraan (GET .../pembayaran-kendaraan/export-pdf)
    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $role = $user ? $user->role : null;
        $isMasterAdmin = RolePermission::isMasterAdmin($role);

        // [KUIZ-PDF] Proteksi RBAC: Admin wajib punya izin 'view' & 'export' pada modul pembayaran_kendaraan (Master Admin otomatis lolos)
        if (!$isMasterAdmin && (!RolePermission::can($role, 'pembayaran_kendaraan', 'view') || !RolePermission::can($role, 'pembayaran_kendaraan', 'export'))) {
            return RolePermission::denyResponse($request, 'Anda tidak memiliki izin mencetak PDF Laporan Pembayaran Kendaraan. Hubungi Master Admin.');
        }

        // [KUIZ-PDF] Query data kendaraan + terapkan filter laporan aktif dari query string + hitung ringkasan KPI
        $semuaItems = $this->ambilDaftarKendaraan($isMasterAdmin);
        $items = $this->terapkanFilterLaporan($semuaItems, $request);
        $ringkasan = $this->hitungRingkasanItems($items);
        $labelFilter = $this->buatDeskripsiFilter($request);
        $pencetak = $user ? trim((string) ($user->nama_lengkap ?? $user->name ?? 'Admin')) : 'Admin';

        // [KUIZ-PDF] Simpan log riwayat cetak PDF ke database lalu kirim seluruh data ke template Blade 'pembayaran_kendaraan_pdf'
        try {
            if (class_exists(RiwayatAktivitas::class)) {
                RiwayatAktivitas::create([
                    'user_id'   => Auth::id(),
                    'aktivitas' => 'Mencetak PDF Laporan Pembayaran Kendaraan (' . count($items) . ' kendaraan • ' . $labelFilter . ')',
                    'modul'     => 'Pembayaran Kendaraan',
                    'status'    => 'Berhasil',
                ]);
            }
        } catch (\Throwable $e) {
        }

        return view('pembayaran_kendaraan_pdf', [
            'isMasterAdmin' => $isMasterAdmin,
            'items'         => $items,
            'ringkasan'     => $ringkasan,
            'labelFilter'   => $labelFilter,
            'pencetak'      => $pencetak,
            'waktuCetak'    => now()->format('d/m/Y H:i') . ' WIB',
            'kembaliUrl'    => route($isMasterAdmin ? 'pembayaran_kendaraan.index' : 'admin.pembayaran_kendaraan.index', ['tab' => 'laporan'], false),
        ]);
    }
}
