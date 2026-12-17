<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\DataStok;
use App\Models\DetailAset;
use App\Models\Item;
use App\Models\Kategori;
use App\Models\RiwayatAktivitas;
use App\Support\FileUploadSecurity;
use App\Support\RolePermission;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminPengajuanController extends Controller
{
    /** @var array{by_id: array<int, int>, by_nama: array<string, int>}|null */
    private static ?array $stokCache = null;

    public const JENIS_VALID = [
        'lainnya_aset',
        'perpindahan',
        'peleburan',
        'servis',
        'permintaan',
        'lainnya_stok',
        'peminjaman',
        'lainnya',
        'stok_lainnya',
        'pengajuan_aset',
        'aset',
    ];

    public const JENIS_WEB_UTAMA = [
        'lainnya_aset',
        'perpindahan',
        'peleburan',
        'servis',
        'permintaan',
        'lainnya_stok',
    ];

    public const PREFIX_NOMOR = [
        'lainnya_aset' => 'PJA',
        'perpindahan' => 'PRP',
        'peleburan' => 'PLB',
        'servis' => 'SRV',
        'permintaan' => 'PRM',
        'lainnya_stok' => 'PLS',
        'peminjaman' => 'PJN',
        'lainnya' => 'PJA',
        'stok_lainnya' => 'PLS',
        'pengajuan_aset' => 'PJA',
        'aset' => 'PJA',
    ];

    public const LABEL_JENIS = [
        'lainnya_aset' => 'Pengajuan Aset',
        'perpindahan' => 'Pengajuan Perpindahan',
        'peleburan' => 'Pengajuan Peleburan',
        'servis' => 'Pengajuan Servis',
        'permintaan' => 'Pengajuan Permintaan (Data Stok)',
        'lainnya_stok' => 'Pengajuan Lainnya (Data Stok)',
        'peminjaman' => 'Pengajuan Aset',
        'lainnya' => 'Pengajuan Aset',
        'stok_lainnya' => 'Pengajuan Lainnya (Data Stok)',
        'pengajuan_aset' => 'Pengajuan Aset',
        'aset' => 'Pengajuan Aset',
    ];

    public static function normalisasiStatusUntukWeb(?string $rawStatus): string
    {
        $st = strtolower(trim((string) $rawStatus));
        if ($st === '' || $st === 'menunggu' || $st === 'pending' || str_contains($st, 'tunggu')) {
            return 'Menunggu';
        }
        if ($st === 'disetujui' || $st === 'acc' || $st === 'diterima' || $st === 'approved' || str_contains($st, 'setuju') || str_contains($st, 'terima')) {
            return 'Disetujui';
        }
        if ($st === 'selesai' || $st === 'done' || $st === 'completed' || str_contains($st, 'selesai')) {
            return 'Selesai';
        }
        if ($st === 'ditolak' || $st === 'tolak' || $st === 'rejected' || str_contains($st, 'tolak')) {
            return 'Ditolak';
        }

        return 'Menunggu';
    }

    public static function normalisasiJenisUntukWeb(?string $rawJenis, ?object $row = null): string
    {
        $j = strtolower(trim((string) $rawJenis));
        $j = str_replace(['pengajuan ', 'pengajuan_'], '', $j);
        $j = str_replace([' ', '-'], '_', $j);

        if (in_array($j, self::JENIS_WEB_UTAMA, true)) {
            return $j;
        }
        if (in_array($j, ['stok_lainnya', 'lainnya_data_stok'], true) || (str_contains($j, 'lain') && str_contains($j, 'stok'))) {
            return 'lainnya_stok';
        }
        if (in_array($j, ['aset_lainnya', 'lainnya_data_aset', 'peminjaman', 'aset', 'pengajuan_aset'], true) || (str_contains($j, 'lain') && str_contains($j, 'aset'))) {
            return 'lainnya_aset';
        }
        if (str_contains($j, 'minta') || str_contains($j, 'permintaan')) {
            return 'permintaan';
        }
        if (str_contains($j, 'lebur') || str_contains($j, 'hapus')) {
            return 'peleburan';
        }
        if (str_contains($j, 'servis') || str_contains($j, 'perbaikan') || str_contains($j, 'maintenance')) {
            return 'servis';
        }
        if (str_contains($j, 'pindah') || str_contains($j, 'mutasi')) {
            return 'perpindahan';
        }
        if ($j === 'lainnya' || str_contains($j, 'lain')) {
            if ($row) {
                $katLower = mb_strtolower(trim((string) ($row->kategori_nama ?? '')));
                $kodeUpper = mb_strtoupper(trim((string) ($row->kode_aset ?? '')));
                if (! empty($row->data_stok_id) || str_contains($katLower, 'stok') || str_starts_with($kodeUpper, 'STK')) {
                    return 'lainnya_stok';
                }
            }

            return 'lainnya_aset';
        }

        if ($row) {
            $nomorUpper = mb_strtoupper(trim((string) ($row->nomor_pengajuan ?? '')));
            if (str_starts_with($nomorUpper, 'PLS')) {
                return 'lainnya_stok';
            }
            if (str_starts_with($nomorUpper, 'PLA') || str_starts_with($nomorUpper, 'PJA') || str_starts_with($nomorUpper, 'PJN')) {
                return 'lainnya_aset';
            }
            if (str_starts_with($nomorUpper, 'PRM')) {
                return 'permintaan';
            }
            if (str_starts_with($nomorUpper, 'PLB')) {
                return 'peleburan';
            }
            if (str_starts_with($nomorUpper, 'SRV')) {
                return 'servis';
            }
        }

        return 'perpindahan';
    }

    /**
     * Apakah pengajuan ini milik Data Stok (bukan Data Aset).
     */
    public static function apakahPengajuanDataStok(object $row): bool
    {
        return ! empty($row->data_stok_id)
            || in_array(self::normalisasiJenisUntukWeb($row->jenis ?? null, $row), ['permintaan', 'lainnya_stok'], true);
    }

    public static function pastikanTabelTersedia(): void
    {
        try {
            if (! Schema::hasTable('pengajuan_asets')) {
                Schema::create('pengajuan_asets', function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->string('nomor_pengajuan', 60)->unique();
                    $table->string('jenis', 30)->index();
                    $table->unsignedBigInteger('user_id')->nullable()->index();
                    $table->unsignedBigInteger('aset_id')->nullable()->index();
                    $table->unsignedBigInteger('data_stok_id')->nullable()->index();
                    $table->string('kode_aset', 120)->nullable();
                    $table->string('nama_aset', 255)->nullable();
                    $table->string('kategori_nama', 120)->nullable();
                    $table->integer('unit_jumlah')->default(1);
                    $table->integer('jumlah_disetujui')->nullable();
                    $table->string('satuan', 50)->nullable();
                    $table->string('pemohon', 150)->nullable();
                    $table->string('divisi', 120)->nullable();
                    $table->string('cabang_asal', 120)->nullable();
                    $table->string('ruangan_asal', 120)->nullable();
                    $table->unsignedBigInteger('cabang_tujuan_id')->nullable();
                    $table->string('cabang_tujuan', 120)->nullable();
                    $table->string('ruangan_tujuan', 120)->nullable();
                    $table->string('penanggung_jawab_baru', 150)->nullable();
                    $table->date('tanggal_pengajuan')->nullable();
                    $table->date('tanggal_selesai')->nullable();
                    $table->string('metode_peleburan', 120)->nullable();
                    $table->decimal('nilai_estimasi', 15, 2)->default(0);
                    $table->string('no_berita_acara', 120)->nullable();
                    $table->string('teknisi', 150)->nullable();
                    $table->string('prioritas', 40)->default('Normal');
                    $table->text('keterangan')->nullable();
                    $table->string('lampiran', 255)->nullable();
                    $table->string('lampiran_nama', 255)->nullable();
                    $table->text('catatan_admin')->nullable();
                    $table->string('sumber', 50)->default('User Mobile');
                    $table->string('status', 40)->default('Menunggu')->index();
                    $table->string('keputusan_aset', 50)->nullable();
                    $table->boolean('stok_sudah_dipotong')->default(false);
                    $table->timestamps();
                });
            } else {
                Schema::table('pengajuan_asets', function (Blueprint $table) {
                    if (! Schema::hasColumn('pengajuan_asets', 'user_id')) {
                        $table->unsignedBigInteger('user_id')->nullable()->index()->after('jenis');
                    }
                    if (! Schema::hasColumn('pengajuan_asets', 'data_stok_id')) {
                        $table->unsignedBigInteger('data_stok_id')->nullable()->index()->after('aset_id');
                    }
                    if (! Schema::hasColumn('pengajuan_asets', 'jumlah_disetujui')) {
                        $table->integer('jumlah_disetujui')->nullable()->after('unit_jumlah');
                    }
                    if (! Schema::hasColumn('pengajuan_asets', 'satuan')) {
                        $table->string('satuan', 50)->nullable()->after('unit_jumlah');
                    }
                    if (! Schema::hasColumn('pengajuan_asets', 'lampiran')) {
                        $table->string('lampiran', 255)->nullable()->after('keterangan');
                    }
                    if (! Schema::hasColumn('pengajuan_asets', 'cabang_tujuan_id')) {
                        $table->unsignedBigInteger('cabang_tujuan_id')->nullable()->after('ruangan_asal');
                    }
                    if (! Schema::hasColumn('pengajuan_asets', 'cabang_tujuan')) {
                        $table->string('cabang_tujuan', 120)->nullable()->after('cabang_tujuan_id');
                    }
                    if (! Schema::hasColumn('pengajuan_asets', 'lampiran_nama')) {
                        $table->string('lampiran_nama', 255)->nullable()->after('lampiran');
                    }
                    if (! Schema::hasColumn('pengajuan_asets', 'keputusan_aset')) {
                        $table->string('keputusan_aset', 50)->nullable()->after('status');
                    }
                    if (! Schema::hasColumn('pengajuan_asets', 'stok_sudah_dipotong')) {
                        $table->boolean('stok_sudah_dipotong')->default(false)->after('status');
                    }
                });
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Ambil daftar seluruh unit DetailAset yang berstatus "Aset Tidak Terpakai"
     * untuk dipilih secara manual oleh Admin saat menyetujui Pengajuan Aset cabang.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function ambilDaftarAsetTidakTerpakai(): array
    {
        try {
            if (! Schema::hasTable('detail_aset')) {
                return [];
            }

            $rows = DetailAset::with(['item', 'kategori', 'cabang'])
                ->whereRaw('LOWER(TRIM(COALESCE(status_berjalan, ""))) IN (?, ?)', ['aset tidak terpakai', 'aset tidak dipakai'])
                ->whereRaw('LOWER(TRIM(COALESCE(status_aset, ""))) NOT LIKE ?', ['%dilebur%'])
                ->whereRaw('LOWER(TRIM(COALESCE(status_aset, ""))) != ?', ['rusak berat'])
                ->orderBy('aset_id', 'desc')
                ->get();

            return $rows->map(function (DetailAset $a) {
                return [
                    'aset_id' => (int) $a->aset_id,
                    'kode_aset' => (string) ($a->kode_aset ?? '-'),
                    'nama_aset' => (string) ($a->item->nama_aset ?? '-'),
                    'kategori' => (string) ($a->kategori->nama_kategori ?? '-'),
                    'cabang_id' => $a->cabang_id ? (int) $a->cabang_id : null,
                    'cabang' => (string) ($a->cabang->nama_cabang ?? ($a->lokasi_saat_ini ?? '-')),
                    'ruangan' => (string) ($a->Ruangan ?? '-'),
                    'merk' => (string) ($a->merk ?? '-'),
                    'nomor_seri' => (string) ($a->nomor_seri ?? '-'),
                    'status_aset' => (string) ($a->status_aset ?? 'Baik'),
                    'status_berjalan' => (string) ($a->status_berjalan ?? 'Aset Tidak Terpakai'),
                ];
            })->values()->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    private static function apakahMasterAdmin(?string $role): bool
    {
        $norm = strtolower(str_replace(' ', '_', trim((string) ($role ?? ''))));

        return $norm === 'master_admin' || $norm === 'masteradmin';
    }

    private static function resolveStokSaatIni(object $r, string $jenisNorm): ?int
    {
        if ($jenisNorm !== 'permintaan' || ! Schema::hasTable('data_stoks')) {
            return null;
        }

        if (self::$stokCache === null) {
            $byId = [];
            $byNama = [];
            try {
                $stoks = DataStok::select(['id', 'nama_barang', 'jumlah'])->get();
                foreach ($stoks as $s) {
                    $jml = max(0, (int) $s->jumlah);
                    $byId[(int) $s->id] = $jml;
                    $keyNama = mb_strtolower(trim((string) $s->nama_barang));
                    if ($keyNama !== '') {
                        $byNama[$keyNama] = $jml;
                    }
                }
            } catch (\Throwable $e) {
            }
            self::$stokCache = ['by_id' => $byId, 'by_nama' => $byNama];
        }

        if (! empty($r->data_stok_id) && array_key_exists((int) $r->data_stok_id, self::$stokCache['by_id'])) {
            return self::$stokCache['by_id'][(int) $r->data_stok_id];
        }

        $namaLower = mb_strtolower(trim((string) ($r->nama_aset ?? '')));
        if ($namaLower !== '' && $namaLower !== '-' && array_key_exists($namaLower, self::$stokCache['by_nama'])) {
            return self::$stokCache['by_nama'][$namaLower];
        }

        return null;
    }

    public static function formatRowUntukWeb(object $r): array
    {
        $lampiranFile = ! empty($r->lampiran) ? (string) $r->lampiran : '';
        $lampiranUrl = $lampiranFile !== '' ? route('pengajuan.lampiran', ['filename' => $lampiranFile]) : '';
        $lampiranDownloadUrl = $lampiranFile !== '' ? route('pengajuan.lampiran', ['filename' => $lampiranFile, 'download' => 1]) : '';
        $tglFormatted = '-';
        if (! empty($r->tanggal_pengajuan)) {
            try {
                $tglFormatted = Carbon::parse($r->tanggal_pengajuan)->format('d/m/Y');
            } catch (\Throwable $e) {
                $tglFormatted = (string) $r->tanggal_pengajuan;
            }
        }
        $tglSelesaiFormatted = '-';
        if (! empty($r->tanggal_selesai)) {
            try {
                $tglSelesaiFormatted = Carbon::parse($r->tanggal_selesai)->format('d/m/Y');
            } catch (\Throwable $e) {
                $tglSelesaiFormatted = (string) $r->tanggal_selesai;
            }
        }

        $jenisNorm = self::normalisasiJenisUntukWeb($r->jenis ?? 'perpindahan', $r);
        $statusNorm = self::normalisasiStatusUntukWeb($r->status ?? 'Menunggu');
        $grupTarget = in_array($jenisNorm, ['permintaan', 'lainnya_stok'], true) ? 'data_stok' : 'data_aset';
        $jumlahDisetujui = (isset($r->jumlah_disetujui) && $r->jumlah_disetujui !== null)
            ? (int) $r->jumlah_disetujui
            : null;
        $stokSaatIni = self::resolveStokSaatIni($r, $jenisNorm);

        return [
            'id' => (int) $r->id,
            'nomor_pengajuan' => (string) ($r->nomor_pengajuan ?? '-'),
            'jenis' => $jenisNorm,
            'jenis_asli' => strtolower((string) ($r->jenis ?? $jenisNorm)),
            'grup_target' => $grupTarget,
            'jenis_label' => self::LABEL_JENIS[$jenisNorm] ?? 'Pengajuan Aset',
            'user_id' => $r->user_id ? (int) $r->user_id : null,
            'aset_id' => $r->aset_id ? (int) $r->aset_id : null,
            'data_stok_id' => isset($r->data_stok_id) && $r->data_stok_id ? (int) $r->data_stok_id : null,
            'kode_aset' => (string) ($r->kode_aset ?? '-'),
            'nama_aset' => (string) ($r->nama_aset ?? '-'),
            'kategori_nama' => (string) ($r->kategori_nama ?? '-'),
            'unit_jumlah' => (int) ($r->unit_jumlah ?? 1),
            'jumlah_disetujui' => $jumlahDisetujui,
            'stok_saat_ini' => $stokSaatIni,
            'satuan' => (string) ($r->satuan ?? '-'),
            'stok_sudah_dipotong' => ! empty($r->stok_sudah_dipotong),
            'pemohon' => (string) ($r->pemohon ?? '-'),
            'divisi' => (string) ($r->divisi ?? '-'),
            'cabang_asal' => (string) ($r->cabang_asal ?? '-'),
            'ruangan_asal' => (string) ($r->ruangan_asal ?? '-'),
            'cabang_tujuan_id' => $r->cabang_tujuan_id ? (int) $r->cabang_tujuan_id : null,
            'cabang_tujuan' => (string) ($r->cabang_tujuan ?? '-'),
            'ruangan_tujuan' => (string) ($r->ruangan_tujuan ?? '-'),
            'penanggung_jawab_baru' => (string) ($r->penanggung_jawab_baru ?? '-'),
            'tanggal_pengajuan' => (string) ($r->tanggal_pengajuan ?? ''),
            'tanggal_formatted' => $tglFormatted,
            'tanggal_selesai' => (string) ($r->tanggal_selesai ?? ''),
            'tanggal_selesai_fmt' => $tglSelesaiFormatted,
            'metode_peleburan' => (string) ($r->metode_peleburan ?? '-'),
            'nilai_estimasi' => (float) ($r->nilai_estimasi ?? 0),
            'nilai_estimasi_fmt' => 'Rp '.number_format((float) ($r->nilai_estimasi ?? 0), 0, ',', '.'),
            'no_berita_acara' => (string) ($r->no_berita_acara ?? '-'),
            'teknisi' => (string) ($r->teknisi ?? '-'),
            'prioritas' => (string) ($r->prioritas ?? 'Normal'),
            'keterangan' => (string) ($r->keterangan ?? '-'),
            'lampiran' => $lampiranFile,
            'lampiran_nama' => (string) ($r->lampiran_nama ?? ($lampiranFile ?: '')),
            'lampiran_url' => $lampiranUrl,
            'lampiran_download_url' => $lampiranDownloadUrl,
            'catatan_admin' => (string) ($r->catatan_admin ?? ''),
            'sumber' => (string) ($r->sumber ?? 'User Mobile'),
            'status' => $statusNorm,
            'keputusan_aset' => isset($r->keputusan_aset) && $r->keputusan_aset ? (string) $r->keputusan_aset : null,
            'status_url' => route('pengajuan.status', $r->id),
            'harga_url' => route('pengajuan.harga', $r->id),
        ];
    }

    public static function hitungRingkasanPending(): array
    {
        self::pastikanTabelTersedia();
        $perJenis = [
            'perpindahan' => 0,
            'peleburan' => 0,
            'servis' => 0,
            'lainnya_aset' => 0,
            'permintaan' => 0,
            'lainnya_stok' => 0,
            'peminjaman' => 0,
        ];
        $totalPerJenis = [
            'perpindahan' => 0,
            'peleburan' => 0,
            'servis' => 0,
            'lainnya_aset' => 0,
            'permintaan' => 0,
            'lainnya_stok' => 0,
        ];
        $totalPending = 0;
        $totalSemua = 0;
        try {
            if (Schema::hasTable('pengajuan_asets')) {
                $rows = DB::table('pengajuan_asets')
                    ->select('jenis', 'status', 'nomor_pengajuan', 'data_stok_id', 'kategori_nama', 'kode_aset')
                    ->get();
                foreach ($rows as $r) {
                    $rawJ = strtolower(trim((string) ($r->jenis ?? '')));
                    $normJ = self::normalisasiJenisUntukWeb($rawJ, $r);
                    $normSt = self::normalisasiStatusUntukWeb($r->status ?? 'Menunggu');
                    $totalSemua++;
                    if (isset($totalPerJenis[$normJ])) {
                        $totalPerJenis[$normJ]++;
                    }
                    if ($normSt === 'Menunggu') {
                        if (isset($perJenis[$normJ])) {
                            $perJenis[$normJ]++;
                        }
                        if ($rawJ === 'peminjaman') {
                            $perJenis['peminjaman']++;
                        }
                        $totalPending++;
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        return [
            'total_semua' => $totalSemua,
            'total_pending' => $totalPending,
            'per_jenis' => $perJenis,
            'total_per_jenis' => $totalPerJenis,
        ];
    }

    public function index(Request $request)
    {
        self::pastikanTabelTersedia();
        Cabang::pastikanHeadOfficeSelaras();
        DataStok::selaraskanNamaStokResmi();

        $pengajuanList = collect();
        try {
            if (Schema::hasTable('pengajuan_asets')) {
                $pengajuanList = DB::table('pengajuan_asets')
                    ->orderByDesc('id')
                    ->get();
            }
        } catch (\Throwable $e) {
            $pengajuanList = collect();
        }

        $asetTidakTerpakaiList = self::ambilDaftarAsetTidakTerpakai();

        if ($request->has('_poll_pengajuan_rt')) {
            $formatted = $pengajuanList->map(fn ($r) => self::formatRowUntukWeb($r))->values();
            $ringkasan = self::hitungRingkasanPending();

            return response()->json([
                'success' => true,
                'total_semua' => $formatted->count(),
                'total_menunggu' => $formatted->where('status', 'Menunggu')->count(),
                'total_acc' => $formatted->whereIn('status', ['Disetujui', 'Selesai'])->count(),
                'total_ditolak' => $formatted->where('status', 'Ditolak')->count(),
                'pending_jenis' => $ringkasan['per_jenis'],
                'total_per_jenis' => $ringkasan['total_per_jenis'],
                'items' => $formatted,
                'aset_tidak_terpakai' => $asetTidakTerpakaiList,
            ]);
        }

        $isMasterAdmin = Auth::check() && self::apakahMasterAdmin(Auth::user()->role ?? null);
        if ($isMasterAdmin || $request->is('masteradmin/pengajuan*')) {
            return view('masteradmin.pengajuan', compact('pengajuanList', 'asetTidakTerpakaiList'));
        }

        return view('admin.pengajuan', compact('pengajuanList', 'asetTidakTerpakaiList'));
    }

    public function updateStatus(Request $request, $id)
    {
        self::pastikanTabelTersedia();

        $row = DB::table('pengajuan_asets')->where('id', $id)->first();
        if (! $row) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Data pengajuan tidak ditemukan.'], 404);
            }

            return redirect()->back()->withErrors(['Data pengajuan tidak ditemukan.']);
        }

        $roleUser = Auth::check() ? Auth::user()->role : null;
        $isMasterAdmin = self::apakahMasterAdmin($roleUser);
        $rawJenisRow = strtolower(trim((string) ($row->jenis ?? 'perpindahan')));
        $normJenisRow = self::normalisasiJenisUntukWeb($rawJenisRow, $row);
        $jenisKey = 'pengajuan_'.$normJenisRow;
        if (
            ! $isMasterAdmin
            && (
                ! RolePermission::can($roleUser, 'pengajuan', 'view')
                || ! RolePermission::can($roleUser, $jenisKey, 'view')
                || ($rawJenisRow === 'peminjaman' && ! RolePermission::can($roleUser, 'pengajuan_peminjaman', 'view'))
            )
        ) {
            return RolePermission::denyResponse($request, 'Hak akses verifikasi pengajuan ini telah ditutup oleh Master Admin.');
        }

        $statusBaru = ucfirst(strtolower(trim((string) $request->input('status', 'Disetujui'))));
        if (! in_array($statusBaru, ['Menunggu', 'Disetujui', 'Ditolak', 'Selesai'], true)) {
            $statusBaru = 'Disetujui';
        }

        $catatanAdmin = trim((string) $request->input('catatan_admin', $row->catatan_admin ?? ''));

        $dataUpdate = [
            'status' => $statusBaru,
            'catatan_admin' => $catatanAdmin !== '' ? $catatanAdmin : $row->catatan_admin,
            'updated_at' => now(),
        ];

        $statusSebelum = strtolower(trim((string) ($row->status ?? 'Menunggu')));
        $bolehUpdateHargaDiStatus = $isMasterAdmin || $statusSebelum === 'menunggu';

        if (
            $bolehUpdateHargaDiStatus
            && in_array($normJenisRow, ['lainnya_aset', 'lainnya_stok'], true)
            && ($request->has('nilai_estimasi') || $request->has('harga'))
        ) {
            $rawHarga = $request->has('nilai_estimasi') ? $request->input('nilai_estimasi') : $request->input('harga');
            if ($rawHarga !== null && trim((string) $rawHarga) !== '') {
                $parsedHarga = self::parseNominalHarga($rawHarga);
                if ($parsedHarga !== null) {
                    $dataUpdate['nilai_estimasi'] = $parsedHarga;
                }
            }
        }

        if ($normJenisRow === 'servis' && ($isMasterAdmin || in_array($statusSebelum, ['menunggu', 'disetujui'], true))) {
            if ($request->has('teknisi')) {
                $teknisiInput = trim((string) $request->input('teknisi', ''));
                if ($teknisiInput !== '') {
                    $dataUpdate['teknisi'] = $teknisiInput;
                }
            }
            if ($request->has('biaya_servis') || $request->has('nilai_estimasi')) {
                $rawBiaya = $request->has('biaya_servis') ? $request->input('biaya_servis') : $request->input('nilai_estimasi');
                if ($rawBiaya !== null && trim((string) $rawBiaya) !== '') {
                    $parsedBiaya = self::parseNominalHarga($rawBiaya);
                    if ($parsedBiaya !== null) {
                        $dataUpdate['nilai_estimasi'] = $parsedBiaya;
                    }
                }
            }
            if ($request->has('tanggal_selesai') || $request->has('servis_berikutnya')) {
                $rawTglSelesai = $request->has('tanggal_selesai')
                    ? trim((string) $request->input('tanggal_selesai', ''))
                    : trim((string) $request->input('servis_berikutnya', ''));
                if ($rawTglSelesai !== '') {
                    $dataUpdate['tanggal_selesai'] = $rawTglSelesai;
                }
            }
        }

        $jumlahDisetujuiFinal = null;
        if ($normJenisRow === 'permintaan' && in_array($statusBaru, ['Disetujui', 'Selesai'], true)) {
            DataStok::selaraskanNamaStokResmi();
            $stokCheckAcc = self::cariDataStokUntukPermintaan($row);
            if ($stokCheckAcc && empty($row->stok_sudah_dipotong) && (int) $stokCheckAcc->jumlah <= 0) {
                $errMsg = 'Tidak dapat di-ACC: Stok barang "'.$stokCheckAcc->nama_barang.'" saat ini 0 (habis). Silakan restok terlebih dahulu.';
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $errMsg, 'stok_kosong' => true], 422);
                }

                return redirect()->back()->withErrors([$errMsg]);
            }

            $rawJmlAcc = $request->has('jumlah_disetujui')
                ? $request->input('jumlah_disetujui')
                : ($request->has('unit_disetujui') ? $request->input('unit_disetujui') : null);

            if ($rawJmlAcc !== null && trim((string) $rawJmlAcc) !== '') {
                if (! is_numeric($rawJmlAcc) || (int) $rawJmlAcc < 1) {
                    $errMsg = 'Jumlah barang yang disetujui (ACC) wajib berupa angka minimal 1.';
                    if ($request->wantsJson() || $request->ajax()) {
                        return response()->json(['success' => false, 'message' => $errMsg], 422);
                    }

                    return redirect()->back()->withErrors([$errMsg]);
                }
                $jumlahDisetujuiFinal = (int) $rawJmlAcc;
            } elseif (isset($row->jumlah_disetujui) && $row->jumlah_disetujui !== null) {
                $jumlahDisetujuiFinal = max(1, (int) $row->jumlah_disetujui);
            } else {
                $jumlahDisetujuiFinal = max(1, (int) ($row->unit_jumlah ?? 1));
            }

            if (Schema::hasColumn('pengajuan_asets', 'jumlah_disetujui')) {
                $dataUpdate['jumlah_disetujui'] = $jumlahDisetujuiFinal;
            }

            $qtyDimintaAwal = max(1, (int) ($row->unit_jumlah ?? 1));
            if ($jumlahDisetujuiFinal !== $qtyDimintaAwal) {
                $stokObjHarga = $stokCheckAcc;
                if ($stokObjHarga && (float) $stokObjHarga->harga > 0) {
                    $dataUpdate['nilai_estimasi'] = round((float) $stokObjHarga->harga * $jumlahDisetujuiFinal, 2);
                } elseif ((float) ($row->nilai_estimasi ?? 0) > 0) {
                    $dataUpdate['nilai_estimasi'] = round(((float) $row->nilai_estimasi / $qtyDimintaAwal) * $jumlahDisetujuiFinal, 2);
                }
            }
        }

        $asetAksiNote = null;
        if ($normJenisRow === 'lainnya_aset' && in_array($statusBaru, ['Disetujui', 'Selesai'], true) && $statusSebelum === 'menunggu') {
            $keputusanAset = strtolower(trim((string) $request->input('keputusan_aset', '')));
            $asetTerpilihId = (int) $request->input('aset_terpilih_id', 0);

            if ($keputusanAset === '' && $asetTerpilihId > 0) {
                $keputusanAset = 'pilih_aset';
            }

            if ($keputusanAset === 'pilih_aset') {
                if ($asetTerpilihId <= 0) {
                    $errMsg = 'Silakan pilih unit Aset Tidak Terpakai yang akan diberikan ke cabang pemohon, atau pilih Pengadaan Barang Baru.';
                    if ($request->wantsJson() || $request->ajax()) {
                        return response()->json(['success' => false, 'message' => $errMsg], 422);
                    }

                    return redirect()->back()->withErrors([$errMsg]);
                }

                $asetDipilih = DetailAset::with(['item', 'kategori', 'cabang'])->find($asetTerpilihId);
                if (! $asetDipilih) {
                    $errMsg = 'Unit aset yang dipilih tidak ditemukan di database.';
                    if ($request->wantsJson() || $request->ajax()) {
                        return response()->json(['success' => false, 'message' => $errMsg], 404);
                    }

                    return redirect()->back()->withErrors([$errMsg]);
                }

                // Tentukan cabang tujuan berdasarkan pengajuan cabang
                $targetCabangObj = null;
                if (! empty($row->cabang_tujuan_id) && (int) $row->cabang_tujuan_id > 0) {
                    $targetCabangObj = Cabang::find((int) $row->cabang_tujuan_id);
                }
                $cabangTujuanTeks = trim((string) ($row->cabang_tujuan ?? ''));
                if ($cabangTujuanTeks === '' || $cabangTujuanTeks === '-') {
                    $cabangTujuanTeks = trim((string) ($row->cabang_asal ?? ''));
                }
                if (! $targetCabangObj && $cabangTujuanTeks !== '' && $cabangTujuanTeks !== '-') {
                    $targetCabangObj = Cabang::whereRaw('LOWER(TRIM(nama_cabang)) = ?', [mb_strtolower($cabangTujuanTeks, 'UTF-8')])->first();
                }

                $namaCabangTujuanFinal = $targetCabangObj
                    ? $targetCabangObj->nama_cabang
                    : ($cabangTujuanTeks !== '' && $cabangTujuanTeks !== '-' ? $cabangTujuanTeks : ($asetDipilih->lokasi_saat_ini ?: 'Cabang Pemohon'));

                $ruanganInput = trim((string) $request->input('ruangan_tujuan', $row->ruangan_tujuan ?? ''));
                if ($ruanganInput === '' || $ruanganInput === '-' || DetailAset::apakahDiGudang($ruanganInput)) {
                    $ruanganBaru = 'Kantor Cabang '.$namaCabangTujuanFinal;
                } else {
                    $ruanganBaru = DetailAset::normalisasiRuangan($ruanganInput);
                }

                $cabangAsalAset = $asetDipilih->cabang->nama_cabang ?? ($asetDipilih->lokasi_saat_ini ?: 'Gudang');
                $namaItemAset = $asetDipilih->item->nama_aset ?? ($row->nama_aset ?: 'Aset');
                $tipeBerjalanBaru = DetailAset::tentukanTipeAsetOtomatis($namaItemAset, $ruanganBaru, $namaCabangTujuanFinal, $asetDipilih->kategori_id);
                if (str_contains(mb_strtolower($tipeBerjalanBaru, 'UTF-8'), 'tidak terpakai')) {
                    $tipeBerjalanBaru = DetailAset::apakahKendaraanOperasional($namaItemAset, $asetDipilih->kategori_id)
                        ? 'Aset Berjalan'
                        : 'Aset Tidak Berjalan';
                }

                $cabangAsalIdLama = $asetDipilih->cabang_id ? (int) $asetDipilih->cabang_id : null;
                $ruanganAsalLama = DetailAset::normalisasiRuangan($asetDipilih->Ruangan);
                $updateAsetDipilih = [
                    'Ruangan' => $ruanganBaru,
                    'lokasi_saat_ini' => $namaCabangTujuanFinal,
                    'tanggal_mutasi' => date('Y-m-d'),
                    'riwayat_mutasi' => 'Diberikan dari '.$cabangAsalAset.' ('.$ruanganAsalLama.') ke '.$namaCabangTujuanFinal.' ('.$ruanganBaru.') via Pengajuan Aset ['.$row->nomor_pengajuan.']',
                    'status_berjalan' => $tipeBerjalanBaru,
                ];
                if ($targetCabangObj) {
                    $updateAsetDipilih['cabang_id'] = $targetCabangObj->id;
                }
                if (! empty($row->pemohon) && $row->pemohon !== '-') {
                    $updateAsetDipilih['penanggung_jawab'] = $row->pemohon;
                }
                $asetDipilih->update($updateAsetDipilih);

                DetailAset::catatRiwayatPerpindahan([
                    'aset_id' => $asetDipilih->aset_id,
                    'kode_aset' => $asetDipilih->kode_aset,
                    'nama_aset' => $namaItemAset,
                    'kategori_id' => $asetDipilih->kategori_id,
                    'kategori_nama' => $asetDipilih->kategori?->nama_kategori ?? ($row->kategori_nama ?? '-'),
                    'cabang_asal_id' => $cabangAsalIdLama,
                    'cabang_asal' => $cabangAsalAset,
                    'ruangan_asal' => $ruanganAsalLama,
                    'cabang_tujuan_id' => $targetCabangObj?->id ?? $asetDipilih->cabang_id,
                    'cabang_tujuan' => $namaCabangTujuanFinal,
                    'ruangan_tujuan' => $ruanganBaru,
                    'penanggung_jawab' => (! empty($row->pemohon) && $row->pemohon !== '-') ? $row->pemohon : $asetDipilih->penanggung_jawab,
                    'sumber' => 'Pengajuan Aset',
                    'nomor_referensi' => $row->nomor_pengajuan,
                    'keterangan' => $updateAsetDipilih['riwayat_mutasi'],
                    'tanggal_perpindahan' => date('Y-m-d'),
                ]);

                $dataUpdate['aset_id'] = $asetDipilih->aset_id;
                $dataUpdate['kode_aset'] = $asetDipilih->kode_aset;
                $dataUpdate['ruangan_tujuan'] = $ruanganBaru;
                if ($targetCabangObj) {
                    $dataUpdate['cabang_tujuan_id'] = $targetCabangObj->id;
                    $dataUpdate['cabang_tujuan'] = $targetCabangObj->nama_cabang;
                }
                if (Schema::hasColumn('pengajuan_asets', 'keputusan_aset')) {
                    $dataUpdate['keputusan_aset'] = 'pilih_aset';
                }
                $catatanPrefix = '[Diberikan Unit: '.$asetDipilih->kode_aset.' → Cabang '.$namaCabangTujuanFinal.']';
                $dataUpdate['catatan_admin'] = $catatanAdmin !== ''
                    ? (str_contains($catatanAdmin, $asetDipilih->kode_aset) ? $catatanAdmin : ($catatanPrefix.' '.$catatanAdmin))
                    : $catatanPrefix;

                $asetAksiNote = 'Unit aset '.$asetDipilih->kode_aset.' ('.$namaItemAset.') berhasil dipindahkan ke Cabang '.$namaCabangTujuanFinal.' ('.$ruanganBaru.')';
            } elseif ($keputusanAset === 'pengadaan_baru') {
                if (Schema::hasColumn('pengajuan_asets', 'keputusan_aset')) {
                    $dataUpdate['keputusan_aset'] = 'pengadaan_baru';
                }

                $targetCabangObj = null;
                if (! empty($row->cabang_tujuan_id) && (int) $row->cabang_tujuan_id > 0) {
                    $targetCabangObj = Cabang::find((int) $row->cabang_tujuan_id);
                }
                $cabangTujuanTeks = trim((string) ($row->cabang_tujuan ?? ''));
                if ($cabangTujuanTeks === '' || $cabangTujuanTeks === '-') {
                    $cabangTujuanTeks = trim((string) ($row->cabang_asal ?? ''));
                }
                if (! $targetCabangObj && $cabangTujuanTeks !== '' && $cabangTujuanTeks !== '-') {
                    $targetCabangObj = Cabang::whereRaw('LOWER(TRIM(nama_cabang)) = ?', [mb_strtolower($cabangTujuanTeks, 'UTF-8')])->first();
                }
                $namaCabangTujuanFinal = $targetCabangObj
                    ? $targetCabangObj->nama_cabang
                    : ($cabangTujuanTeks !== '' && $cabangTujuanTeks !== '-' ? $cabangTujuanTeks : '-');

                $ruanganInput = trim((string) $request->input('ruangan_tujuan', $row->ruangan_tujuan ?? ''));
                $ruanganBaru = ($ruanganInput === '' || $ruanganInput === '-')
                    ? ($namaCabangTujuanFinal !== '-' ? ('Kantor Cabang '.$namaCabangTujuanFinal) : '-')
                    : DetailAset::normalisasiRuangan($ruanganInput);
                if ($ruanganBaru !== '-') {
                    $dataUpdate['ruangan_tujuan'] = $ruanganBaru;
                }

                $vendorPengadaan = trim((string) $request->input('vendor_pengadaan', ''));
                $buatAsetBaru = $request->boolean('buat_aset_baru', false);
                $kodeBaruDibuat = null;

                if ($buatAsetBaru && Schema::hasTable('detail_aset') && Schema::hasTable('items') && Schema::hasTable('kategoris')) {
                    $namaBarangBaru = trim((string) ($row->nama_aset ?? 'Aset Baru'));
                    if ($namaBarangBaru === '' || $namaBarangBaru === '-') {
                        $namaBarangBaru = 'Aset Baru';
                    }

                    $katNama = trim((string) ($row->kategori_nama ?? ''));
                    $katObj = null;
                    if ($katNama !== '' && $katNama !== '-') {
                        $katObj = Kategori::whereRaw('LOWER(TRIM(nama_kategori)) = ?', [mb_strtolower($katNama, 'UTF-8')])->first();
                    }
                    if (! $katObj) {
                        $katObj = Kategori::orderBy('id')->first();
                    }

                    $itemObj = Item::whereRaw('LOWER(TRIM(nama_aset)) = ?', [mb_strtolower($namaBarangBaru, 'UTF-8')])->first();
                    if (! $itemObj && $katObj) {
                        $itemObj = Item::create([
                            'nama_aset' => $namaBarangBaru,
                            'kategori_id' => $katObj->id,
                        ]);
                    }

                    if ($itemObj && $katObj) {
                        $cabIdBaru = $targetCabangObj ? $targetCabangObj->id : (Cabang::orderBy('id')->value('id'));
                        $kodeKat = strtoupper(trim((string) ($katObj->kode_kategori ?? 'A'))) ?: 'A';
                        $urutanAset = ((int) DB::table('detail_aset')->max('aset_id')) + 1;
                        $kodeBaruDibuat = sprintf('%s.%02d/%s/%d', $kodeKat, ($itemObj->id % 100), date('dmY'), $urutanAset);
                        $hargaBaruVal = array_key_exists('nilai_estimasi', $dataUpdate)
                            ? (float) $dataUpdate['nilai_estimasi']
                            : (float) ($row->nilai_estimasi ?? 0);

                        $asetBaru = DetailAset::create([
                            'item_id' => $itemObj->id,
                            'kode_aset' => $kodeBaruDibuat,
                            'kategori_id' => $katObj->id,
                            'cabang_id' => $cabIdBaru,
                            'unit' => max(1, (int) ($row->unit_jumlah ?? 1)),
                            'tanggal_pengadaan' => date('Y-m-d'),
                            'harga_beli' => $hargaBaruVal,
                            'Ruangan' => $ruanganBaru,
                            'vendor_pengadaan' => $vendorPengadaan !== '' ? $vendorPengadaan : '-',
                            'lokasi_saat_ini' => $namaCabangTujuanFinal !== '-' ? $namaCabangTujuanFinal : '-',
                            'penanggung_jawab' => (! empty($row->pemohon) && $row->pemohon !== '-') ? $row->pemohon : '-',
                            'status_aset' => 'Baik',
                            'status_berjalan' => DetailAset::tentukanTipeAsetOtomatis($namaBarangBaru, $ruanganBaru, $namaCabangTujuanFinal, $katObj->id),
                            'riwayat_mutasi' => 'Pengadaan Barang Baru via Pengajuan Aset ['.$row->nomor_pengajuan.']',
                        ]);

                        $dataUpdate['aset_id'] = $asetBaru->aset_id;
                        $dataUpdate['kode_aset'] = $kodeBaruDibuat;
                    }
                }

                $prefixPengadaan = '[Pengadaan Barang Baru]';
                if ($vendorPengadaan !== '') {
                    $prefixPengadaan .= ' Vendor: '.$vendorPengadaan.'.';
                }
                if ($kodeBaruDibuat) {
                    $prefixPengadaan .= ' Data Aset baru dibuat ('.$kodeBaruDibuat.').';
                }
                $dataUpdate['catatan_admin'] = $catatanAdmin !== ''
                    ? (str_contains($catatanAdmin, 'Pengadaan Barang Baru') ? $catatanAdmin : ($prefixPengadaan.' '.$catatanAdmin))
                    : $prefixPengadaan;

                $asetAksiNote = $kodeBaruDibuat
                    ? 'Masuk Pengadaan Barang Baru dan otomatis ditambahkan ke Data Aset ('.$kodeBaruDibuat.') untuk Cabang '.$namaCabangTujuanFinal
                    : 'Keputusan Admin: masuk ke Pengadaan Barang Baru untuk Cabang '.$namaCabangTujuanFinal;
            }
        }

        DB::table('pengajuan_asets')->where('id', $id)->update($dataUpdate);

        if (in_array($statusBaru, ['Disetujui', 'Selesai'], true) && ! empty($row->aset_id)) {
            $aset = DetailAset::with('item')->find($row->aset_id);
            if ($aset) {
                $jenis = strtolower((string) $row->jenis);
                $tglAksi = $row->tanggal_pengajuan ?: date('Y-m-d');
                $namaItemAset = $aset->item ? $aset->item->nama_aset : ($row->nama_aset ?? null);

                if ($jenis === 'perpindahan') {
                    $targetCabangObj = null;
                    if (! empty($row->cabang_tujuan_id) && (int) $row->cabang_tujuan_id > 0) {
                        $targetCabangObj = Cabang::find((int) $row->cabang_tujuan_id);
                    }
                    $cabangTujuanTeks = trim((string) ($row->cabang_tujuan ?? ''));
                    if (! $targetCabangObj && $cabangTujuanTeks !== '' && $cabangTujuanTeks !== '-') {
                        $targetCabangObj = Cabang::whereRaw('LOWER(TRIM(nama_cabang)) = ?', [mb_strtolower($cabangTujuanTeks, 'UTF-8')])->first();
                    }

                    $ruanganBaru = DetailAset::normalisasiRuangan($row->ruangan_tujuan);
                    $namaCabangTujuanFinal = $targetCabangObj
                        ? $targetCabangObj->nama_cabang
                        : ($cabangTujuanTeks !== '' && $cabangTujuanTeks !== '-' ? $cabangTujuanTeks : ($aset->lokasi_saat_ini ?: '-'));

                    $cabangAsalIdPindah = $aset->cabang_id ? (int) $aset->cabang_id : null;
                    $ruanganAsalPindah = DetailAset::normalisasiRuangan($row->ruangan_asal ?: $aset->Ruangan);
                    $cabangAsalNamaPindah = ($row->cabang_asal && $row->cabang_asal !== '-')
                        ? (string) $row->cabang_asal
                        : ($aset->cabang?->nama_cabang ?? ($aset->lokasi_saat_ini ?: '-'));

                    $updateAset = [
                        'Ruangan' => $ruanganBaru,
                        'riwayat_mutasi' => 'Mutasi dari '.$cabangAsalNamaPindah.' ('.$ruanganAsalPindah.') ke '.$namaCabangTujuanFinal.' ('.$ruanganBaru.') ['.$row->nomor_pengajuan.']',
                        'tanggal_mutasi' => $tglAksi,
                        'status_berjalan' => DetailAset::tentukanTipeAsetOtomatis($namaItemAset, $ruanganBaru, $namaCabangTujuanFinal, $aset->kategori_id),
                    ];
                    if ($targetCabangObj) {
                        $updateAset['cabang_id'] = $targetCabangObj->id;
                    }
                    if ($namaCabangTujuanFinal !== '' && $namaCabangTujuanFinal !== '-') {
                        $updateAset['lokasi_saat_ini'] = $namaCabangTujuanFinal;
                    }
                    if (! empty($row->penanggung_jawab_baru) && $row->penanggung_jawab_baru !== '-') {
                        $updateAset['penanggung_jawab'] = $row->penanggung_jawab_baru;
                    }
                    $aset->update($updateAset);

                    DetailAset::catatRiwayatPerpindahan([
                        'aset_id' => $aset->aset_id,
                        'kode_aset' => $aset->kode_aset,
                        'nama_aset' => $namaItemAset ?: '-',
                        'kategori_id' => $aset->kategori_id,
                        'kategori_nama' => $aset->kategori?->nama_kategori ?? ($row->kategori_nama ?? '-'),
                        'cabang_asal_id' => $cabangAsalIdPindah,
                        'cabang_asal' => $cabangAsalNamaPindah,
                        'ruangan_asal' => $ruanganAsalPindah,
                        'cabang_tujuan_id' => $targetCabangObj?->id ?? $aset->cabang_id,
                        'cabang_tujuan' => $namaCabangTujuanFinal,
                        'ruangan_tujuan' => $ruanganBaru,
                        'penanggung_jawab' => (! empty($row->penanggung_jawab_baru) && $row->penanggung_jawab_baru !== '-') ? $row->penanggung_jawab_baru : ($row->pemohon ?: $aset->penanggung_jawab),
                        'sumber' => 'Pengajuan Perpindahan',
                        'nomor_referensi' => $row->nomor_pengajuan,
                        'keterangan' => $updateAset['riwayat_mutasi'],
                        'tanggal_perpindahan' => $tglAksi,
                    ]);
                } elseif ($jenis === 'peleburan') {
                    $aset->update([
                        'status_peleburan' => 'Dilebur ('.$row->nomor_pengajuan.')',
                        'tanggal_peleburan' => $tglAksi,
                        'metode_peleburan' => $row->metode_peleburan ?: 'Dilebur',
                        'nilai_jual' => (int) round((float) ($row->nilai_estimasi ?? 0)),
                        'no_berita_acara' => ($row->no_berita_acara && $row->no_berita_acara !== '-') ? $row->no_berita_acara : $aset->no_berita_acara,
                        'status_aset' => 'Rusak Berat',
                        'status_berjalan' => 'Aset Tidak Berjalan',
                    ]);
                } elseif ($jenis === 'servis') {
                    $teknisiFinal = $dataUpdate['teknisi'] ?? $row->teknisi;
                    $biayaFinal = array_key_exists('nilai_estimasi', $dataUpdate)
                        ? (float) $dataUpdate['nilai_estimasi']
                        : (float) ($row->nilai_estimasi ?? $aset->biaya_servis ?? 0);
                    $tglBerikutnyaFinal = $dataUpdate['tanggal_selesai'] ?? $row->tanggal_selesai;

                    $updateServis = [
                        'teknisi' => ($teknisiFinal && $teknisiFinal !== '-') ? $teknisiFinal : ($aset->teknisi ?: '-'),
                        'biaya_servis' => $biayaFinal,
                    ];
                    if (! empty($tglBerikutnyaFinal)) {
                        $updateServis['servis_berikutnya'] = $tglBerikutnyaFinal;
                    }
                    if ($statusBaru === 'Selesai') {
                        $updateServis['status_maintenance'] = 'Selesai Servis ('.$row->nomor_pengajuan.')';
                        $updateServis['status_aset'] = 'Baik';
                        $updateServis['status_berjalan'] = DetailAset::tentukanTipeAsetOtomatis($namaItemAset, $aset->Ruangan, $aset->lokasi_saat_ini, $aset->kategori_id);
                        $updateServis['servis_terakhir'] = date('Y-m-d');
                    } else {
                        $updateServis['status_aset'] = 'Perbaikan';
                        $updateServis['status_maintenance'] = 'Sedang Servis ('.$row->nomor_pengajuan.')';
                    }
                    $aset->update($updateServis);
                } elseif ($jenis === 'peminjaman') {
                    if ($statusBaru === 'Selesai') {
                        $aset->update([
                            'status_aset' => 'Baik',
                            'status_berjalan' => DetailAset::tentukanTipeAsetOtomatis($namaItemAset, $aset->Ruangan, $aset->lokasi_saat_ini, $aset->kategori_id),
                        ]);
                    } else {
                        $aset->update([
                            'status_aset' => 'Dipinjam',
                            'penanggung_jawab' => ($row->pemohon && $row->pemohon !== '-') ? $row->pemohon : $aset->penanggung_jawab,
                        ]);
                    }
                }
            }
        }

        $stokNote = self::terapkanPotongStokJikaPermintaanDisetujui($row, $statusBaru, $jumlahDisetujuiFinal);
        $aksiTambahanNote = $asetAksiNote ?: $stokNote;

        $labelAksi = $statusBaru === 'Disetujui' ? 'Menyetujui (ACC)' : ($statusBaru === 'Ditolak' ? 'Menolak' : 'Menyelesaikan');
        $this->catatRiwayat(
            $labelAksi.' '.(self::LABEL_JENIS[$normJenisRow] ?? 'Pengajuan').' dari '.($row->pemohon ?: 'User').' ('.$row->nomor_pengajuan.')'.($aksiTambahanNote ? ' — '.$aksiTambahanNote : ''),
            'Pengajuan'
        );

        if ($request->wantsJson() || $request->ajax() || $request->is('api/*')) {
            $updatedRow = DB::table('pengajuan_asets')->where('id', $id)->first();
            $ringkasan = self::hitungRingkasanPending();

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan '.$row->nomor_pengajuan.' berhasil diperbarui menjadi '.($statusBaru === 'Disetujui' ? 'Diterima (ACC)' : $statusBaru).($aksiTambahanNote ? '. '.$aksiTambahanNote : '.'),
                'item' => $updatedRow ? self::formatRowUntukWeb($updatedRow) : null,
                'pending_jenis' => $ringkasan['per_jenis'],
                'total_pending' => $ringkasan['total_pending'],
                'stok_note' => $stokNote,
                'aset_note' => $asetAksiNote,
                'aset_tidak_terpakai' => self::ambilDaftarAsetTidakTerpakai(),
            ]);
        }

        return redirect()
            ->route('pengajuan.index', ['jenis' => $normJenisRow])
            ->with('success', 'Pengajuan '.$row->nomor_pengajuan.' berhasil di-'.($statusBaru === 'Disetujui' ? 'ACC (Disetujui)' : $statusBaru).($aksiTambahanNote ? ' ('.$aksiTambahanNote.')!' : '!'));
    }

    /**
     * Parsing nominal harga format Indonesia maupun standar (mis. "Rp 150.000", "150.000,50", "150000").
     */
    public static function parseNominalHarga($raw): ?float
    {
        if (is_int($raw) || is_float($raw)) {
            $val = (float) $raw;

            return ($val >= 0 && $val <= 9999999999999.99) ? round($val, 2) : null;
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return 0.0;
        }
        if (str_contains($str, '-')) {
            return null;
        }

        $clean = preg_replace('/[^0-9.,]/', '', $str);
        if ($clean === null || $clean === '') {
            return null;
        }

        $hasDot = str_contains($clean, '.');
        $hasComma = str_contains($clean, ',');

        if ($hasDot && $hasComma) {
            if (strrpos($clean, ',') > strrpos($clean, '.')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($hasComma) {
            $parts = explode(',', $clean);
            if (count($parts) === 2 && strlen($parts[1]) <= 2) {
                $clean = $parts[0].'.'.$parts[1];
            } else {
                $clean = str_replace(',', '', $clean);
            }
        } elseif ($hasDot) {
            $parts = explode('.', $clean);
            if (count($parts) > 2 || (count($parts) === 2 && strlen($parts[1]) === 3)) {
                $clean = str_replace('.', '', $clean);
            }
        }

        if (! is_numeric($clean)) {
            return null;
        }

        $val = round((float) $clean, 2);
        if ($val < 0 || $val > 9999999999999.99) {
            return null;
        }

        return $val;
    }

    public function updateHarga(Request $request, $id)
    {
        self::pastikanTabelTersedia();

        $row = DB::table('pengajuan_asets')->where('id', $id)->first();
        if (! $row) {
            return response()->json(['success' => false, 'message' => 'Data pengajuan tidak ditemukan.'], 404);
        }

        $rawJenisRow = strtolower(trim((string) ($row->jenis ?? 'perpindahan')));
        $normJenisRow = self::normalisasiJenisUntukWeb($rawJenisRow, $row);
        if (! in_array($normJenisRow, ['lainnya_aset', 'lainnya_stok'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Edit harga hanya tersedia untuk Pengajuan Lainnya.',
            ], 422);
        }

        $roleUser = Auth::check() ? Auth::user()->role : null;
        $isMasterAdmin = self::apakahMasterAdmin($roleUser);
        $jenisKey = 'pengajuan_'.$normJenisRow;
        if (
            ! $isMasterAdmin
            && (
                ! RolePermission::can($roleUser, 'pengajuan', 'view')
                || ! RolePermission::can($roleUser, $jenisKey, 'view')
                || ($rawJenisRow === 'peminjaman' && ! RolePermission::can($roleUser, 'pengajuan_peminjaman', 'view'))
            )
        ) {
            return RolePermission::denyResponse($request, 'Hak akses mengubah harga pengajuan ini telah ditutup oleh Master Admin.');
        }

        $statusSaatIni = strtolower(trim((string) ($row->status ?? 'Menunggu')));
        if (! $isMasterAdmin && $statusSaatIni !== 'menunggu') {
            $labelStatusKunci = in_array($statusSaatIni, ['disetujui', 'selesai'], true)
                ? 'sudah di-ACC'
                : 'sudah diverifikasi ('.($row->status ?? '-').')';

            return response()->json([
                'success' => false,
                'locked' => true,
                'message' => 'Harga tidak dapat diedit oleh Admin karena pengajuan '.$labelStatusKunci.'. Hanya Master Admin yang dapat mengubah harga.',
            ], 403);
        }

        $rawHarga = $request->has('nilai_estimasi') ? $request->input('nilai_estimasi') : $request->input('harga');
        $hargaBaru = self::parseNominalHarga($rawHarga);
        if ($hargaBaru === null) {
            return response()->json([
                'success' => false,
                'message' => 'Nominal harga tidak valid. Masukkan angka positif yang benar.',
            ], 422);
        }

        $hargaLama = (float) ($row->nilai_estimasi ?? 0);

        DB::table('pengajuan_asets')->where('id', $id)->update([
            'nilai_estimasi' => $hargaBaru,
            'updated_at' => now(),
        ]);

        $fmtLama = 'Rp '.number_format($hargaLama, 0, ',', '.');
        $fmtBaru = 'Rp '.number_format($hargaBaru, 0, ',', '.');
        $labelAktor = $isMasterAdmin ? 'Master Admin' : 'Admin';

        $this->catatRiwayat(
            'Mengubah harga '.(self::LABEL_JENIS[$normJenisRow] ?? 'Pengajuan Lainnya').' ('.$row->nomor_pengajuan.') dari '.$fmtLama.' menjadi '.$fmtBaru.' oleh '.$labelAktor,
            'Pengajuan'
        );

        $updatedRow = DB::table('pengajuan_asets')->where('id', $id)->first();

        return response()->json([
            'success' => true,
            'message' => 'Harga pengajuan '.$row->nomor_pengajuan.' berhasil diperbarui menjadi '.$fmtBaru.'.',
            'item' => $updatedRow ? self::formatRowUntukWeb($updatedRow) : null,
        ]);
    }

    /**
     * Cari baris DataStok yang terkait dengan sebuah pengajuan permintaan stok.
     */
    public static function cariDataStokUntukPermintaan(object $row): ?DataStok
    {
        if (! Schema::hasTable('data_stoks')) {
            return null;
        }
        if (! empty($row->data_stok_id)) {
            $stok = DataStok::find((int) $row->data_stok_id);
            if ($stok) {
                return $stok;
            }
        }
        if (empty($row->aset_id) && ! empty($row->nama_aset) && $row->nama_aset !== '-') {
            $namaLower = mb_strtolower(trim((string) $row->nama_aset), 'UTF-8');
            $stok = DataStok::whereRaw('LOWER(TRIM(nama_barang)) = ?', [$namaLower])->first();
            if ($stok) {
                return $stok;
            }
            // Fallback untuk nama lama sebelum normalisasi (Aqua/Cleo -> Air Mineral, Paku Packing -> Paku)
            if (str_contains($namaLower, 'aqua') || str_contains($namaLower, 'cleo')) {
                return DataStok::whereRaw("LOWER(TRIM(nama_barang)) = 'air mineral'")->first();
            }
            if ($namaLower === 'paku packing') {
                return DataStok::whereRaw("LOWER(TRIM(nama_barang)) = 'paku'")->first();
            }
        }

        return null;
    }

    /**
     * Kurangi jumlah DataStok sekali saja ketika pengajuan permintaan stok berstatus Disetujui/Selesai.
     * Admin dapat menentukan jumlah_disetujui berbeda dari unit_jumlah yang diminta user.
     */
    public static function terapkanPotongStokJikaPermintaanDisetujui(object $row, string $statusBaru, ?int $jumlahDisetujui = null): ?string
    {
        if (strtolower((string) ($row->jenis ?? '')) !== 'permintaan') {
            return null;
        }
        if (! in_array($statusBaru, ['Disetujui', 'Selesai'], true)) {
            return null;
        }
        if (! empty($row->stok_sudah_dipotong) || ! Schema::hasTable('data_stoks')) {
            return null;
        }

        $stokObj = self::cariDataStokUntukPermintaan($row);

        $qtyDiminta = max(1, (int) ($row->unit_jumlah ?? 1));
        $qtyDisetujui = $jumlahDisetujui !== null
            ? max(1, $jumlahDisetujui)
            : (isset($row->jumlah_disetujui) && $row->jumlah_disetujui !== null
                ? max(1, (int) $row->jumlah_disetujui)
                : $qtyDiminta);

        if (! $stokObj) {
            if (Schema::hasColumn('pengajuan_asets', 'jumlah_disetujui')) {
                DB::table('pengajuan_asets')->where('id', $row->id)->update([
                    'jumlah_disetujui' => $qtyDisetujui,
                ]);
            }

            return $qtyDisetujui !== $qtyDiminta
                ? "Jumlah disetujui Admin: {$qtyDisetujui} dari {$qtyDiminta} diminta"
                : null;
        }

        $stokSebelum = max(0, (int) $stokObj->jumlah);
        $stokSesudah = max(0, $stokSebelum - $qtyDisetujui);

        DB::transaction(function () use ($stokObj, $stokSesudah, $row, $qtyDisetujui) {
            $stokLocked = DataStok::where('id', $stokObj->id)->lockForUpdate()->first();
            if ($stokLocked) {
                $updateStok = ['jumlah' => $stokSesudah];
                if ($stokSesudah === 0 && empty(trim((string) $stokLocked->keterangan))) {
                    $updateStok['keterangan'] = 'Stok kosong';
                }
                $stokLocked->update($updateStok);
            }

            $updatePengajuan = [];
            if (Schema::hasColumn('pengajuan_asets', 'stok_sudah_dipotong')) {
                $updatePengajuan['stok_sudah_dipotong'] = true;
            }
            if (Schema::hasColumn('pengajuan_asets', 'jumlah_disetujui')) {
                $updatePengajuan['jumlah_disetujui'] = $qtyDisetujui;
            }
            if (Schema::hasColumn('pengajuan_asets', 'data_stok_id') && empty($row->data_stok_id)) {
                $updatePengajuan['data_stok_id'] = $stokObj->id;
            }
            if (! empty($updatePengajuan)) {
                DB::table('pengajuan_asets')->where('id', $row->id)->update($updatePengajuan);
            }
        });

        self::$stokCache = null;

        $sat = ($row->satuan ?? $stokObj->satuan ?? '');
        $satSuffix = ($sat !== '' && $sat !== '-') ? (' '.$sat) : '';

        if ($qtyDisetujui !== $qtyDiminta) {
            return "Disetujui {$qtyDisetujui}{$satSuffix} (dari {$qtyDiminta}{$satSuffix} diminta). Stok \"{$stokObj->nama_barang}\" otomatis berkurang dari {$stokSebelum}{$satSuffix} menjadi {$stokSesudah}{$satSuffix}";
        }

        return "Stok \"{$stokObj->nama_barang}\" otomatis berkurang dari {$stokSebelum}{$satSuffix} menjadi {$stokSesudah}{$satSuffix}";
    }

    public function apiIndex(Request $request)
    {
        self::pastikanTabelTersedia();

        $query = DB::table('pengajuan_asets')->orderByDesc('id');
        if ($request->filled('jenis')) {
            $query->where('jenis', strtolower(trim((string) $request->input('jenis'))));
        }
        if ($request->filled('status')) {
            $query->where('status', trim((string) $request->input('status')));
        }
        if ($request->filled('pemohon')) {
            $query->where('pemohon', 'like', '%'.trim((string) $request->input('pemohon')).'%');
        }

        $rows = $query->get()->map(fn ($r) => $this->mapRowForMobile($r));

        return response()->json([
            'status' => 'success',
            'data' => $rows,
        ]);
    }

    public function apiUser(Request $request)
    {
        self::pastikanTabelTersedia();

        $userId = (int) $request->input('user_id', 0);
        $namaUser = trim((string) $request->input('nama_user', ''));
        $namaLower = mb_strtolower($namaUser);

        if ($userId <= 0 && $namaLower === '') {
            return response()->json([
                'status' => 'success',
                'total_pending' => 0,
                'total_riwayat' => 0,
                'pending' => [],
                'riwayat' => [],
            ]);
        }

        $query = DB::table('pengajuan_asets')->orderByDesc('id');

        $query->where(function ($q) use ($userId, $namaLower) {
            if ($userId > 0) {
                $q->where('user_id', $userId);
                if ($namaLower !== '') {
                    // Hanya cocokkan data lama (tanpa user_id) bila nama pemohon persis sama
                    $q->orWhere(function ($legacy) use ($namaLower) {
                        $legacy->where(function ($noUid) {
                            $noUid->whereNull('user_id')->orWhere('user_id', 0);
                        })->whereRaw('LOWER(TRIM(pemohon)) = ?', [$namaLower]);
                    });
                }
            } else {
                $q->whereRaw('LOWER(TRIM(pemohon)) = ?', [$namaLower]);
            }
        });

        $rows = $query->get();
        $mapped = $rows->map(fn ($r) => $this->mapRowForMobile($r))->values();

        $pending = $mapped->filter(function ($item) {
            $st = strtolower((string) ($item['status'] ?? 'menunggu'));

            return $st === 'menunggu' || $st === 'pending';
        })->values();

        return response()->json([
            'status' => 'success',
            'total_pending' => $pending->count(),
            'total_riwayat' => $mapped->count(),
            'pending' => $pending,
            'riwayat' => $mapped,
        ]);
    }

    public function apiStore(Request $request)
    {
        self::pastikanTabelTersedia();

        $rawJenis = $request->input('jenis', $request->input('jenis_pengajuan', 'perpindahan'));
        $jenis = strtolower(trim((string) $rawJenis));
        $jenis = str_replace('pengajuan ', '', $jenis);
        $jenis = str_replace([' ', '-'], '_', $jenis);

        if (! in_array($jenis, self::JENIS_VALID, true)) {
            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Jenis pengajuan tidak valid. Gunakan: perpindahan, peleburan, servis, lainnya_aset, permintaan, atau lainnya_stok.',
            ], 422);
        }

        if ($jenis === 'stok_lainnya') {
            $jenis = 'lainnya_stok';
        } elseif (in_array($jenis, ['pengajuan_aset', 'aset'], true)) {
            $jenis = 'lainnya_aset';
        } elseif ($jenis === 'lainnya') {
            $tipeInput = strtolower(trim((string) $request->input('tipe', $request->input('kategori', ''))));
            $hasStokParam = $request->filled('data_stok_id') || $request->filled('stok_id') || str_contains($tipeInput, 'stok');
            $jenis = $hasStokParam ? 'lainnya_stok' : 'lainnya_aset';
        }

        $prefix = self::PREFIX_NOMOR[$jenis] ?? 'PGJ';
        $tglKode = date('Ymd');
        $urutan = ((int) DB::table('pengajuan_asets')->max('id')) + 1;
        $nomorPengajuan = sprintf('%s-%s-%04d', $prefix, $tglKode, $urutan);

        $asetObj = null;
        if ($request->filled('aset_id')) {
            $asetObj = DetailAset::with(['item', 'kategori', 'cabang'])->find($request->input('aset_id'));
        }
        if (! $asetObj && $request->filled('kode_aset')) {
            $cleanKode = trim(str_replace('Kode:', '', (string) $request->input('kode_aset')));
            $asetObj = DetailAset::with(['item', 'kategori', 'cabang'])
                ->where('kode_aset', $cleanKode)
                ->first();
        }

        $cabangInputNama = trim((string) $request->input('cabang', $request->input('nama_cabang', '')));
        $cabangInputId = (int) $request->input('cabang_id', 0);
        $cabangAsalObj = null;
        if ($cabangInputId > 0) {
            $cabangAsalObj = Cabang::find($cabangInputId);
        }
        if (! $cabangAsalObj && $cabangInputNama !== '' && $cabangInputNama !== '-') {
            $cabangAsalObj = Cabang::whereRaw('LOWER(TRIM(nama_cabang)) = ?', [mb_strtolower($cabangInputNama, 'UTF-8')])->first();
        }

        $cabangTujuanObj = null;
        $cabangTujuanInputId = (int) $request->input('cabang_tujuan_id', 0);
        $cabangTujuanInputNama = trim((string) $request->input('cabang_tujuan', ''));
        if ($cabangTujuanInputId > 0) {
            $cabangTujuanObj = Cabang::find($cabangTujuanInputId);
        }
        if (! $cabangTujuanObj && $cabangTujuanInputNama !== '' && $cabangTujuanInputNama !== '-') {
            $cabangTujuanObj = Cabang::whereRaw('LOWER(TRIM(nama_cabang)) = ?', [mb_strtolower($cabangTujuanInputNama, 'UTF-8')])->first();
        }
        if (! $cabangTujuanObj && $cabangTujuanInputNama === '' && $cabangAsalObj) {
            $cabangTujuanObj = $cabangAsalObj;
        }

        $namaBarangInput = trim((string) $request->input('nama_aset', $request->input('nama_barang', '-')));
        $stokObj = null;
        if (in_array($jenis, ['permintaan', 'lainnya_stok'], true) && ! $asetObj && Schema::hasTable('data_stoks')) {
            $reqStokId = $request->input('data_stok_id', $request->input('stok_id'));
            if (! empty($reqStokId)) {
                $stokObj = DataStok::find((int) $reqStokId);
            } elseif ($namaBarangInput !== '' && $namaBarangInput !== '-') {
                $stokObj = DataStok::whereRaw('LOWER(TRIM(nama_barang)) = ?', [mb_strtolower($namaBarangInput)])->first();
            }
        }

        $kodeAset = $asetObj
            ? $asetObj->kode_aset
            : trim(str_replace('Kode:', '', (string) $request->input('kode_aset', $stokObj ? ('STK-'.str_pad((string) $stokObj->id, 3, '0', STR_PAD_LEFT)) : '-')));
        $namaAset = $asetObj
            ? ($asetObj->item->nama_aset ?? '-')
            : ($stokObj && ($namaBarangInput === '' || $namaBarangInput === '-') ? $stokObj->nama_barang : ($namaBarangInput !== '' ? $namaBarangInput : '-'));
        $kategoriInput = trim((string) $request->input('kategori', $request->input('kategori_nama', '')));
        $kategoriNama = $asetObj
            ? ($asetObj->kategori->nama_kategori ?? '-')
            : ($kategoriInput !== '' ? $kategoriInput : ($stokObj ? 'Data Stok' : '-'));
        $satuanVal = trim((string) $request->input('satuan', $stokObj ? (string) $stokObj->satuan : ''));
        if ($satuanVal === '') {
            $satuanVal = $stokObj ? (string) ($stokObj->satuan ?: '-') : '-';
        }
        $cabangAsalInput = trim((string) $request->input('cabang_asal', ''));
        $cabangAsal = $asetObj
            ? ($asetObj->cabang->nama_cabang ?? ($asetObj->lokasi_saat_ini ?? '-'))
            : ($cabangAsalInput !== '' && $cabangAsalInput !== '-'
                ? $cabangAsalInput
                : ($cabangAsalObj ? $cabangAsalObj->nama_cabang : ($cabangInputNama !== '' ? $cabangInputNama : '-')));
        $ruanganAsal = $request->filled('ruangan_asal')
            ? DetailAset::normalisasiRuangan($request->input('ruangan_asal'))
            : ($asetObj
                ? DetailAset::normalisasiRuangan($asetObj->Ruangan)
                : DetailAset::normalisasiRuangan($request->input('lokasi', '-')));

        $cabangTujuanNama = $cabangTujuanObj
            ? $cabangTujuanObj->nama_cabang
            : trim((string) $request->input('cabang_tujuan', $cabangAsal));
        $ruanganTujuan = DetailAset::normalisasiRuangan($request->input('ruangan_tujuan', $ruanganAsal));

        if ($jenis === 'perpindahan') {
            $isAntarCabang = $cabangTujuanNama !== '' && $cabangTujuanNama !== '-'
                && mb_strtolower($cabangTujuanNama, 'UTF-8') !== mb_strtolower((string) $cabangAsal, 'UTF-8');

            if ($ruanganTujuan === '-' || $ruanganTujuan === '') {
                if ($isAntarCabang) {
                    $ruanganTujuan = 'Kantor Cabang '.$cabangTujuanNama;
                } else {
                    return response()->json([
                        'status' => 'error',
                        'success' => false,
                        'message' => 'Ruangan tujuan baru wajib dipilih untuk pengajuan perpindahan.',
                    ], 422);
                }
            }
        }

        $savedFileName = null;
        $originalFileName = null;

        $dirLampiran = public_path('lampiran_pengajuan');
        if (! is_dir($dirLampiran)) {
            @mkdir($dirLampiran, 0775, true);
        }

        $fileObj = null;
        foreach (['file_lampiran', 'lampiran', 'file', 'foto', 'image', 'bukti', 'attachment'] as $fieldKey) {
            if ($request->hasFile($fieldKey)) {
                $fileObj = $request->file($fieldKey);
                break;
            }
        }

        $rawB64Input = '';
        foreach (['file_base64', 'lampiran_base64', 'foto_base64', 'image_base64'] as $b64Key) {
            if ($request->filled($b64Key)) {
                $rawB64Input = (string) $request->input($b64Key);
                break;
            }
        }

        if ($fileObj) {
            $uploadError = FileUploadSecurity::validateUploadedFile(
                $fileObj,
                FileUploadSecurity::ALLOWED_EXTENSIONS
            );
            if ($uploadError !== null) {
                return response()->json([
                    'status' => 'error',
                    'success' => false,
                    'message' => $uploadError,
                ], 422);
            }
            $originalFileName = basename((string) $fileObj->getClientOriginalName());
            $ext = strtolower((string) $fileObj->getClientOriginalExtension());
            if (in_array($ext, FileUploadSecurity::IMAGE_EXTENSIONS, true) && function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
                $rawImgBytes = (string) @file_get_contents($fileObj->getRealPath());
                $gdImg = $rawImgBytes !== '' ? @imagecreatefromstring($rawImgBytes) : false;
                if ($gdImg === false) {
                    return response()->json([
                        'status' => 'error',
                        'success' => false,
                        'message' => 'Sistem Keamanan: File gambar lampiran rusak atau bukan gambar yang valid.',
                    ], 422);
                }
                if (function_exists('imagepalettetotruecolor')) {
                    @imagepalettetotruecolor($gdImg);
                }
                $savedFileName = FileUploadSecurity::generateSafeFilename('webp');
                @imagewebp($gdImg, $dirLampiran.DIRECTORY_SEPARATOR.$savedFileName, 82);
                @imagedestroy($gdImg);
            } else {
                $savedFileName = FileUploadSecurity::generateSafeFilename($ext);
                $fileObj->move($dirLampiran, $savedFileName);
            }
        } elseif ($rawB64Input !== '') {
            $rawB64 = $rawB64Input;
            if (str_contains($rawB64, ',')) {
                $rawB64 = substr($rawB64, strpos($rawB64, ',') + 1);
            }
            $rawB64 = preg_replace('/\s+/', '', $rawB64);
            $decodedBytes = base64_decode((string) $rawB64, true);
            $originalFileName = basename(trim((string) $request->input('file_name', $request->input('lampiran_nama', 'lampiran_pengajuan.jpg'))) ?: 'lampiran_pengajuan.jpg');

            if ($decodedBytes === false || $decodedBytes === '') {
                return response()->json([
                    'status' => 'error',
                    'success' => false,
                    'message' => 'Format lampiran base64 tidak valid atau kosong.',
                ], 422);
            }

            $uploadError = FileUploadSecurity::validateRawUpload(
                $originalFileName,
                $decodedBytes,
                FileUploadSecurity::ALLOWED_EXTENSIONS
            );
            if ($uploadError !== null) {
                return response()->json([
                    'status' => 'error',
                    'success' => false,
                    'message' => $uploadError,
                ], 422);
            }

            $ext = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION));
            if (in_array($ext, FileUploadSecurity::IMAGE_EXTENSIONS, true) && function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
                $gdImg = @imagecreatefromstring($decodedBytes);
                if ($gdImg === false) {
                    return response()->json([
                        'status' => 'error',
                        'success' => false,
                        'message' => 'Sistem Keamanan: File gambar base64 rusak atau bukan gambar yang valid.',
                    ], 422);
                }
                if (function_exists('imagepalettetotruecolor')) {
                    @imagepalettetotruecolor($gdImg);
                }
                $savedFileName = FileUploadSecurity::generateSafeFilename('webp');
                @imagewebp($gdImg, $dirLampiran.DIRECTORY_SEPARATOR.$savedFileName, 82);
                @imagedestroy($gdImg);
            } else {
                $savedFileName = FileUploadSecurity::generateSafeFilename($ext);
                @file_put_contents($dirLampiran.DIRECTORY_SEPARATOR.$savedFileName, $decodedBytes);
            }
        }

        $pemohonNama = trim((string) $request->input('pemohon', $request->input('nama_user', 'User Mobile'))) ?: 'User Mobile';
        $userIdVal = $request->filled('user_id') && (int) $request->input('user_id') > 0
            ? (int) $request->input('user_id')
            : null;

        // Dukungan multi-item sekaligus untuk Pengajuan Data Stok (permintaan / lainnya_stok)
        $rawItemsApi = $request->input('items');
        if (is_string($rawItemsApi) && trim($rawItemsApi) !== '') {
            $decodedItems = json_decode($rawItemsApi, true);
            if (is_array($decodedItems)) {
                $rawItemsApi = $decodedItems;
            }
        }
        if (in_array($jenis, ['permintaan', 'lainnya_stok'], true) && is_array($rawItemsApi) && count($rawItemsApi) > 0) {
            $batchSiap = [];
            $totalDimintaPerStok = [];

            foreach (array_values($rawItemsApi) as $idxItem => $itemRow) {
                if (! is_array($itemRow)) {
                    continue;
                }
                $itemStokId = $itemRow['data_stok_id'] ?? ($itemRow['stok_id'] ?? null);
                $itemNama = trim((string) ($itemRow['nama_barang'] ?? ($itemRow['nama_aset'] ?? '')));
                $itemJumlah = max(1, (int) ($itemRow['unit_jumlah'] ?? ($itemRow['jumlah'] ?? 1)));
                $itemSatuan = trim((string) ($itemRow['satuan'] ?? ''));
                $itemKet = trim((string) ($itemRow['keterangan'] ?? ''));

                $itemStokObj = null;
                if (Schema::hasTable('data_stoks')) {
                    if (! empty($itemStokId)) {
                        $itemStokObj = DataStok::find((int) $itemStokId);
                    } elseif ($itemNama !== '' && $itemNama !== '-') {
                        $itemStokObj = DataStok::whereRaw('LOWER(TRIM(nama_barang)) = ?', [mb_strtolower($itemNama)])->first();
                    }
                }
                if ($itemNama === '' && $itemStokObj) {
                    $itemNama = (string) $itemStokObj->nama_barang;
                }
                if ($itemNama === '') {
                    return response()->json([
                        'status' => 'error',
                        'success' => false,
                        'message' => 'Nama barang pada item ke-'.($idxItem + 1).' wajib diisi.',
                    ], 422);
                }
                if ($itemSatuan === '' && $itemStokObj) {
                    $itemSatuan = (string) ($itemStokObj->satuan ?: '-');
                }
                if ($itemSatuan === '') {
                    $itemSatuan = '-';
                }

                // Revisi: Pengajuan permintaan stok diperbolehkan melebihi stok tersedia;
                // Admin yang akan menentukan jumlah barang yang disetujui saat ACC.
                if ($jenis === 'permintaan' && $itemStokObj) {
                    $sid = (int) $itemStokObj->id;
                    $totalDimintaPerStok[$sid] = ($totalDimintaPerStok[$sid] ?? 0) + $itemJumlah;
                }

                $itemNilai = max(0, (float) preg_replace('/[^0-9.]/', '', (string) ($itemRow['nilai_estimasi'] ?? 0)));
                if ($itemNilai <= 0 && $itemStokObj) {
                    $itemNilai = (float) $itemStokObj->harga * $itemJumlah;
                }

                $batchSiap[] = [
                    'stok_obj' => $itemStokObj,
                    'nama_aset' => $itemNama,
                    'unit_jumlah' => $itemJumlah,
                    'satuan' => $itemSatuan,
                    'nilai_estimasi' => $itemNilai,
                    'keterangan' => $itemKet,
                ];
            }

            if (empty($batchSiap)) {
                return response()->json([
                    'status' => 'error',
                    'success' => false,
                    'message' => 'Minimal 1 item barang stok wajib dikirim.',
                ], 422);
            }

            $ketUmum = trim((string) $request->input('keterangan', '-')) ?: '-';
            $prefixNomor = self::PREFIX_NOMOR[$jenis] ?? 'PRM';
            $tglPengajuanApi = $request->filled('tanggal_pengajuan') ? $request->input('tanggal_pengajuan') : date('Y-m-d');

            $createdRows = DB::transaction(function () use (
                $batchSiap,
                $prefixNomor,
                $jenis,
                $userIdVal,
                $pemohonNama,
                $cabangAsal,
                $ruanganAsal,
                $cabangTujuanObj,
                $cabangTujuanNama,
                $ruanganTujuan,
                $tglPengajuanApi,
                $ketUmum,
                $savedFileName,
                $originalFileName,
                $request
            ) {
                $urutanBatch = Schema::hasTable('pengajuan_asets') ? ((int) DB::table('pengajuan_asets')->max('id')) : 0;
                $hasil = [];

                foreach ($batchSiap as $entry) {
                    $urutanBatch++;
                    $noItem = sprintf('%s-%s-%04d', $prefixNomor, date('Ymd'), $urutanBatch);
                    /** @var DataStok|null $sObj */
                    $sObj = $entry['stok_obj'];
                    $ketBaris = $entry['keterangan'] !== ''
                        ? ($ketUmum !== '-' ? ($entry['keterangan'].' — '.$ketUmum) : $entry['keterangan'])
                        : $ketUmum;

                    $rowInsert = [
                        'nomor_pengajuan' => $noItem,
                        'jenis' => $jenis,
                        'user_id' => $userIdVal,
                        'aset_id' => null,
                        'data_stok_id' => $sObj ? $sObj->id : null,
                        'kode_aset' => $sObj ? ('STK-'.str_pad((string) $sObj->id, 3, '0', STR_PAD_LEFT)) : 'STK-UMUM',
                        'nama_aset' => $entry['nama_aset'],
                        'kategori_nama' => 'Data Stok',
                        'unit_jumlah' => $entry['unit_jumlah'],
                        'satuan' => $entry['satuan'],
                        'pemohon' => $pemohonNama,
                        'divisi' => trim((string) $request->input('divisi', '-')) ?: '-',
                        'cabang_asal' => $cabangAsal !== '' ? $cabangAsal : '-',
                        'ruangan_asal' => $ruanganAsal,
                        'cabang_tujuan_id' => $cabangTujuanObj ? $cabangTujuanObj->id : null,
                        'cabang_tujuan' => $cabangTujuanNama !== '' ? $cabangTujuanNama : '-',
                        'ruangan_tujuan' => $ruanganTujuan,
                        'penanggung_jawab_baru' => trim((string) $request->input('penanggung_jawab_baru', '-')) ?: '-',
                        'tanggal_pengajuan' => $tglPengajuanApi,
                        'tanggal_selesai' => $request->filled('tanggal_selesai') ? $request->input('tanggal_selesai') : null,
                        'metode_peleburan' => '-',
                        'nilai_estimasi' => $entry['nilai_estimasi'],
                        'no_berita_acara' => trim((string) $request->input('no_berita_acara', '-')) ?: '-',
                        'teknisi' => '-',
                        'prioritas' => trim((string) $request->input('prioritas', 'Normal')) ?: 'Normal',
                        'keterangan' => $ketBaris,
                        'lampiran' => $savedFileName,
                        'lampiran_nama' => $originalFileName,
                        'catatan_admin' => null,
                        'sumber' => 'User Mobile',
                        'status' => 'Menunggu',
                        'stok_sudah_dipotong' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    $idNew = DB::table('pengajuan_asets')->insertGetId($rowInsert);
                    $hasil[] = $this->mapRowForMobile((object) array_merge(['id' => $idNew], $rowInsert));
                }

                return $hasil;
            });

            return response()->json([
                'status' => 'success',
                'success' => true,
                'total_item' => count($createdRows),
                'message' => count($createdRows).' item '.(self::LABEL_JENIS[$jenis] ?? 'Pengajuan Data Stok').' berhasil dikirim.',
                'data' => $createdRows[0],
                'items' => $createdRows,
            ], 201);
        }

        $unitJumlah = max(1, (int) $request->input('unit_jumlah', $request->input('jumlah', 1)));
        // Revisi: Pengajuan permintaan stok boleh melebihi stok tersedia; Admin menentukan jumlah ACC.
        $nilaiEstimasi = max(0, (float) preg_replace('/[^0-9.]/', '', (string) $request->input('nilai_estimasi', 0)));
        if ($nilaiEstimasi <= 0 && $stokObj) {
            $nilaiEstimasi = (float) $stokObj->harga * $unitJumlah;
        }

        $keteranganInput = trim((string) $request->input('keterangan', '-')) ?: '-';

        $dataSimpan = [
            'nomor_pengajuan' => $nomorPengajuan,
            'jenis' => $jenis,
            'user_id' => $userIdVal,
            'aset_id' => $asetObj ? $asetObj->aset_id : null,
            'data_stok_id' => $stokObj ? $stokObj->id : null,
            'kode_aset' => $kodeAset !== '' ? $kodeAset : '-',
            'nama_aset' => $namaAset !== '' ? $namaAset : '-',
            'kategori_nama' => $kategoriNama !== '' ? $kategoriNama : '-',
            'unit_jumlah' => $unitJumlah,
            'satuan' => $satuanVal,
            'pemohon' => $pemohonNama,
            'divisi' => trim((string) $request->input('divisi', '-')) ?: '-',
            'cabang_asal' => $cabangAsal !== '' ? $cabangAsal : '-',
            'ruangan_asal' => $ruanganAsal,
            'cabang_tujuan_id' => $cabangTujuanObj ? $cabangTujuanObj->id : ($asetObj ? $asetObj->cabang_id : null),
            'cabang_tujuan' => $cabangTujuanNama !== '' ? $cabangTujuanNama : '-',
            'ruangan_tujuan' => $ruanganTujuan,
            'penanggung_jawab_baru' => trim((string) $request->input('penanggung_jawab_baru', '-')) ?: '-',
            'tanggal_pengajuan' => $request->filled('tanggal_pengajuan') ? $request->input('tanggal_pengajuan') : date('Y-m-d'),
            'tanggal_selesai' => $request->filled('tanggal_selesai') ? $request->input('tanggal_selesai') : null,
            'metode_peleburan' => trim((string) $request->input('metode_peleburan', '-')) ?: '-',
            'nilai_estimasi' => $nilaiEstimasi,
            'no_berita_acara' => trim((string) $request->input('no_berita_acara', '-')) ?: '-',
            'teknisi' => trim((string) $request->input('teknisi', '-')) ?: '-',
            'prioritas' => trim((string) $request->input('prioritas', 'Normal')) ?: 'Normal',
            'keterangan' => $keteranganInput,
            'lampiran' => $savedFileName,
            'lampiran_nama' => $originalFileName,
            'catatan_admin' => null,
            'sumber' => 'User Mobile',
            'status' => 'Menunggu',
            'stok_sudah_dipotong' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $idBaru = DB::table('pengajuan_asets')->insertGetId($dataSimpan);
        $rowObj = (object) array_merge(['id' => $idBaru], $dataSimpan);

        return response()->json([
            'status' => 'success',
            'success' => true,
            'message' => (self::LABEL_JENIS[$jenis] ?? 'Pengajuan').' berhasil dikirim ('.$nomorPengajuan.').',
            'data' => $this->mapRowForMobile($rowObj),
        ], 201);
    }

    public function apiPermintaanStok(Request $request)
    {
        $request->merge(['jenis' => 'permintaan']);

        return $this->apiIndex($request);
    }

    public function apiStorePermintaanStok(Request $request)
    {
        $request->merge(['jenis' => 'permintaan']);

        return $this->apiStore($request);
    }

    public function viewLampiran(Request $request, $filename)
    {
        $cleanName = basename(rawurldecode((string) $filename));
        $candidates = [
            public_path('lampiran_pengajuan'.DIRECTORY_SEPARATOR.$cleanName),
            storage_path('app'.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'lampiran_pengajuan'.DIRECTORY_SEPARATOR.$cleanName),
            public_path('lampiran_aset'.DIRECTORY_SEPARATOR.$cleanName),
        ];

        $filePath = null;
        foreach ($candidates as $cand) {
            if (is_file($cand)) {
                $filePath = $cand;
                break;
            }
        }

        if (! $filePath) {
            abort(404, 'File lampiran tidak ditemukan.');
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'bmp' => 'image/bmp',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
        $mime = $mimeMap[$ext] ?? 'application/octet-stream';
        $safeInlineExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'pdf'];
        $canInline = in_array($ext, $safeInlineExts, true) && ! $request->boolean('download');
        $fileSize = @filesize($filePath);
        $disposition = $canInline ? 'inline' : 'attachment';

        $headers = [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition.'; filename="'.$cleanName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox;",
            'Cache-Control' => 'private, max-age=3600',
        ];
        if ($fileSize !== false && $fileSize > 0) {
            $headers['Content-Length'] = (string) $fileSize;
        }

        return response()->stream(function () use ($filePath) {
            $stream = @fopen($filePath, 'rb');
            if ($stream !== false) {
                while (! feof($stream)) {
                    echo fread($stream, 65536);
                    flush();
                }
                fclose($stream);
            } else {
                $content = @file_get_contents($filePath);
                if ($content !== false) {
                    echo $content;
                }
            }
        }, 200, $headers);
    }

    private function mapRowForMobile(object $r): array
    {
        $jenis = strtolower((string) ($r->jenis ?? 'peminjaman'));
        $ruangAsal = $r->ruangan_asal ?? '-';
        $ruangTujuan = $r->ruangan_tujuan ?? '-';
        $cabAsal = $r->cabang_asal ?? '-';
        $cabTujuan = ($r->cabang_tujuan && $r->cabang_tujuan !== '-') ? $r->cabang_tujuan : $cabAsal;

        if ($jenis === 'perpindahan') {
            $isAntarCabang = $cabAsal !== '-' && $cabTujuan !== '-'
                && mb_strtolower(trim((string) $cabAsal), 'UTF-8') !== mb_strtolower(trim((string) $cabTujuan), 'UTF-8');
            $lokasiDisplay = $isAntarCabang
                ? "{$cabAsal} ({$ruangAsal}) → {$cabTujuan} ({$ruangTujuan})"
                : "Ruang Lama: {$ruangAsal} → Ruang Baru: {$ruangTujuan} ({$cabAsal})";
        } else {
            $lokasiDisplay = $ruangAsal !== '-' ? "{$cabAsal} - {$ruangAsal}" : $cabAsal;
        }

        $lampiranUrl = ! empty($r->lampiran)
            ? url('/api/pengajuan/lampiran/'.rawurlencode($r->lampiran))
            : null;

        return [
            'id' => (int) $r->id,
            'nomor_pengajuan' => $r->nomor_pengajuan ?? '-',
            'user_id' => isset($r->user_id) ? (int) $r->user_id : null,
            'data_stok_id' => isset($r->data_stok_id) && $r->data_stok_id ? (int) $r->data_stok_id : null,
            'nama_user' => $r->pemohon ?? 'User Mobile',
            'kode_aset' => $r->kode_aset ?? '-',
            'nama_aset' => $r->nama_aset ?? '-',
            'kategori' => $r->kategori_nama ?? '-',
            'unit_jumlah' => isset($r->unit_jumlah) ? (int) $r->unit_jumlah : 1,
            'jumlah_disetujui' => (isset($r->jumlah_disetujui) && $r->jumlah_disetujui !== null) ? (int) $r->jumlah_disetujui : null,
            'satuan' => $r->satuan ?? '-',
            'nilai_estimasi' => isset($r->nilai_estimasi) ? (float) $r->nilai_estimasi : 0.0,
            'lokasi' => $lokasiDisplay,
            'cabang_asal' => $cabAsal,
            'ruangan_asal' => $ruangAsal,
            'cabang_tujuan' => $r->cabang_tujuan ?? $cabAsal,
            'ruangan_tujuan' => $ruangTujuan,
            'jenis_pengajuan' => $jenis,
            'keterangan' => $r->keterangan ?? '-',
            'lampiran' => $r->lampiran ?? null,
            'lampiran_nama' => $r->lampiran_nama ?? ($r->lampiran ?? null),
            'lampiran_url' => $lampiranUrl,
            'status' => $r->status ?? 'Menunggu',
            'keputusan_aset' => isset($r->keputusan_aset) && $r->keputusan_aset ? (string) $r->keputusan_aset : null,
            'alasan_penolakan' => $r->catatan_admin ?? null,
            'tanggal_pengajuan' => $r->tanggal_pengajuan ?? substr((string) ($r->created_at ?? date('Y-m-d')), 0, 10),
            'tanggal_respon' => isset($r->updated_at) ? substr((string) $r->updated_at, 0, 16) : null,
            'respon_oleh' => in_array(strtolower((string) ($r->status ?? '')), ['disetujui', 'ditolak', 'selesai'], true) ? 'Admin' : null,
        ];
    }

    private function catatRiwayat(string $aktivitas, string $modul = 'Pengajuan'): void
    {
        try {
            if (class_exists(RiwayatAktivitas::class)) {
                RiwayatAktivitas::create([
                    'user_id' => Auth::id(),
                    'aktivitas' => $aktivitas,
                    'modul' => $modul,
                    'status' => 'Berhasil',
                ]);
            }
        } catch (\Throwable $e) {
        }
    }
}
