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

        Cabang::pastikanHeadOfficeSelaras();
        DataStok::selaraskanNamaStokResmi();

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
        Cabang::pastikanHeadOfficeSelaras();
        DataStok::selaraskanNamaStokResmi();

        $rawItems = $request->input('items');
        $isMultiInput = is_array($rawItems) && count($rawItems) > 0;

        $rules = [
            'pemohon' => 'nullable|string|max:150',
            'divisi' => 'nullable|string|max:120',
            'cabang' => 'required|string|max:120',
            'tanggal_pengajuan' => 'required|date',
            'prioritas' => 'nullable|string|max:40',
            'status' => 'nullable|string|in:Menunggu,Disetujui',
            'keterangan' => 'nullable|string|max:500',
        ];

        if ($isMultiInput) {
            $rules['items'] = 'required|array|min:1';
            $rules['items.*.data_stok_id'] = 'nullable|integer';
            $rules['items.*.nama_barang'] = 'nullable|string|max:255';
            $rules['items.*.unit_jumlah'] = 'required|integer|min:1';
            $rules['items.*.satuan'] = 'nullable|string|max:50';
        } else {
            $rules['data_stok_id'] = 'nullable|integer';
            $rules['nama_barang'] = 'nullable|string|max:255';
            $rules['unit_jumlah'] = 'required|integer|min:1';
            $rules['satuan'] = 'nullable|string|max:50';
        }

        $validated = $request->validate($rules, [
            'cabang.required' => 'Cabang wajib dipilih atau diisi.',
            'unit_jumlah.required' => 'Jumlah permintaan wajib diisi.',
            'unit_jumlah.min' => 'Jumlah permintaan minimal 1.',
            'items.required' => 'Tambahkan minimal 1 item barang stok.',
            'items.*.unit_jumlah.required' => 'Jumlah permintaan pada setiap item wajib diisi.',
            'items.*.unit_jumlah.min' => 'Jumlah permintaan pada setiap item minimal 1.',
            'tanggal_pengajuan.required' => 'Tanggal permintaan wajib diisi.',
        ]);

        $daftarInputItem = $isMultiInput
            ? array_values($validated['items'])
            : [[
                'data_stok_id' => $validated['data_stok_id'] ?? null,
                'nama_barang' => $validated['nama_barang'] ?? null,
                'unit_jumlah' => $validated['unit_jumlah'],
                'satuan' => $validated['satuan'] ?? null,
            ]];

        $daftarItemSiap = [];
        foreach ($daftarInputItem as $idx => $itemIn) {
            $stokObj = null;
            if (! empty($itemIn['data_stok_id']) && Schema::hasTable('data_stoks')) {
                $stokObj = DataStok::find((int) $itemIn['data_stok_id']);
            }

            $namaBarang = trim((string) ($itemIn['nama_barang'] ?? ''));
            if ($namaBarang === '' && $stokObj) {
                $namaBarang = (string) $stokObj->nama_barang;
            }
            if ($namaBarang === '') {
                $errMsg = 'Pilih atau ketik nama barang stok pada baris ke-'.($idx + 1).'.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $errMsg], 422);
                }

                return redirect()->back()->withErrors(['nama_barang' => $errMsg])->withInput();
            }

            if (! $stokObj && Schema::hasTable('data_stoks')) {
                $stokObj = DataStok::whereRaw('LOWER(TRIM(nama_barang)) = ?', [mb_strtolower($namaBarang)])->first();
            }

            $satuan = trim((string) ($itemIn['satuan'] ?? ''));
            if ($satuan === '' && $stokObj) {
                $satuan = trim((string) ($stokObj->satuan ?? ''));
            }
            if ($satuan === '') {
                $satuan = '-';
            }

            $daftarItemSiap[] = [
                'stok_obj' => $stokObj,
                'nama_barang' => $namaBarang,
                'unit_jumlah' => max(1, (int) ($itemIn['unit_jumlah'] ?? 1)),
                'satuan' => $satuan,
            ];
        }

        $cabangNama = Cabang::normalisasiNama((string) $validated['cabang']);
        $cabangObj = Schema::hasTable('cabangs')
            ? Cabang::whereRaw('LOWER(TRIM(nama_cabang)) = ?', [mb_strtolower($cabangNama, 'UTF-8')])->first()
            : null;
        if ($cabangObj) {
            $cabangNama = (string) $cabangObj->nama_cabang;
        }

        $statusAwal = trim((string) ($validated['status'] ?? 'Menunggu')) ?: 'Menunggu';

        // Revisi 1: Ketika stok barang 0, tidak bisa langsung ACC (Disetujui)
        if ($statusAwal === 'Disetujui') {
            foreach ($daftarItemSiap as $cekItem) {
                $sObjCek = $cekItem['stok_obj'];
                if ($sObjCek && (int) $sObjCek->jumlah <= 0) {
                    $errStokNol = 'Tidak dapat di-ACC: Stok barang "'.$sObjCek->nama_barang.'" saat ini 0 (habis). Silakan restok terlebih dahulu atau simpan sebagai Menunggu.';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $errStokNol, 'stok_kosong' => true], 422);
                    }

                    return redirect()->back()->withErrors(['status' => $errStokNol])->withInput();
                }
            }
        }

        $roleUser = Auth::user()?->role;
        $isMaster = RolePermission::isMasterAdmin($roleUser);
        // Revisi 2: Permintaan dari cabang dipatenkan dengan cabang saja tanpa pilihan pemohon terpisah
        $pemohonInput = trim((string) ($validated['pemohon'] ?? ''));
        $pemohonNama = $pemohonInput !== '' ? $pemohonInput : $cabangNama;
        $divisiNama = trim((string) ($validated['divisi'] ?? '-')) ?: '-';
        $prioritasNama = trim((string) ($validated['prioritas'] ?? 'Normal')) ?: 'Normal';
        $keteranganTeks = trim((string) ($validated['keterangan'] ?? '-')) ?: '-';

        $hasilSimpan = DB::transaction(function () use (
            $daftarItemSiap,
            $cabangNama,
            $cabangObj,
            $statusAwal,
            $isMaster,
            $pemohonNama,
            $divisiNama,
            $prioritasNama,
            $keteranganTeks,
            $validated
        ) {
            $urutan = Schema::hasTable('pengajuan_asets') ? ((int) DB::table('pengajuan_asets')->max('id')) : 0;
            $ids = [];
            $nomors = [];
            $notes = [];
            $ringkasanBarang = [];

            foreach ($daftarItemSiap as $entry) {
                $urutan++;
                $nomorPengajuan = sprintf('PRM-%s-%04d', date('Ymd'), $urutan);
                /** @var DataStok|null $stokObj */
                $stokObj = $entry['stok_obj'];
                $namaBarang = $entry['nama_barang'];
                $unitJumlah = $entry['unit_jumlah'];
                $satuan = $entry['satuan'];

                $dataInsert = [
                    'nomor_pengajuan' => $nomorPengajuan,
                    'jenis' => 'permintaan',
                    'user_id' => Auth::id(),
                    'aset_id' => null,
                    'data_stok_id' => $stokObj ? $stokObj->id : null,
                    'kode_aset' => $stokObj ? ('STK-'.str_pad((string) $stokObj->id, 3, '0', STR_PAD_LEFT)) : 'STK-UMUM',
                    'nama_aset' => $namaBarang,
                    'kategori_nama' => 'Data Stok',
                    'unit_jumlah' => $unitJumlah,
                    'jumlah_disetujui' => $statusAwal === 'Disetujui' ? $unitJumlah : null,
                    'nilai_estimasi' => (float) ($stokObj?->harga ?? 0) * $unitJumlah,
                    'satuan' => $satuan,
                    'pemohon' => $pemohonNama,
                    'divisi' => $divisiNama,
                    'cabang_asal' => $cabangNama,
                    'ruangan_asal' => '-',
                    'cabang_tujuan_id' => $cabangObj?->id,
                    'cabang_tujuan' => $cabangNama,
                    'ruangan_tujuan' => '-',
                    'tanggal_pengajuan' => $validated['tanggal_pengajuan'],
                    'prioritas' => $prioritasNama,
                    'keterangan' => $keteranganTeks,
                    'sumber' => $isMaster ? 'Master Admin' : 'Admin Web',
                    'status' => $statusAwal,
                    'stok_sudah_dipotong' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                $idBaru = DB::table('pengajuan_asets')->insertGetId($dataInsert);
                $rowObj = (object) array_merge(['id' => $idBaru], $dataInsert);
                $stokNote = AdminPengajuanController::terapkanPotongStokJikaPermintaanDisetujui($rowObj, $statusAwal);

                $ids[] = $idBaru;
                $nomors[] = $nomorPengajuan;
                if ($stokNote) {
                    $notes[] = $stokNote;
                }
                $satLabel = $satuan !== '-' ? (' '.$satuan) : '';
                $ringkasanBarang[] = $namaBarang.' ('.$unitJumlah.$satLabel.')';
            }

            return [
                'ids' => $ids,
                'nomors' => $nomors,
                'notes' => $notes,
                'ringkasan_barang' => $ringkasanBarang,
            ];
        });

        $jmlItem = count($hasilSimpan['ids']);
        $labelNomor = $jmlItem === 1
            ? $hasilSimpan['nomors'][0]
            : ($hasilSimpan['nomors'][0].' s/d '.$hasilSimpan['nomors'][$jmlItem - 1]);
        $stokNoteGabung = ! empty($hasilSimpan['notes']) ? implode('; ', $hasilSimpan['notes']) : '';

        $this->catatRiwayat(
            'Mencatat '.$jmlItem.' item pengajuan permintaan stok ['.implode(', ', $hasilSimpan['ringkasan_barang']).'] oleh '.$pemohonNama.' — Cabang '.$cabangNama.' ('.$labelNomor.')'.($stokNoteGabung ? ' ['.$stokNoteGabung.']' : '')
        );

        $pesan = ($jmlItem === 1
            ? ('Pengajuan permintaan stok '.$hasilSimpan['nomors'][0].' berhasil dicatat.')
            : ($jmlItem.' item pengajuan permintaan stok berhasil dicatat ('.$labelNomor.').'))
            .($stokNoteGabung ? ' '.$stokNoteGabung : '');

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'id' => $hasilSimpan['ids'][0] ?? null,
                'ids' => $hasilSimpan['ids'],
                'total_item' => $jmlItem,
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

        $dataUpdate = [
            'status' => $statusBaru,
            'catatan_admin' => $catatan !== '' ? $catatan : $row->catatan_admin,
            'updated_at' => now(),
        ];

        $jumlahDisetujuiFinal = null;
        if (strtolower(trim((string) ($row->jenis ?? ''))) === 'permintaan' && in_array($statusBaru, ['Disetujui', 'Selesai'], true)) {
            DataStok::selaraskanNamaStokResmi();
            $stokCheckAcc = AdminPengajuanController::cariDataStokUntukPermintaan($row);
            if ($stokCheckAcc && empty($row->stok_sudah_dipotong) && (int) $stokCheckAcc->jumlah <= 0) {
                $errMsg = 'Tidak dapat di-ACC: Stok barang "'.$stokCheckAcc->nama_barang.'" saat ini 0 (habis). Silakan restok terlebih dahulu.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $errMsg, 'stok_kosong' => true], 422);
                }

                return redirect()->back()->withErrors(['status' => $errMsg]);
            }

            $rawJmlAcc = $request->has('jumlah_disetujui')
                ? $request->input('jumlah_disetujui')
                : ($request->has('unit_disetujui') ? $request->input('unit_disetujui') : null);

            if ($rawJmlAcc !== null && trim((string) $rawJmlAcc) !== '') {
                if (! is_numeric($rawJmlAcc) || (int) $rawJmlAcc < 1) {
                    $errMsg = 'Jumlah barang yang disetujui (ACC) wajib berupa angka minimal 1.';
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $errMsg], 422);
                    }

                    return redirect()->back()->withErrors(['jumlah_disetujui' => $errMsg]);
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

        DB::table('pengajuan_asets')->where('id', $id)->update($dataUpdate);

        $stokNote = AdminPengajuanController::terapkanPotongStokJikaPermintaanDisetujui($row, $statusBaru, $jumlahDisetujuiFinal);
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
