<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\DataStok;
use App\Models\RiwayatAktivitas;
use App\Services\LaporanDataStokExcelExportService;
use App\Services\LaporanDataStokService;
use App\Support\RolePermission;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanDataStokController extends Controller
{
    public function __construct(
        private readonly LaporanDataStokService $laporanService,
        private readonly LaporanDataStokExcelExportService $excelExportService,
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $role = $user ? $user->role : null;
        $isMasterAdmin = RolePermission::isMasterAdmin($role);
        $bolehLihat = $isMasterAdmin || RolePermission::can($role, 'laporan_data_stok', 'view');

        if (! $bolehLihat && ($request->ajax() || $request->wantsJson())) {
            return RolePermission::denyResponse($request, 'Anda tidak memiliki izin melihat Laporan Data Stok. Hubungi Master Admin.');
        }

        $routeNames = $this->resolveRouteNames($isMasterAdmin);
        $filter = $this->ambilFilter($request);

        $daftarCabang = Schema::hasTable('cabangs')
            ? Cabang::orderBy('nama_cabang')->get(['id', 'nama_cabang'])
            : collect();
        $daftarStokMaster = Schema::hasTable('data_stoks')
            ? DataStok::orderBy('urutan')->orderBy('id')->get(['id', 'nama_barang', 'jumlah', 'satuan'])
            : collect();

        if (! $bolehLihat) {
            return view('laporan_data_stok', [
                'isMasterAdmin' => $isMasterAdmin,
                'routeName' => $routeNames['index'],
                'exportExcelUrl' => route($routeNames['excel']),
                'exportPdfUrl' => route($routeNames['pdf']),
                'storeUrl' => route($routeNames['store']),
                'statusBaseUrl' => url($isMasterAdmin ? '/masteradmin/laporan-data-stok' : '/admin/laporan-data-stok'),
                'filter' => $filter,
                'labelFilter' => $this->laporanService->buatDeskripsiFilter($filter),
                'ringkasan' => $this->laporanService->susunRingkasan(collect()),
                'permintaanRows' => new LengthAwarePaginator([], 0, 50, 1, ['path' => $request->url(), 'query' => $request->query()]),
                'daftarCabang' => $daftarCabang,
                'daftarStokMaster' => $daftarStokMaster,
                'daftarBarangOpsi' => collect(),
                'daftarTahun' => collect([(int) now()->year]),
            ]);
        }

        $semuaPermintaan = $this->laporanService->ambilDaftarPermintaan();
        $daftarTahun = $semuaPermintaan->pluck('tanggal_minta')
            ->map(fn ($t) => (int) substr((string) $t, 0, 4))
            ->push((int) now()->year, (int) $filter['tahun'])
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $daftarBarangOpsi = $semuaPermintaan->pluck('nama_barang')
            ->merge($daftarStokMaster->pluck('nama_barang'))
            ->map(fn ($b) => trim((string) $b))
            ->filter(fn ($b) => $b !== '' && $b !== '-')
            ->unique(fn ($b) => mb_strtolower($b))
            ->sort(fn ($a, $b) => strnatcasecmp($a, $b))
            ->values();

        $terfilter = $this->laporanService->terapkanFilter($semuaPermintaan, $filter)->values();
        $ringkasan = $this->laporanService->susunRingkasan($terfilter);

        $perPage = 50;
        $page = max(1, (int) $request->input('page', 1));
        $sliced = $terfilter->slice(($page - 1) * $perPage, $perPage)->values();
        $paginated = new LengthAwarePaginator(
            $sliced,
            $terfilter->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('laporan_data_stok', [
            'isMasterAdmin' => $isMasterAdmin,
            'routeName' => $routeNames['index'],
            'exportExcelUrl' => route($routeNames['excel']),
            'exportPdfUrl' => route($routeNames['pdf']),
            'storeUrl' => route($routeNames['store']),
            'statusBaseUrl' => url($isMasterAdmin ? '/masteradmin/laporan-data-stok' : '/admin/laporan-data-stok'),
            'filter' => $filter,
            'labelFilter' => $this->laporanService->buatDeskripsiFilter($filter),
            'ringkasan' => $ringkasan,
            'permintaanRows' => $paginated,
            'daftarCabang' => $daftarCabang,
            'daftarStokMaster' => $daftarStokMaster,
            'daftarBarangOpsi' => $daftarBarangOpsi,
            'daftarTahun' => $daftarTahun,
        ]);
    }

    public function store(Request $request)
    {
        if ($resp = $this->cekIzin($request, 'create', 'Anda tidak memiliki izin mencatat Pengajuan Permintaan Data Stok. Hubungi Master Admin.')) {
            return $resp;
        }

        AdminPengajuanController::pastikanTabelTersedia();

        $validated = $request->validate([
            'pemohon' => 'required|string|max:150',
            'divisi' => 'nullable|string|max:120',
            'cabang' => 'required|string|max:120',
            'data_stok_id' => 'nullable|integer',
            'nama_barang' => 'nullable|string|max:255',
            'unit_jumlah' => 'required|integer|min:1',
            'satuan' => 'nullable|string|max:50',
            'tanggal_pengajuan' => 'required|date',
            'prioritas' => 'nullable|string|max:40',
            'status' => 'nullable|string|in:Menunggu,Disetujui',
            'keterangan' => 'nullable|string|max:500',
        ], [
            'pemohon.required' => 'Nama pemohon wajib diisi.',
            'cabang.required' => 'Cabang pemohon wajib dipilih atau diisi.',
            'unit_jumlah.required' => 'Jumlah permintaan wajib diisi.',
            'unit_jumlah.min' => 'Jumlah permintaan minimal 1.',
            'tanggal_pengajuan.required' => 'Tanggal permintaan wajib diisi.',
        ]);

        $stokObj = null;
        if (! empty($validated['data_stok_id']) && Schema::hasTable('data_stoks')) {
            $stokObj = DataStok::find((int) $validated['data_stok_id']);
        }

        $namaBarang = trim((string) ($validated['nama_barang'] ?? ''));
        if ($namaBarang === '' && $stokObj) {
            $namaBarang = (string) $stokObj->nama_barang;
        }
        if ($namaBarang === '') {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Pilih atau ketik nama barang stok yang diminta.'], 422);
            }

            return redirect()->back()->withErrors(['nama_barang' => 'Pilih atau ketik nama barang stok yang diminta.'])->withInput();
        }

        if (! $stokObj && Schema::hasTable('data_stoks')) {
            $stokObj = DataStok::whereRaw('LOWER(TRIM(nama_barang)) = ?', [mb_strtolower($namaBarang)])->first();
        }

        $cabangNama = trim((string) $validated['cabang']);
        $cabangObj = Schema::hasTable('cabangs')
            ? Cabang::where('nama_cabang', $cabangNama)->first()
            : null;

        $satuan = trim((string) ($validated['satuan'] ?? ''));
        if ($satuan === '' && $stokObj) {
            $satuan = trim((string) ($stokObj->satuan ?? ''));
        }
        if ($satuan === '') {
            $satuan = '-';
        }

        $urutan = Schema::hasTable('pengajuan_asets') ? (((int) DB::table('pengajuan_asets')->max('id')) + 1) : 1;
        $nomorPengajuan = sprintf('PRM-%s-%04d', date('Ymd'), $urutan);
        $statusAwal = trim((string) ($validated['status'] ?? 'Menunggu')) ?: 'Menunggu';
        $roleUser = Auth::user()?->role;
        $isMaster = RolePermission::isMasterAdmin($roleUser);

        $dataInsert = [
            'nomor_pengajuan' => $nomorPengajuan,
            'jenis' => 'permintaan',
            'user_id' => Auth::id(),
            'aset_id' => null,
            'data_stok_id' => $stokObj ? $stokObj->id : null,
            'kode_aset' => $stokObj ? ('STK-'.str_pad((string) $stokObj->id, 3, '0', STR_PAD_LEFT)) : 'STK-UMUM',
            'nama_aset' => $namaBarang,
            'kategori_nama' => 'Data Stok',
            'unit_jumlah' => max(1, (int) $validated['unit_jumlah']),
            // total harga dikunci saat dicatat agar laporan lama tidak berubah ketika harga master diubah
            'nilai_estimasi' => (float) ($stokObj?->harga ?? 0) * max(1, (int) $validated['unit_jumlah']),
            'satuan' => $satuan,
            'pemohon' => trim((string) $validated['pemohon']),
            'divisi' => trim((string) ($validated['divisi'] ?? '-')) ?: '-',
            'cabang_asal' => $cabangNama,
            'ruangan_asal' => '-',
            'cabang_tujuan_id' => $cabangObj?->id,
            'cabang_tujuan' => $cabangNama,
            'ruangan_tujuan' => '-',
            'tanggal_pengajuan' => $validated['tanggal_pengajuan'],
            'prioritas' => trim((string) ($validated['prioritas'] ?? 'Normal')) ?: 'Normal',
            'keterangan' => trim((string) ($validated['keterangan'] ?? '-')) ?: '-',
            'sumber' => $isMaster ? 'Master Admin' : 'Admin Web',
            'status' => $statusAwal,
            'stok_sudah_dipotong' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $idBaru = DB::table('pengajuan_asets')->insertGetId($dataInsert);
        $rowObj = (object) array_merge(['id' => $idBaru], $dataInsert);
        $stokNote = AdminPengajuanController::terapkanPotongStokJikaPermintaanDisetujui($rowObj, $statusAwal);

        $satLabel = $satuan !== '-' ? (' '.$satuan) : '';
        $this->catatRiwayat(
            'Mencatat pengajuan permintaan stok "'.$namaBarang.'" ('.$dataInsert['unit_jumlah'].$satLabel.') oleh '.$dataInsert['pemohon'].' — Cabang '.$cabangNama.' ('.$nomorPengajuan.')'.($stokNote ? ' ['.$stokNote.']' : '')
        );

        $pesan = 'Pengajuan permintaan stok '.$nomorPengajuan.' berhasil dicatat.'.($stokNote ? ' '.$stokNote : '');
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'id' => $idBaru,
            ]);
        }

        return redirect()->back()->with('success', $pesan);
    }

    public function updateStatus(Request $request, $id)
    {
        $role = Auth::check() ? Auth::user()->role : null;
        $isMaster = RolePermission::isMasterAdmin($role);
        $bolehVerifikasi = $isMaster
            || RolePermission::can($role, 'laporan_data_stok', 'create')
            || RolePermission::can($role, 'pengajuan_permintaan', 'view');

        if (! $bolehVerifikasi) {
            return RolePermission::denyResponse($request, 'Anda tidak memiliki izin memverifikasi pengajuan permintaan stok. Hubungi Master Admin.');
        }

        AdminPengajuanController::pastikanTabelTersedia();
        $row = DB::table('pengajuan_asets')->where('id', $id)->first();
        if (! $row) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Data pengajuan permintaan tidak ditemukan.'], 404);
            }

            return redirect()->back()->withErrors(['permission' => 'Data pengajuan permintaan tidak ditemukan.']);
        }

        $statusBaru = ucfirst(strtolower(trim((string) $request->input('status', 'Disetujui'))));
        if (! in_array($statusBaru, ['Menunggu', 'Disetujui', 'Ditolak', 'Selesai'], true)) {
            $statusBaru = 'Disetujui';
        }
        $catatan = trim((string) $request->input('catatan_admin', $row->catatan_admin ?? ''));

        DB::table('pengajuan_asets')->where('id', $id)->update([
            'status' => $statusBaru,
            'catatan_admin' => $catatan !== '' ? $catatan : $row->catatan_admin,
            'updated_at' => now(),
        ]);

        $stokNote = AdminPengajuanController::terapkanPotongStokJikaPermintaanDisetujui($row, $statusBaru);
        $labelAksi = $statusBaru === 'Disetujui' ? 'Menyetujui (ACC)' : ($statusBaru === 'Ditolak' ? 'Menolak' : 'Menyelesaikan');
        $this->catatRiwayat(
            $labelAksi.' permintaan stok "'.($row->nama_aset ?: '-').'" dari '.($row->pemohon ?: 'User').' ('.$row->nomor_pengajuan.')'.($stokNote ? ' — '.$stokNote : '')
        );

        $pesan = 'Status permintaan '.$row->nomor_pengajuan.' diperbarui menjadi '.($statusBaru === 'Disetujui' ? 'Disetujui (ACC)' : $statusBaru).'.'.($stokNote ? ' '.$stokNote : '');
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'stok_note' => $stokNote,
            ]);
        }

        return redirect()->back()->with('success', $pesan);
    }

    public function exportExcel(Request $request)
    {
        if ($resp = $this->cekIzin($request, 'export', 'Anda tidak memiliki izin mengekspor Excel Laporan Data Stok. Hubungi Master Admin.', true)) {
            return $resp;
        }

        $filter = $this->ambilFilter($request);
        $rows = $this->laporanService->ambilDaftarPermintaan($filter);
        $ringkasan = $this->laporanService->susunRingkasan($rows);
        $labelFilter = $this->laporanService->buatDeskripsiFilter($filter);

        $spreadsheet = $this->excelExportService->buatSpreadsheet($rows, $ringkasan, [
            'pencetak' => Auth::user()->nama_lengkap ?? (Auth::user()->name ?? 'Admin'),
            'label_filter' => $labelFilter,
            'filter' => $filter,
        ]);

        $this->catatRiwayat(
            'Mencetak / mengekspor Excel Laporan Data Stok ('.$rows->count().' permintaan • '.$labelFilter.')'
        );

        $namaFile = $this->excelExportService->buatNamaFileExport();

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // [KUIZ-PDF] BACKEND: Ekspor PDF Laporan Data Stok (GET /masteradmin/laporan-data-stok/export-pdf atau /admin/laporan-data-stok/export-pdf)
    public function exportPdf(Request $request)
    {
        // [KUIZ-PDF] Cek izin permission 'export' untuk role Admin sebelum mengizinkan cetak PDF
        if ($resp = $this->cekIzin($request, 'export', 'Anda tidak memiliki izin mencetak PDF Laporan Data Stok. Hubungi Master Admin.', true)) {
            return $resp;
        }

        // [KUIZ-PDF] Ambil parameter filter aktif dari URL query string (q, cabang, barang, status, dari, sampai) agar isi PDF 100% sesuai tampilan tabel
        $isMasterAdmin = RolePermission::isMasterAdmin(Auth::user()?->role);
        $filter = $this->ambilFilter($request);
        $rows = $this->laporanService->ambilDaftarPermintaan($filter);
        $ringkasan = $this->laporanService->susunRingkasan($rows);
        $labelFilter = $this->laporanService->buatDeskripsiFilter($filter);
        $pencetak = Auth::user()->nama_lengkap ?? (Auth::user()->name ?? 'Admin');

        // [KUIZ-PDF] Catat audit trail ke tabel riwayat_aktivitas setiap kali user mencetak PDF
        $this->catatRiwayat(
            'Mencetak PDF Laporan Data Stok ('.$rows->count().' permintaan • '.$labelFilter.')'
        );

        // [KUIZ-PDF] Render view cetak resmi 'laporan_data_stok_pdf.blade.php' (format A4 Landscape via CSS @media print + window.print())
        return view('laporan_data_stok_pdf', [
            'isMasterAdmin' => $isMasterAdmin,
            'backUrl' => route($isMasterAdmin ? 'laporan_stok.index' : 'admin.laporan_stok.index', $request->only(['q', 'cabang', 'barang', 'status', 'dari', 'sampai', 'tahun', 'bulan', 'minggu', 'cakupan'])),
            'rows' => $rows,
            'ringkasan' => $ringkasan,
            'filter' => $filter,
            'labelFilter' => $labelFilter,
            'pencetak' => $pencetak,
            'autoPrint' => $request->boolean('autoprint'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function ambilFilter(Request $request): array
    {
        $dari = $this->laporanService->normalisasiTanggal((string) $request->input('dari', ''));
        $sampai = $this->laporanService->normalisasiTanggal((string) $request->input('sampai', ''));

        if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $tahun = $this->angkaDalamRentang($request->input('tahun'), 2000, 2100);
        $bulan = $this->angkaDalamRentang($request->input('bulan'), 1, 12);
        $minggu = $this->angkaDalamRentang($request->input('minggu'), 1, 5);

        // pilihan tahun / bulan / minggu lebih diutamakan daripada isian tanggal manual
        [$dari, $sampai] = $this->laporanService->rentangPeriode($tahun, $bulan, $minggu) ?? [$dari, $sampai];

        return [
            'q' => trim((string) $request->input('q', '')),
            'cabang' => trim((string) $request->input('cabang', '')),
            'barang' => trim((string) $request->input('barang', '')),
            'status' => trim((string) $request->input('status', '')),
            'dari' => $dari,
            'sampai' => $sampai,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'minggu' => $minggu,
            'cakupan' => trim((string) $request->input('cakupan', 'semua')) ?: 'semua',
        ];
    }

    private function angkaDalamRentang(mixed $nilai, int $minimal, int $maksimal): string
    {
        $angka = filter_var($nilai, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimal, 'max_range' => $maksimal]]);

        return $angka === false ? '' : (string) $angka;
    }

    /**
     * @return array{index: string, excel: string, pdf: string, store: string}
     */
    private function resolveRouteNames(bool $isMasterAdmin): array
    {
        if ($isMasterAdmin) {
            return [
                'index' => 'laporan_stok.index',
                'excel' => 'laporan_stok.export.excel',
                'pdf' => 'laporan_stok.export.pdf',
                'store' => 'laporan_stok.store',
            ];
        }

        return [
            'index' => 'admin.laporan_stok.index',
            'excel' => 'admin.laporan_stok.export.excel',
            'pdf' => 'admin.laporan_stok.export.pdf',
            'store' => 'admin.laporan_stok.store',
        ];
    }

    private function cekIzin(Request $request, string $aksi, string $pesan, bool $redirectToIndexOnNonAjax = false)
    {
        $role = Auth::check() ? Auth::user()->role : null;
        if (! RolePermission::isMasterAdmin($role) && ! RolePermission::can($role, 'laporan_data_stok', $aksi)) {
            if ($redirectToIndexOnNonAjax && ! $request->ajax() && ! $request->wantsJson() && ! $request->expectsJson()) {
                $routeName = RolePermission::isMasterAdmin($role) ? 'laporan_stok.index' : 'admin.laporan_stok.index';

                return redirect()->route($routeName)->withErrors(['permission' => $pesan]);
            }

            return RolePermission::denyResponse($request, $pesan);
        }

        return null;
    }

    private function catatRiwayat(string $aktivitas, string $status = 'Berhasil'): void
    {
        if (! class_exists(RiwayatAktivitas::class)) {
            return;
        }
        try {
            RiwayatAktivitas::create([
                'user_id' => Auth::id(),
                'aktivitas' => $aktivitas,
                'modul' => 'Laporan Data Stok',
                'status' => $status,
            ]);
        } catch (\Throwable $e) {
        }
    }
}
