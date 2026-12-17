<?php

namespace App\Http\Controllers;

use App\Models\DataStok;
use App\Models\RiwayatAktivitas;
use App\Services\DataStokExcelExportService;
use App\Support\FileUploadSecurity;
use App\Support\FotoBarangWebpService;
use App\Support\RolePermission;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class DataStokController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $role = $user ? $user->role : null;
        $isMasterAdmin = RolePermission::isMasterAdmin($role);
        $bolehLihat = $isMasterAdmin || RolePermission::can($role, 'data_stok', 'view');

        if (! $bolehLihat && ($request->ajax() || $request->wantsJson())) {
            return RolePermission::denyResponse($request, 'Anda tidak memiliki izin melihat Data Stok. Hubungi Master Admin.');
        }

        $routeName = $isMasterAdmin ? 'stok.index' : 'admin.stok.index';
        $basePrefix = $isMasterAdmin ? '/masteradmin/data-stok' : '/admin/data-stok';
        $updateBaseUrl = url($basePrefix);
        $storeUrl = route($isMasterAdmin ? 'stok.store' : 'admin.stok.store');
        $bulkDeleteUrl = route($isMasterAdmin ? 'stok.bulkDelete' : 'admin.stok.bulkDelete');
        $exportExcelUrl = route($isMasterAdmin ? 'stok.export.excel' : 'admin.stok.export.excel');

        $search = trim((string) $request->input('search', ''));
        $satuanFilter = trim((string) $request->input('satuan', ''));
        $statusFilter = strtolower(trim((string) $request->input('status_stok', '')));

        if (! $bolehLihat) {
            return view('data_stok', [
                'isMasterAdmin' => $isMasterAdmin,
                'routeName' => $routeName,
                'updateBaseUrl' => $updateBaseUrl,
                'storeUrl' => $storeUrl,
                'bulkDeleteUrl' => $bulkDeleteUrl,
                'exportExcelUrl' => $exportExcelUrl,
                'stoks' => new LengthAwarePaginator([], 0, 100, 1, ['path' => $request->url(), 'query' => $request->query()]),
                'daftarSatuan' => collect(),
                'ringkasan' => [
                    'total_jenis' => 0,
                    'total_jumlah' => 0,
                    'stok_tersedia' => 0,
                    'perlu_restok' => 0,
                    'stok_kosong' => 0,
                    'jumlah_satuan' => 0,
                ],
                'search' => $search,
                'satuanFilter' => $satuanFilter,
                'statusFilter' => $statusFilter,
            ]);
        }

        DataStok::pastikanKolomBatasRestok();
        DataStok::selaraskanNamaStokResmi();
        $semuaStok = DataStok::query()->get();
        $daftarSatuan = $semuaStok->pluck('satuan')
            ->map(fn ($s) => trim((string) $s))
            ->filter(fn ($s) => $s !== '' && $s !== '-')
            ->unique()
            ->sort(fn (string $a, string $b) => strnatcasecmp($a, $b))
            ->values();

        $ringkasan = [
            'total_jenis' => $semuaStok->count(),
            'total_jumlah' => (int) $semuaStok->sum('jumlah'),
            'stok_tersedia' => $semuaStok->where('jumlah', '>', 0)->count(),
            'perlu_restok' => $semuaStok->filter(fn (DataStok $s) => $s->perluRestok())->count(),
            'stok_kosong' => $semuaStok->where('jumlah', '<=', 0)->count(),
            'jumlah_satuan' => $daftarSatuan->count(),
        ];

        $query = $this->buildFilteredQuery($search, $satuanFilter, $statusFilter);
        $stoks = $query->orderBy('urutan')->orderBy('id')->paginate(100)->withQueryString();

        return view('data_stok', [
            'isMasterAdmin' => $isMasterAdmin,
            'routeName' => $routeName,
            'updateBaseUrl' => $updateBaseUrl,
            'storeUrl' => $storeUrl,
            'bulkDeleteUrl' => $bulkDeleteUrl,
            'exportExcelUrl' => $exportExcelUrl,
            'stoks' => $stoks,
            'daftarSatuan' => $daftarSatuan,
            'ringkasan' => $ringkasan,
            'search' => $search,
            'satuanFilter' => $satuanFilter,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function store(Request $request)
    {
        if ($resp = $this->cekIzin($request, 'create', 'Anda tidak memiliki izin menambah Data Stok. Hubungi Master Admin.')) {
            return $resp;
        }

        DataStok::pastikanKolomBatasRestok();

        $validated = $request->validate([
            'nama_barang' => 'required|string|max:255',
            'jumlah' => 'required|integer|min:0',
            'harga' => 'nullable|numeric|min:0|max:9999999999999',
            'satuan' => 'nullable|string|max:50',
            'batas_restok' => 'nullable|integer|min:1|max:1000000',
            'satuan_besar' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:255',
            'foto_barang' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,bmp|max:10240',
        ], [
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'jumlah.required' => 'Jumlah stok wajib diisi.',
            'jumlah.integer' => 'Jumlah stok harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah stok minimal 0.',
            'harga.numeric' => 'Harga barang harus berupa angka.',
            'harga.min' => 'Harga barang minimal 0.',
            'foto_barang.mimes' => 'Format foto barang tidak sesuai! Hanya diizinkan gambar (JPG, PNG, WebP, GIF, BMP).',
            'foto_barang.max' => 'Ukuran foto barang maksimal 10 MB sebelum dikompresi.',
        ]);

        if ($resp = $this->cekKolomHarga($request)) {
            return $resp;
        }

        if ($request->hasFile('foto_barang')) {
            $errFoto = FileUploadSecurity::validateUploadedFile(
                $request->file('foto_barang'),
                FotoBarangWebpService::ALLOWED_EXTENSIONS
            );
            if ($errFoto !== null) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $errFoto], 422);
                }

                return redirect()->back()->withErrors(['foto_barang' => $errFoto])->withInput();
            }
        }

        $jumlah = max(0, (int) $validated['jumlah']);
        $satuan = trim((string) ($validated['satuan'] ?? ''));
        if ($satuan === '') {
            $satuan = '-';
        }
        $keterangan = trim((string) ($validated['keterangan'] ?? ''));
        if ($keterangan === '' && $jumlah === 0) {
            $keterangan = 'Stok kosong';
        }

        $fotoPath = null;
        if ($request->hasFile('foto_barang')) {
            $fotoPath = FotoBarangWebpService::simpanWebp(
                $request->file('foto_barang'),
                trim((string) $validated['nama_barang']),
                'stok'
            );
            if ($fotoPath === null) {
                $errDecode = 'Sistem Keamanan: Foto barang ditolak karena bukan gambar yang valid atau file rusak.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $errDecode], 422);
                }

                return redirect()->back()->withErrors(['foto_barang' => $errDecode])->withInput();
            }
        }

        $harga = (float) ($validated['harga'] ?? 0);
        $namaBersih = trim((string) $validated['nama_barang']);
        $aturanDefault = DataStok::aturanRestokDefault($namaBersih, $satuan);
        $batasRestok = isset($validated['batas_restok']) && (int) $validated['batas_restok'] >= 1
            ? (int) $validated['batas_restok']
            : $aturanDefault['batas_restok'];
        $satuanBesar = trim((string) ($validated['satuan_besar'] ?? ''));
        if ($satuanBesar === '') {
            $satuanBesar = $aturanDefault['satuan_besar'];
        }
        $payloadRestok = [];
        if (\Illuminate\Support\Facades\Schema::hasColumn('data_stoks', 'batas_restok')) {
            $payloadRestok['batas_restok'] = $batasRestok;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('data_stoks', 'satuan_besar')) {
            $payloadRestok['satuan_besar'] = $satuanBesar;
        }

        $stok = DB::transaction(function () use ($namaBersih, $jumlah, $harga, $satuan, $keterangan, $fotoPath, $payloadRestok) {
            $urutanBerikut = ((int) DataStok::max('urutan')) + 1;

            return DataStok::create(($harga > 0 ? ['harga' => $harga] : []) + $payloadRestok + [
                'urutan' => $urutanBerikut,
                'nama_barang' => $namaBersih,
                'jumlah' => $jumlah,
                'satuan' => $satuan,
                'keterangan' => $keterangan !== '' ? $keterangan : null,
                'foto_barang' => $fotoPath,
            ]);
        });

        $satLabel = $stok->satuan !== '-' ? (' '.$stok->satuan) : '';
        $this->catatRiwayat(
            'Menambahkan data stok baru "'.$stok->nama_barang.'" (Jumlah: '.$stok->jumlah.$satLabel.')',
            'Berhasil'
        );

        $pesan = 'Data stok "'.$stok->nama_barang.'" berhasil ditambahkan.';
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'data' => $stok,
            ]);
        }

        return redirect()->back()->with('success', $pesan);
    }

    public function update(Request $request, $id)
    {
        if ($resp = $this->cekIzin($request, 'edit', 'Anda tidak memiliki izin mengubah Data Stok. Hubungi Master Admin.')) {
            return $resp;
        }

        DataStok::pastikanKolomBatasRestok();

        $validated = $request->validate([
            'nama_barang' => 'required|string|max:255',
            'jumlah' => 'required|integer|min:0',
            'harga' => 'nullable|numeric|min:0|max:9999999999999',
            'satuan' => 'nullable|string|max:50',
            'batas_restok' => 'nullable|integer|min:1|max:1000000',
            'satuan_besar' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:255',
            'foto_barang' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,bmp|max:10240',
        ], [
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'jumlah.required' => 'Jumlah stok wajib diisi.',
            'jumlah.integer' => 'Jumlah stok harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah stok minimal 0.',
            'harga.numeric' => 'Harga barang harus berupa angka.',
            'harga.min' => 'Harga barang minimal 0.',
            'foto_barang.mimes' => 'Format foto barang tidak sesuai! Hanya diizinkan gambar (JPG, PNG, WebP, GIF, BMP).',
            'foto_barang.max' => 'Ukuran foto barang maksimal 10 MB sebelum dikompresi.',
        ]);

        if ($resp = $this->cekKolomHarga($request)) {
            return $resp;
        }

        if ($request->hasFile('foto_barang')) {
            $errFoto = FileUploadSecurity::validateUploadedFile(
                $request->file('foto_barang'),
                FotoBarangWebpService::ALLOWED_EXTENSIONS
            );
            if ($errFoto !== null) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $errFoto], 422);
                }

                return redirect()->back()->withErrors(['foto_barang' => $errFoto])->withInput();
            }
        }

        $stok = DataStok::findOrFail($id);
        $jumlahLama = (int) $stok->jumlah;
        $jumlahBaru = max(0, (int) $validated['jumlah']);
        $satuanBaru = trim((string) ($validated['satuan'] ?? ''));
        if ($satuanBaru === '') {
            $satuanBaru = '-';
        }
        $ketBaru = trim((string) ($validated['keterangan'] ?? ''));
        if ($ketBaru === '' && $jumlahBaru === 0) {
            $ketBaru = 'Stok kosong';
        } elseif ($ketBaru === 'Stok kosong' && $jumlahBaru > 0) {
            $ketBaru = '';
        }

        $fotoBaru = $stok->foto_barang;
        if ($request->hasFile('foto_barang')) {
            $hasilFoto = FotoBarangWebpService::simpanWebp(
                $request->file('foto_barang'),
                trim((string) $validated['nama_barang']),
                'stok'
            );
            if ($hasilFoto === null) {
                $errDecode = 'Sistem Keamanan: Foto barang ditolak karena bukan gambar yang valid atau file rusak.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $errDecode], 422);
                }

                return redirect()->back()->withErrors(['foto_barang' => $errDecode])->withInput();
            }
            if (! empty($stok->foto_barang) && $stok->foto_barang !== $hasilFoto) {
                FotoBarangWebpService::hapus($stok->foto_barang);
            }
            $fotoBaru = $hasilFoto;
        } elseif ($request->boolean('hapus_foto_barang')) {
            if (! empty($stok->foto_barang)) {
                FotoBarangWebpService::hapus($stok->foto_barang);
            }
            $fotoBaru = null;
        }

        $dataHarga = $request->has('harga') && DataStok::punyaKolomHarga()
            ? ['harga' => (float) ($validated['harga'] ?? 0)]
            : [];

        $namaBaruBersih = trim((string) $validated['nama_barang']);
        $aturanDefaultEdit = DataStok::aturanRestokDefault($namaBaruBersih, $satuanBaru);
        $payloadRestokEdit = [];
        if (\Illuminate\Support\Facades\Schema::hasColumn('data_stoks', 'batas_restok')) {
            if ($request->filled('batas_restok') && (int) $validated['batas_restok'] >= 1) {
                $payloadRestokEdit['batas_restok'] = (int) $validated['batas_restok'];
            } elseif ($stok->batas_restok === null || mb_strtolower($namaBaruBersih) !== mb_strtolower((string) $stok->nama_barang)) {
                $payloadRestokEdit['batas_restok'] = $aturanDefaultEdit['batas_restok'];
            }
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('data_stoks', 'satuan_besar')) {
            $labelInput = trim((string) ($validated['satuan_besar'] ?? ''));
            if ($labelInput !== '') {
                $payloadRestokEdit['satuan_besar'] = $labelInput;
            } elseif (empty($stok->satuan_besar) || mb_strtolower($namaBaruBersih) !== mb_strtolower((string) $stok->nama_barang)) {
                $payloadRestokEdit['satuan_besar'] = $aturanDefaultEdit['satuan_besar'];
            }
        }

        $stok->update($dataHarga + $payloadRestokEdit + [
            'nama_barang' => $namaBaruBersih,
            'jumlah' => $jumlahBaru,
            'satuan' => $satuanBaru,
            'keterangan' => $ketBaru !== '' ? $ketBaru : null,
            'foto_barang' => $fotoBaru,
        ]);

        $satLabel = $stok->satuan !== '-' ? (' '.$stok->satuan) : '';
        $selisih = $jumlahBaru - $jumlahLama;
        if ($selisih > 0) {
            $aktivitas = 'Menambah / mengubah stok "'.$stok->nama_barang.'" (+'.$selisih.', dari '.$jumlahLama.' menjadi '.$jumlahBaru.$satLabel.')';
            $statusLog = 'Berhasil';
        } elseif ($selisih < 0) {
            $aktivitas = 'Mengurangi / mengubah stok "'.$stok->nama_barang.'" ('.$selisih.', dari '.$jumlahLama.' menjadi '.$jumlahBaru.$satLabel.')';
            $statusLog = $jumlahBaru === 0 ? 'Peringatan' : 'Berhasil';
        } else {
            $aktivitas = 'Memperbarui / mengubah data stok "'.$stok->nama_barang.'" (Jumlah: '.$jumlahBaru.$satLabel.')';
            $statusLog = 'Berhasil';
        }
        $this->catatRiwayat($aktivitas, $statusLog);

        $pesan = 'Data stok "'.$stok->nama_barang.'" berhasil diperbarui.';
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'data' => $stok->fresh(),
            ]);
        }

        return redirect()->back()->with('success', $pesan);
    }

    public function destroy(Request $request, $id)
    {
        if ($resp = $this->cekIzin($request, 'delete', 'Anda tidak memiliki izin menghapus Data Stok. Hubungi Master Admin.')) {
            return $resp;
        }

        $stok = DataStok::findOrFail($id);
        $nama = (string) $stok->nama_barang;
        $jumlah = (int) $stok->jumlah;
        $satLabel = ($stok->satuan && $stok->satuan !== '-') ? (' '.$stok->satuan) : '';
        $fotoLama = $stok->foto_barang;

        DB::transaction(function () use ($stok) {
            $stok->delete();
        });

        if (! empty($fotoLama)) {
            FotoBarangWebpService::hapus($fotoLama);
        }

        $this->catatRiwayat(
            'Menghapus data stok "'.$nama.'" (Jumlah terakhir: '.$jumlah.$satLabel.')',
            'Peringatan'
        );

        $pesan = 'Data stok "'.$nama.'" berhasil dihapus.';
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
            ]);
        }

        return redirect()->back()->with('success', $pesan);
    }

    public function bulkDelete(Request $request)
    {
        if ($resp = $this->cekIzin($request, 'delete', 'Anda tidak memiliki izin menghapus Data Stok. Hubungi Master Admin.')) {
            return $resp;
        }

        $rawIds = $request->input('ids');
        $idList = is_array($rawIds)
            ? array_values(array_filter(array_map('intval', $rawIds), fn (int $v) => $v > 0))
            : array_values(array_filter(array_map('intval', explode(',', (string) $rawIds)), fn (int $v) => $v > 0));

        $selectAll = filter_var($request->input('select_all', false), FILTER_VALIDATE_BOOLEAN);
        $rawExcluded = $request->input('excluded_ids', []);
        $excludedIds = is_array($rawExcluded)
            ? array_values(array_filter(array_map('intval', $rawExcluded), fn (int $v) => $v > 0))
            : array_values(array_filter(array_map('intval', explode(',', (string) $rawExcluded)), fn (int $v) => $v > 0));

        if ($selectAll) {
            $q = $this->buildFilteredQuery(
                $request->input('search'),
                $request->input('satuan'),
                $request->input('status_stok')
            );
            if (! empty($excludedIds)) {
                $q->whereNotIn('id', $excludedIds);
            }
            $ids = $q->pluck('id')->map(fn ($v) => (int) $v)->all();
        } else {
            $ids = array_values(array_unique($idList));
        }

        if (empty($ids)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilih minimal satu data stok untuk dihapus.',
                ], 422);
            }

            return redirect()->back()->withErrors(['Pilih minimal satu data stok untuk dihapus.']);
        }

        $targetRows = DataStok::whereIn('id', $ids)->orderBy('urutan')->orderBy('id')->get();
        $jmlTerhapus = $targetRows->count();
        $namaList = $targetRows->pluck('nama_barang')->all();
        $fotoList = $targetRows->pluck('foto_barang')->filter()->all();

        if ($jmlTerhapus > 0) {
            DB::transaction(function () use ($ids) {
                DataStok::whereIn('id', $ids)->delete();
            });

            foreach ($fotoList as $fp) {
                FotoBarangWebpService::hapus((string) $fp);
            }

            $ringkasanNama = ! empty($namaList)
                ? (' ['.implode(', ', array_slice($namaList, 0, 5)).(count($namaList) > 5 ? ', ...' : '').']')
                : '';

            $this->catatRiwayat(
                'Menghapus '.$jmlTerhapus.' data stok melalui checklist'
                .($selectAll ? ' (semua halaman)' : '')
                .$ringkasanNama,
                'Peringatan'
            );
        }

        $pesan = $jmlTerhapus.' data stok berhasil dihapus.';
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'deleted' => $jmlTerhapus,
                'message' => $pesan,
            ]);
        }

        return redirect()->back()->with('success', $pesan);
    }

    public function exportExcel(Request $request)
    {
        if ($resp = $this->cekIzin($request, 'export', 'Anda tidak memiliki izin mencetak / mengekspor Excel Data Stok. Hubungi Master Admin.')) {
            return $resp;
        }

        $search = trim((string) $request->input('search', ''));
        $satuan = trim((string) $request->input('satuan', ''));
        $statusStok = trim((string) $request->input('status_stok', ''));

        $service = app(DataStokExcelExportService::class);
        $user = Auth::user();
        $pencetak = $user ? ($user->nama_lengkap ?? $user->name ?? 'Admin') : 'Admin';

        try {
            $spreadsheet = $service->buatSpreadsheet([
                'search' => $search,
                'satuan' => $satuan,
                'status_stok' => $statusStok,
                'pencetak' => $pencetak,
            ]);
        } catch (\RuntimeException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()->withErrors([$e->getMessage()]);
        }

        $jumlahExport = max(0, $spreadsheet->getActiveSheet()->getHighestRow() - 8);
        $bagianFilter = [];
        if ($search !== '') {
            $bagianFilter[] = 'cari: "'.$search.'"';
        }
        if ($satuan !== '' && strtolower($satuan) !== 'semua') {
            $bagianFilter[] = 'satuan: '.$satuan;
        }
        if ($statusStok !== '') {
            $bagianFilter[] = 'status: '.$statusStok;
        }
        $infoFilter = ! empty($bagianFilter) ? (', filter: '.implode(', ', $bagianFilter)) : '';

        $this->catatRiwayat(
            'Mencetak / mengekspor Excel Data Stok ('.$jumlahExport.' jenis barang'.$infoFilter.')',
            'Informasi'
        );

        $namaFile = $service->buatNamaFileExport();

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function cekKolomHarga(Request $request)
    {
        if ((float) $request->input('harga', 0) <= 0 || DataStok::punyaKolomHarga()) {
            return null;
        }

        $pesan = 'Harga belum bisa disimpan karena kolom "harga" belum ada di database. Tambahkan kolom tersebut terlebih dahulu.';
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $pesan], 422);
        }

        return redirect()->back()->withErrors(['harga' => $pesan])->withInput();
    }

    private function cekIzin(Request $request, string $aksi, string $pesan)
    {
        $role = Auth::check() ? Auth::user()->role : null;
        if (! RolePermission::isMasterAdmin($role) && ! RolePermission::can($role, 'data_stok', $aksi)) {
            return RolePermission::denyResponse($request, $pesan);
        }

        return null;
    }

    private function buildFilteredQuery(?string $search, ?string $satuanFilter, ?string $statusFilter)
    {
        $query = DataStok::query();

        $s = trim((string) $search);
        if ($s !== '') {
            $query->where(function ($q) use ($s) {
                $q->where('nama_barang', 'like', "%{$s}%")
                    ->orWhere('satuan', 'like', "%{$s}%")
                    ->orWhere('keterangan', 'like', "%{$s}%");
            });
        }

        $sat = trim((string) $satuanFilter);
        if ($sat !== '' && strtolower($sat) !== 'semua') {
            $query->where('satuan', $sat);
        }

        $st = strtolower(trim((string) $statusFilter));
        if ($st === 'tersedia') {
            $query->where('jumlah', '>', 0);
        } elseif ($st === 'kosong') {
            $query->where('jumlah', '<=', 0);
        } elseif ($st === 'restok') {
            $idsRestok = DataStok::query()->get()->filter(fn (DataStok $x) => $x->perluRestok())->pluck('id')->all();
            $query->whereIn('id', ! empty($idsRestok) ? $idsRestok : [-1]);
        }

        return $query;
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
                'modul' => 'Data Stok',
                'status' => $status,
            ]);
        } catch (\Throwable $e) {
        }
    }
}
