<?php

namespace App\Http\Controllers;

use App\Imports\AsetImport;
use App\Models\Cabang;
use App\Models\DetailAset;
use App\Models\Item;
use App\Models\Kategori;
use App\Models\RiwayatAktivitas;
use App\Models\StatusAset;
use App\Services\AsetExcelExportService;
use App\Support\FileUploadSecurity;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        Kategori::selaraskanKategoriMurni();
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $items = Item::orderBy('kategori_id')->orderBy('urutan')->get();
        $statuses = StatusAset::all();
        $cabangs = Cabang::orderBy('nama_cabang')->get();

        $query = DetailAset::queryTerfilter(
            $request->input('search'),
            $request->input('filter_tipe'),
            $request->input('sort'),
            $request->only(['filter_cabang', 'filter_tahun', 'filter_bulan'])
        );

        $totalHarga = DetailAset::totalHarga($query);
        $daftarTahun = DetailAset::daftarTahunPengadaan();

        $detailAsets = $query->paginate(100)->withQueryString();

        return view('masteradmin.data_aset', compact('kategoris', 'items', 'detailAsets', 'statuses', 'cabangs', 'totalHarga', 'daftarTahun'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kategori_id' => 'required|exists:kategoris,id',
            'nama_aset' => 'required|string|max:255|unique:items,nama_aset',
            'awal_serial' => 'nullable|string',
            'urutan' => 'required|integer',
            'warna_seri' => 'nullable|string',
        ], [
            'nama_aset.unique' => 'Nama aset ini sudah terdaftar. Silakan gunakan nama lain.',
        ]);

        $awalSerial = $request->awal_serial ? $request->awal_serial : '-';

        Item::create([
            'kategori_id' => $request->kategori_id,
            'nama_aset' => $request->nama_aset,
            'awal_serial' => $awalSerial,
            'urutan' => $request->urutan,
            'warna_seri' => $request->warna_seri,
        ]);

        return response()->json(['success' => true, 'message' => 'Master aset berhasil disimpan.']);
    }

    public function storeDetail(Request $request)
    {
        $request->validate([
            'kategori_id' => 'required',
            'item_id' => 'required',
            'Ruangan' => 'nullable|string|max:255',
            'status_aset' => 'required',
            'lampiran' => 'nullable|array',
            'lampiran.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:5120',
            'foto_barang' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,bmp|max:10240',
        ], [
            'lampiran.array' => 'Format daftar file lampiran tidak valid.',
            'lampiran.*.mimes' => 'Format file lampiran tidak sesuai! Hanya diizinkan format JPG, PNG, PDF, DOC, dan XLS.',
            'lampiran.*.max' => 'Ukuran file lampiran maksimal 5 MB per file.',
            'foto_barang.mimes' => 'Format foto barang tidak sesuai! Hanya diizinkan gambar (JPG, PNG, WebP, GIF, BMP).',
            'foto_barang.max' => 'Ukuran foto barang maksimal 10 MB sebelum dikompresi.',
        ]);

        if ($request->hasFile('foto_barang')) {
            $pesanErrorFoto = $this->validasiKeamananFileUpload(
                $request->file('foto_barang'),
                ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp']
            );
            if ($pesanErrorFoto !== null) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $pesanErrorFoto], 422);
                }

                return redirect()->back()->withErrors(['foto_barang' => $pesanErrorFoto])->withInput();
            }
        }

        if ($request->hasFile('lampiran')) {
            foreach ($request->file('lampiran') as $fileCheck) {
                $pesanErrorFile = $this->validasiKeamananFileUpload($fileCheck);
                if ($pesanErrorFile !== null) {
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $pesanErrorFile], 422);
                    }

                    return redirect()->back()->withErrors(['lampiran' => $pesanErrorFile])->withInput();
                }
            }
        }

        $itemMaster = Item::find($request->input('item_id'));
        $kategoriMaster = Kategori::find($request->kategori_id);
        $namaKategori = $kategoriMaster ? $kategoriMaster->nama_kategori : '-';

        [$statusBerjalanValid, $pesanErrorTipe] = $this->validasiTipeAsetSesuaiStatus(
            $itemMaster ? $itemMaster->nama_aset : null,
            $request->input('status_berjalan'),
            $request->input('Ruangan'),
            $request->input('lokasi_saat_ini'),
            $kategoriMaster ?: $request->input('kategori_id')
        );
        if ($pesanErrorTipe !== null) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $pesanErrorTipe], 422);
            }

            return redirect()->back()->withErrors(['status_berjalan' => $pesanErrorTipe])->withInput();
        }

        $detail = DetailAset::create([
            'item_id' => $request->item_id,
            'kategori_id' => $request->kategori_id,
            'cabang_id' => $request->cabang_id,
            'kategori' => $namaKategori,
            'kode_aset' => $request->kode_aset,
            'nomor_seri' => $request->nomor_seri ?? '',
            'merk' => $request->merk ?? '-',
            'unit' => 1,
            'tanggal_pengadaan' => $request->tanggal_pengadaan ?? date('Y-m-d'),
            'harga_beli' => $request->harga_beli ?? 0,
            'vendor_pengadaan' => $request->vendor_pengadaan ?? '-',
            'no_berita_acara' => $request->no_berita_acara ?? '-',
            'Ruangan' => DetailAset::normalisasiRuangan($request->Ruangan),
            'lokasi_saat_ini' => $request->lokasi_saat_ini ?? '-',
            'penanggung_jawab' => $request->penanggung_jawab ?? '-',
            'status_aset' => $request->status_aset ?? 'Tersedia',
            'status_berjalan' => $statusBerjalanValid,
            'status_maintenance' => $request->status_maintenance ?? '-',
            'teknisi' => $request->teknisi ?? '-',
            'biaya_servis' => $request->biaya_servis ?? 0,
            'servis_terakhir' => $request->filled('servis_terakhir') ? $request->servis_terakhir : null,
            'servis_berikutnya' => $request->filled('servis_berikutnya') ? $request->servis_berikutnya : null,
            'riwayat_mutasi' => $request->riwayat_mutasi ?? '-',
            'tanggal_mutasi' => $request->filled('tanggal_mutasi') ? $request->tanggal_mutasi : null,
            'status_peleburan' => $request->status_peleburan ?? '-',
            'tanggal_peleburan' => $request->filled('tanggal_peleburan') ? $request->tanggal_peleburan : null,
            'metode_peleburan' => $request->metode_peleburan ?? '-',
            'nilai_jual' => $request->nilai_jual ?? 0,
        ]);

        RiwayatAktivitas::create([
            'user_id' => Auth::id(),
            'aktivitas' => 'Menambahkan data aset baru ('.($request->kode_aset ?? 'Tanpa Kode').')',
            'modul' => 'Data Aset',
            'status' => 'Berhasil',
        ]);

        if ($request->hasFile('lampiran')) {
            $paths = [];
            $directory = storage_path('app/public/lampiran_aset');
            if (! File::exists($directory)) {
                File::makeDirectory($directory, 0755, true);
            }

            foreach ($request->file('lampiran') as $file) {
                $extension = strtolower($file->getClientOriginalExtension());
                if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
                    $filename = FileUploadSecurity::generateSafeFilename('webp');
                    $filepath = $directory.'/'.$filename;

                    if ($extension == 'png') {
                        $image = @imagecreatefrompng($file->getRealPath());
                        if ($image !== false) {
                            imagepalettetotruecolor($image);
                        }
                    } else {
                        $image = @imagecreatefromjpeg($file->getRealPath());
                    }

                    if ($image === false) {
                        $detail->delete();
                        $errImg = 'Sistem Keamanan: File gambar lampiran ditolak karena rusak atau bukan gambar asli.';
                        if ($request->ajax() || $request->wantsJson()) {
                            return response()->json(['success' => false, 'message' => $errImg], 422);
                        }

                        return redirect()->back()->withErrors(['lampiran' => $errImg])->withInput();
                    }

                    imagewebp($image, $filepath, 80);
                    imagedestroy($image);
                    $paths[] = 'lampiran_aset/'.$filename;
                } else {
                    $filename = FileUploadSecurity::generateSafeFilename($extension);
                    $path = $file->storeAs('lampiran_aset', $filename, 'public');
                    $paths[] = $path;
                }
            }
            $detail->update(['lampiran' => json_encode($paths)]);
        }

        if ($request->hasFile('foto_barang')) {
            $fotoPath = $this->prosesSimpanFotoBarangWebp($request->file('foto_barang'), $detail->kode_aset);
            if ($fotoPath === null) {
                $detail->delete();
                $errFotoDecode = 'Sistem Keamanan: Foto barang ditolak karena rusak atau bukan file gambar yang valid.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $errFotoDecode], 422);
                }

                return redirect()->back()->withErrors(['foto_barang' => $errFotoDecode])->withInput();
            }
            $detail->update(['foto_barang' => $fotoPath]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data fisik aset berhasil disimpan!',
            ]);
        }

        return redirect()->back()->with('success', 'Data fisik aset berhasil disimpan!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'kategori_id' => 'required|exists:kategoris,id',
            'nama_aset' => 'required|string|max:255|unique:items,nama_aset,'.$id,
            'awal_serial' => 'nullable|string',
            'urutan' => 'required|integer',
            'warna_seri' => 'nullable|string',
        ], [
            'nama_aset.unique' => 'Nama aset ini sudah terdaftar. Silakan gunakan nama lain.',
        ]);

        $item = Item::findOrFail($id);
        $katLamaId = (int) $item->kategori_id;

        $awalSerial = $request->awal_serial ? $request->awal_serial : '-';

        $item->update([
            'kategori_id' => $request->kategori_id,
            'nama_aset' => $request->nama_aset,
            'awal_serial' => $awalSerial,
            'urutan' => $request->urutan,
            'warna_seri' => $request->warna_seri,
        ]);

        if ((int) $item->kategori_id !== $katLamaId && \Illuminate\Support\Facades\Schema::hasTable('detail_aset')) {
            $katBaru = Kategori::find($item->kategori_id);
            $payloadSync = ['kategori_id' => $item->kategori_id];
            if ($katBaru && \Illuminate\Support\Facades\Schema::hasColumn('detail_aset', 'kategori')) {
                $payloadSync['kategori'] = $katBaru->nama_kategori;
            }
            DB::table('detail_aset')->where('item_id', $item->id)->update($payloadSync);
            if ($katBaru) {
                Kategori::sinkronkanAwalanKodeAset((int) $katBaru->id, (string) $katBaru->kode_kategori);
            }
            DetailAset::selaraskanTipeBerjalanDatabase();
            DetailAset::sinkronkanSemuaUnit();
        }

        return response()->json(['success' => true, 'message' => 'Master aset berhasil diupdate.']);
    }

    public function destroy(Request $request, $id)
    {
        $item = Item::findOrFail($id);
        $item->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Master Aset berhasil dihapus!',
            ]);
        }

        return redirect()->back()->with('success', 'Master Aset berhasil dihapus!');
    }

    public function updateDetail(Request $request, $id)
    {
        $detail = DetailAset::findOrFail($id);

        $request->validate([
            'kategori_id' => 'required',
            'Ruangan' => 'nullable|string|max:255',
            'status_aset' => 'required',
            'lampiran' => 'nullable|array',
            'lampiran.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,xls,xlsx|max:5120',
            'foto_barang' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,bmp|max:10240',
        ], [
            'lampiran.array' => 'Format daftar file lampiran tidak valid.',
            'lampiran.*.mimes' => 'Format file lampiran tidak sesuai! Hanya diizinkan format JPG, PNG, PDF, DOC, dan XLS.',
            'lampiran.*.max' => 'Ukuran file lampiran maksimal 5 MB per file.',
            'foto_barang.mimes' => 'Format foto barang tidak sesuai! Hanya diizinkan gambar (JPG, PNG, WebP, GIF, BMP).',
            'foto_barang.max' => 'Ukuran foto barang maksimal 10 MB sebelum dikompresi.',
        ]);

        if ($request->hasFile('foto_barang')) {
            $pesanErrorFoto = $this->validasiKeamananFileUpload(
                $request->file('foto_barang'),
                ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp']
            );
            if ($pesanErrorFoto !== null) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $pesanErrorFoto], 422);
                }

                return redirect()->back()->withErrors(['foto_barang' => $pesanErrorFoto])->withInput();
            }
        }

        if ($request->hasFile('lampiran')) {
            foreach ($request->file('lampiran') as $fileCheck) {
                $pesanErrorFile = $this->validasiKeamananFileUpload($fileCheck);
                if ($pesanErrorFile !== null) {
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json(['success' => false, 'message' => $pesanErrorFile], 422);
                    }

                    return redirect()->back()->withErrors(['lampiran' => $pesanErrorFile])->withInput();
                }
            }
        }

        $itemTargetId = $request->input('item_id') ?: $detail->item_id;
        $itemMasterEdit = $itemTargetId ? Item::find($itemTargetId) : null;
        $kategoriMaster = Kategori::find($request->kategori_id ?: $detail->kategori_id);
        $namaKategori = $kategoriMaster ? $kategoriMaster->nama_kategori : '-';

        [$statusBerjalanValid, $pesanErrorTipe] = $this->validasiTipeAsetSesuaiStatus(
            $itemMasterEdit ? $itemMasterEdit->nama_aset : ($detail->item ? $detail->item->nama_aset : null),
            $request->input('status_berjalan'),
            $request->input('Ruangan', $detail->Ruangan),
            $request->input('lokasi_saat_ini', $detail->lokasi_saat_ini),
            $kategoriMaster ?: ($request->input('kategori_id') ?: $detail->kategori_id)
        );
        if ($pesanErrorTipe !== null) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $pesanErrorTipe], 422);
            }

            return redirect()->back()->withErrors(['status_berjalan' => $pesanErrorTipe])->withInput();
        }

        $existingFiles = json_decode($detail->lampiran, true) ?? [];

        if ($request->hasFile('lampiran')) {
            $directory = storage_path('app/public/lampiran_aset');
            if (! File::exists($directory)) {
                File::makeDirectory($directory, 0755, true);
            }

            foreach ($request->file('lampiran') as $file) {
                $extension = strtolower($file->getClientOriginalExtension());

                if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
                    $filename = FileUploadSecurity::generateSafeFilename('webp');
                    $filepath = $directory.'/'.$filename;

                    if ($extension == 'png') {
                        $image = @imagecreatefrompng($file->getRealPath());
                        if ($image !== false) {
                            imagepalettetotruecolor($image);
                        }
                    } else {
                        $image = @imagecreatefromjpeg($file->getRealPath());
                    }

                    if ($image === false) {
                        $errImg = 'Sistem Keamanan: File gambar lampiran ditolak karena rusak atau bukan gambar asli.';
                        if ($request->ajax() || $request->wantsJson()) {
                            return response()->json(['success' => false, 'message' => $errImg], 422);
                        }

                        return redirect()->back()->withErrors(['lampiran' => $errImg])->withInput();
                    }

                    imagewebp($image, $filepath, 80);
                    imagedestroy($image);
                    $existingFiles[] = 'lampiran_aset/'.$filename;
                } else {
                    $filename = FileUploadSecurity::generateSafeFilename($extension);
                    $path = $file->storeAs('lampiran_aset', $filename, 'public');
                    $existingFiles[] = $path;
                }
            }
        }

        $fotoBarangBaru = $detail->foto_barang;
        if ($request->hasFile('foto_barang')) {
            $hasilFoto = $this->prosesSimpanFotoBarangWebp(
                $request->file('foto_barang'),
                $request->kode_aset ?? $detail->kode_aset
            );
            if ($hasilFoto === null) {
                $errFotoDecode = 'Sistem Keamanan: Foto barang ditolak karena rusak atau bukan file gambar yang valid.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $errFotoDecode], 422);
                }

                return redirect()->back()->withErrors(['foto_barang' => $errFotoDecode])->withInput();
            }
            if (! empty($detail->foto_barang) && $detail->foto_barang !== $hasilFoto) {
                $this->hapusFileFotoBarang($detail->foto_barang);
            }
            $fotoBarangBaru = $hasilFoto;
        } elseif ($request->boolean('hapus_foto_barang')) {
            if (! empty($detail->foto_barang)) {
                $this->hapusFileFotoBarang($detail->foto_barang);
            }
            $fotoBarangBaru = null;
        }

        // Tangkap posisi lama sebelum update untuk mendeteksi perpindahan (mis. Gudang -> HRD atau antar cabang)
        $detail->loadMissing(['item', 'kategori', 'cabang']);
        $cabangIdLama = $detail->cabang_id ? (int) $detail->cabang_id : null;
        $cabangNamaLama = $detail->cabang ? (string) $detail->cabang->nama_cabang : (trim((string) ($detail->lokasi_saat_ini ?? '-')) ?: '-');
        $ruanganLama = DetailAset::normalisasiRuangan($detail->Ruangan);
        $riwayatMutasiLama = trim((string) ($detail->riwayat_mutasi ?? ''));

        $cabangIdBaru = $request->cabang_id ? (int) $request->cabang_id : $cabangIdLama;
        $cabangObjBaru = $cabangIdBaru ? Cabang::find($cabangIdBaru) : null;
        $cabangNamaBaru = $cabangObjBaru ? (string) $cabangObjBaru->nama_cabang : $cabangNamaLama;
        $ruanganBaru = DetailAset::normalisasiRuangan($request->Ruangan);

        $ruanganBerubah = mb_strtolower($ruanganLama, 'UTF-8') !== mb_strtolower($ruanganBaru, 'UTF-8');
        $cabangBerubah = $cabangIdLama !== $cabangIdBaru;
        $adaPerpindahan = $ruanganBerubah || $cabangBerubah;

        $inputRiwayatMutasi = trim((string) ($request->riwayat_mutasi ?? ''));
        $mutasiFinal = $inputRiwayatMutasi !== '' ? $inputRiwayatMutasi : '-';
        $tanggalMutasiFinal = $request->filled('tanggal_mutasi') ? $request->tanggal_mutasi : null;

        if ($adaPerpindahan) {
            $ringkasanPindah = 'Perpindahan dari '.$ruanganLama.' ('.$cabangNamaLama.') ke '.$ruanganBaru.' ('.$cabangNamaBaru.')';
            // Jika user tidak mengetik riwayat mutasi baru (masih kosong, '-', atau sama dengan riwayat lama), isi otomatis
            if ($mutasiFinal === '-' || strcasecmp($mutasiFinal, $riwayatMutasiLama) === 0) {
                $mutasiFinal = $ringkasanPindah;
            }
            if (empty($tanggalMutasiFinal)) {
                $tanggalMutasiFinal = date('Y-m-d');
            }
        }

        $detail->update([
            'item_id' => $request->item_id ?? $detail->item_id,
            'kategori_id' => $request->kategori_id,
            'cabang_id' => $cabangIdBaru,
            'kategori' => $namaKategori,
            'kode_aset' => $request->kode_aset ?? $detail->kode_aset,
            'nomor_seri' => $request->nomor_seri ?? $detail->nomor_seri,
            'merk' => $request->merk ?? '-',
            'unit' => $request->unit ?? 1,
            'tanggal_pengadaan' => $request->tanggal_pengadaan ?? date('Y-m-d'),
            'harga_beli' => $request->harga_beli ?? 0,
            'vendor_pengadaan' => $request->vendor_pengadaan ?? '-',
            'no_berita_acara' => $request->no_berita_acara ?? '-',
            'Ruangan' => $ruanganBaru,
            'lokasi_saat_ini' => $request->filled('lokasi_saat_ini') ? $request->lokasi_saat_ini : ($cabangNamaBaru ?: '-'),
            'penanggung_jawab' => $request->penanggung_jawab ?? '-',
            'status_aset' => $request->status_aset ?? 'Tersedia',
            'status_berjalan' => $statusBerjalanValid,
            'status_maintenance' => $request->status_maintenance ?? '-',
            'teknisi' => $request->teknisi ?? '-',
            'biaya_servis' => $request->biaya_servis ?? 0,
            'servis_terakhir' => $request->filled('servis_terakhir') ? $request->servis_terakhir : null,
            'servis_berikutnya' => $request->filled('servis_berikutnya') ? $request->servis_berikutnya : null,
            'riwayat_mutasi' => $mutasiFinal,
            'tanggal_mutasi' => $tanggalMutasiFinal,
            'status_peleburan' => $request->status_peleburan ?? '-',
            'tanggal_peleburan' => $request->has('tanggal_peleburan')
                            ? ($request->filled('tanggal_peleburan') ? $request->tanggal_peleburan : null)
                            : $detail->tanggal_peleburan,
            'metode_peleburan' => $request->has('metode_peleburan') ? ($request->metode_peleburan ?? '-') : $detail->metode_peleburan,
            'nilai_jual' => $request->nilai_jual ?? 0,
            'lampiran' => json_encode($existingFiles),
            'foto_barang' => $fotoBarangBaru,
        ]);

        if ($adaPerpindahan) {
            $itemBaruObj = Item::find($detail->item_id);
            DetailAset::catatRiwayatPerpindahan([
                'aset_id' => $detail->aset_id,
                'kode_aset' => $detail->kode_aset,
                'nama_aset' => $itemBaruObj?->nama_aset ?? ($detail->item?->nama_aset ?? '-'),
                'kategori_id' => $detail->kategori_id,
                'kategori_nama' => $namaKategori,
                'cabang_asal_id' => $cabangIdLama,
                'cabang_asal' => $cabangNamaLama,
                'ruangan_asal' => $ruanganLama,
                'cabang_tujuan_id' => $cabangIdBaru,
                'cabang_tujuan' => $cabangNamaBaru,
                'ruangan_tujuan' => $ruanganBaru,
                'penanggung_jawab' => $detail->penanggung_jawab,
                'sumber' => 'Edit Data Aset',
                'nomor_referensi' => $detail->kode_aset,
                'keterangan' => $mutasiFinal,
                'tanggal_perpindahan' => $tanggalMutasiFinal ?: date('Y-m-d'),
            ]);
        }

        if (Auth::check()) {
            RiwayatAktivitas::create([
                'user_id' => Auth::id(),
                'aktivitas' => 'Memperbarui data fisik aset: '.$detail->kode_aset,
                'modul' => 'Data Aset',
                'status' => 'Berhasil',
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data fisik aset berhasil diperbarui!',
            ]);
        }

        return redirect()->back()->with('success', 'Data fisik aset berhasil diperbarui!');
    }

    public function destroyDetail(Request $request, $id)
    {
        $detail = DetailAset::findOrFail($id);
        $fotoLama = $detail->foto_barang;

        DetailAset::$pembersihanTerakhir = ['items' => 0, 'kategoris' => 0, 'cabangs' => 0];
        DB::transaction(function () use ($detail) {
            $detail->delete();
        });

        if (! empty($fotoLama)) {
            $this->hapusFileFotoBarang($fotoLama);
        }

        $pesan = 'Data fisik aset berhasil dihapus!'.DetailAset::formatRingkasanPembersihan(DetailAset::$pembersihanTerakhir);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'cleanup' => DetailAset::$pembersihanTerakhir,
            ]);
        }

        return redirect()->back()->with('success', $pesan);
    }

    public function barcodeIndex(Request $request)
    {
        if ($request->has('_check_permissions_rt')) {
            return response()->view('layouts.adminsidebar');
        }

        $query = DetailAset::with(['item', 'kategori', 'cabang'])->latest('aset_id');

        if ($request->filled('search')) {
            $rawSearch = trim((string) $request->search);
            $words = preg_split('/\s+/', $rawSearch, -1, PREG_SPLIT_NO_EMPTY) ?: [$rawSearch];

            foreach ($words as $word) {
                $query->where(function ($q) use ($word) {
                    $q->where('kode_aset', 'like', "%{$word}%")
                        ->orWhere('nomor_seri', 'like', "%{$word}%")
                        ->orWhere('merk', 'like', "%{$word}%")
                        ->orWhere('Ruangan', 'like', "%{$word}%")
                        ->orWhere('lokasi_saat_ini', 'like', "%{$word}%")
                        ->orWhere('penanggung_jawab', 'like', "%{$word}%")
                        ->orWhere('status_aset', 'like', "%{$word}%")
                        ->orWhere('status_berjalan', 'like', "%{$word}%")
                        ->orWhere('status_maintenance', 'like', "%{$word}%")
                        ->orWhere('status_peleburan', 'like', "%{$word}%")
                        ->orWhere('metode_peleburan', 'like', "%{$word}%")
                        ->orWhere('vendor_pengadaan', 'like', "%{$word}%")
                        ->orWhere('teknisi', 'like', "%{$word}%")
                        ->orWhere('no_berita_acara', 'like', "%{$word}%")
                        ->orWhere('riwayat_mutasi', 'like', "%{$word}%")
                        ->orWhere('tanggal_pengadaan', 'like', "%{$word}%")
                        ->orWhere('unit', 'like', "%{$word}%")
                        ->orWhere('harga_beli', 'like', "%{$word}%")
                        ->orWhereHas('item', function ($qItem) use ($word) {
                            $qItem->where('nama_aset', 'like', "%{$word}%")
                                ->orWhere('awal_serial', 'like', "%{$word}%")
                                ->orWhere('warna_seri', 'like', "%{$word}%");
                        })
                        ->orWhereHas('kategori', function ($qKat) use ($word) {
                            $qKat->where('nama_kategori', 'like', "%{$word}%")
                                ->orWhere('kode_kategori', 'like', "%{$word}%");
                        })
                        ->orWhereHas('cabang', function ($qCabang) use ($word) {
                            $qCabang->where('nama_cabang', 'like', "%{$word}%");
                        });
                });
            }
        }

        if ($request->filled('filter_tipe') && $request->filter_tipe !== 'Semua') {
            $tipeLower = mb_strtolower(trim((string) $request->filter_tipe), 'UTF-8');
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

        $detailAsets = $query->paginate(100)->withQueryString();
        $statuses = StatusAset::all();

        $qrDir = storage_path('app/public/qrcodes');
        $setFileQrExact = [];
        $mapFileQrByAsetId = [];
        if (is_dir($qrDir)) {
            foreach (@scandir($qrDir) ?: [] as $fn) {
                if (substr($fn, -4) === '.svg' && strpos($fn, 'qr_aset_') === 0) {
                    $setFileQrExact[$fn] = true;
                    if (preg_match('/^qr_aset_(\d+)_/', $fn, $mQr)) {
                        $idAsetMap = (int) $mQr[1];
                        if (! isset($mapFileQrByAsetId[$idAsetMap])) {
                            $mapFileQrByAsetId[$idAsetMap] = $fn;
                        }
                    }
                }
            }
        }

        $petaWarnaStatus = [];
        foreach ($statuses as $stItem) {
            if (! empty($stItem->nama_status) && ! empty($stItem->warna_status)) {
                $petaWarnaStatus[$stItem->nama_status] = $stItem->warna_status;
            }
        }

        $baseQrStorageUrl = asset('storage/qrcodes');
        $siapkanAtributQr = function ($rowQr) use ($petaWarnaStatus, $setFileQrExact, $mapFileQrByAsetId, $baseQrStorageUrl) {
            $wBg = $petaWarnaStatus[$rowQr->status_aset] ?? '#94a3b8';
            $hx = ltrim($wBg, '#');
            $cBg = 'rgba(148, 163, 184, 0.08)';
            if (strlen($hx) === 6) {
                $cBg = 'rgba('.hexdec(substr($hx, 0, 2)).', '.hexdec(substr($hx, 2, 2)).', '.hexdec(substr($hx, 4, 2)).', 0.08)';
            } elseif (strlen($hx) === 3) {
                $cBg = 'rgba('.hexdec(str_repeat(substr($hx, 0, 1), 2)).', '.hexdec(str_repeat(substr($hx, 1, 1), 2)).', '.hexdec(str_repeat(substr($hx, 2, 1), 2)).', 0.08)';
            }
            $expFile = 'qr_aset_'.$rowQr->aset_id.'_'.md5((string) $rowQr->kode_barang).'.svg';
            $upToDate = isset($setFileQrExact[$expFile]);
            $anyQr = $upToDate || isset($mapFileQrByAsetId[(int) $rowQr->aset_id]);
            $showFile = $upToDate ? $expFile : ($mapFileQrByAsetId[(int) $rowQr->aset_id] ?? null);
            $namaItem = $rowQr->item->nama_aset ?? 'Tanpa Nama';
            $namaKat = $rowQr->kategori->nama_kategori ?? (is_string($rowQr->kategori) ? $rowQr->kategori : '-');
            $namaCab = $rowQr->cabang->nama_cabang ?? '-';
            $ruanganVal = ($rowQr->Ruangan && $rowQr->Ruangan !== '-') ? $rowQr->Ruangan : '-';
            $tipeBerjalanVal = $rowQr->status_berjalan ?? 'Tidak Ada';
            $blobText = strtolower(implode(' ', array_filter([
                $rowQr->kode_aset ?? '',
                $namaItem,
                $rowQr->item->awal_serial ?? '',
                $namaKat,
                $rowQr->kategori->kode_kategori ?? '',
                $namaCab,
                $rowQr->Ruangan ?? '',
                $rowQr->lokasi_saat_ini ?? '',
                $rowQr->merk ?? '',
                $rowQr->nomor_seri ?? '',
                $rowQr->penanggung_jawab ?? '',
                $rowQr->status_aset ?? '',
                $tipeBerjalanVal,
                $rowQr->status_maintenance ?? '',
                $rowQr->status_peleburan ?? '',
                $rowQr->vendor_pengadaan ?? '',
                $rowQr->teknisi ?? '',
                $rowQr->no_berita_acara ?? '',
                $rowQr->riwayat_mutasi ?? '',
                $rowQr->tanggal_pengadaan ?? '',
                $rowQr->unit ?? '',
            ])));

            return [
                'id' => $rowQr->aset_id,
                'nama' => $namaItem,
                'kategori' => $namaKat,
                'status_aset' => $rowQr->status_aset ?? 'N/A',
                'kode_aset' => $rowQr->kode_aset ?? '-',
                'nomor_seri' => $rowQr->nomor_seri ?? '-',
                'merk' => $rowQr->merk ?? '-',
                'cabang' => $namaCab,
                'ruangan' => $ruanganVal,
                'status_berjalan' => $tipeBerjalanVal,
                'warna_bg' => $wBg,
                'card_bg' => $cBg,
                'has_qr' => $anyQr,
                'up_to_date' => $upToDate,
                'file_qr' => $showFile,
                'url_qr' => $showFile ? ($baseQrStorageUrl.'/'.$showFile) : '',
                'search' => $blobText,
            ];
        };

        foreach ($detailAsets as $dtItem) {
            $attr = $siapkanAtributQr($dtItem);
            $dtItem->qr_attr = $attr;
        }

        $semuaAsetGlobal = DetailAset::with(['item', 'kategori', 'cabang'])->orderBy('aset_id', 'desc')->get();
        $katalogSemuaQr = [];
        foreach ($semuaAsetGlobal as $rowGlobal) {
            $katalogSemuaQr[] = $siapkanAtributQr($rowGlobal);
        }

        return view('masteradmin.barcode', compact('detailAsets', 'statuses', 'katalogSemuaQr'));
    }

    // [KUIZ-QR] BACKEND SINGLE QR (Master Admin): Generate 1 file QR Code SVG & simpan permanen di storage/app/public/qrcodes, lalu balas JSON untuk AJAX frontend
    public function generateAndSaveQr(Request $request, $id)
    {
        try {
            $detail = DetailAset::with('item')->findOrFail($id);
            $kodeBarang = $detail->kode_barang;
            // [KUIZ-QR] Hash MD5 dari kode_barang dipakai di nama file: jika kode aset diubah, hash berubah -> tombol "Update QR" otomatis aktif
            $hash = md5($kodeBarang);

            $directory = storage_path('app/public/qrcodes');
            if (! File::exists($directory)) {
                File::makeDirectory($directory, 0755, true);
            }

            // [KUIZ-QR] Hapus file QR SVG versi lama milik aset ini agar storage tidak menumpuk sampah file
            $oldFiles = glob($directory.'/qr_aset_'.$detail->aset_id.'_*.svg') ?: [];
            foreach ($oldFiles as $oldFile) {
                File::delete($oldFile);
            }

            // [KUIZ-QR] Panggil DetailAset::qrSvg() lalu simpan sebagai file .svg yang diakses publik lewat symlink public/storage/qrcodes
            $qrSvg = $detail->qrSvg();
            $filename = 'qr_aset_'.$detail->aset_id.'_'.$hash.'.svg';
            $filepath = $directory.'/'.$filename;
            File::put($filepath, $qrSvg);

            return response()->json([
                'success' => true,
                'message' => 'QR Code berhasil dibuat dan diperbarui!',
                'id' => $detail->aset_id,
                'nama' => $detail->item->nama_aset ?? 'Aset',
                'kode_aset' => $detail->kode_aset ?? $kodeBarang,
                'nomor_seri' => $detail->nomor_seri ?? '-',
                'file_qr' => $filename,
                'url_qr' => asset('storage/qrcodes/'.$filename),
                'size' => DetailAset::QR_SIZE,
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat QR Code! Penyebab: '.$e->getMessage(),
            ]);
        }
    }

    public function barcodeC39Html(Request $request, $id)
    {
        try {
            $detail = DetailAset::with('item')->findOrFail($id);

            return response()->json([
                'success' => true,
                'id' => $detail->aset_id,
                'nama' => $detail->item->nama_aset ?? 'Aset',
                'kode' => $detail->kode_barang,
                'size' => DetailAset::QR_SIZE,
                'html' => $detail->qrSvg(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat QR Code: '.$e->getMessage(),
            ], 500);
        }
    }

    public function downloadLampiran($filename)
    {
        $path = $this->ambilPathLampiranAman((string) $filename);
        $safeFilename = basename($path);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($extension === 'webp') {
            $image = @imagecreatefromwebp($path);
            if ($image !== false) {
                $newFilename = preg_replace('/\.webp$/i', '.jpg', $safeFilename);

                return response()->streamDownload(function () use ($image) {
                    imagejpeg($image, null, 95);
                    imagedestroy($image);
                }, $newFilename, [
                    'Content-Type' => 'image/jpeg',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        return response()->download($path, $safeFilename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function viewLampiran($filename)
    {
        $path = $this->ambilPathLampiranAman((string) $filename);

        return response()->file($path, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox;",
        ]);
    }

    public function viewFotoBarang($filename)
    {
        $path = $this->ambilPathFotoBarangAman((string) $filename);

        return response()->file($path, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; sandbox;",
        ]);
    }

    public function downloadFotoBarang($filename)
    {
        $path = $this->ambilPathFotoBarangAman((string) $filename);
        $safeFilename = basename($path);

        return response()->download($path, $safeFilename, [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function ambilPathFotoBarangAman(string $filename): string
    {
        $cleanFilename = basename(trim($filename));
        if ($cleanFilename === '' || str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\')) {
            abort(403, 'Akses ditolak: Nama file foto tidak valid.');
        }

        $ext = strtolower(pathinfo($cleanFilename, PATHINFO_EXTENSION));
        if (! in_array($ext, ['webp', 'jpg', 'jpeg', 'png'], true)) {
            abort(403, 'Akses ditolak: Format file foto tidak diizinkan.');
        }

        $baseDir = realpath(storage_path('app/public/foto_barang'));
        $fullPath = storage_path('app/public/foto_barang/'.$cleanFilename);
        $realFullPath = realpath($fullPath);

        if ($baseDir === false || $realFullPath === false || ! str_starts_with($realFullPath, $baseDir) || ! is_file($realFullPath)) {
            abort(404, 'Foto barang tidak ditemukan di server.');
        }

        return $realFullPath;
    }

    /**
     * Konversi foto barang ke format WebP, perbaiki orientasi EXIF,
     * perkecil dimensi (maks. 1280px), dan kompresi ukuran secara adaptif.
     */
    private function prosesSimpanFotoBarangWebp(UploadedFile $file, ?string $kodeAset = null): ?string
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath) || ! function_exists('imagewebp')) {
            return null;
        }

        $directory = storage_path('app/public/foto_barang');
        if (! File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        $image = null;

        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('imagecreatefromjpeg')) {
            $image = @imagecreatefromjpeg($realPath);
        } elseif ($ext === 'png' && function_exists('imagecreatefrompng')) {
            $image = @imagecreatefrompng($realPath);
        } elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
            $image = @imagecreatefromwebp($realPath);
        } elseif ($ext === 'gif' && function_exists('imagecreatefromgif')) {
            $image = @imagecreatefromgif($realPath);
        } elseif ($ext === 'bmp' && function_exists('imagecreatefrombmp')) {
            $image = @imagecreatefrombmp($realPath);
        }

        if (! $image && function_exists('imagecreatefromstring')) {
            $rawBytes = @file_get_contents($realPath);
            if ($rawBytes !== false) {
                $image = @imagecreatefromstring($rawBytes);
            }
        }

        if (! $image) {
            return null;
        }

        // Perbaiki orientasi foto dari kamera HP (EXIF Orientation)
        if (in_array($ext, ['jpg', 'jpeg'], true) && function_exists('exif_read_data')) {
            try {
                $exif = @exif_read_data($realPath);
                $orientation = (int) ($exif['Orientation'] ?? 1);
                if ($orientation === 3) {
                    $rotated = @imagerotate($image, 180, 0);
                    if ($rotated) {
                        imagedestroy($image);
                        $image = $rotated;
                    }
                } elseif ($orientation === 6) {
                    $rotated = @imagerotate($image, -90, 0);
                    if ($rotated) {
                        imagedestroy($image);
                        $image = $rotated;
                    }
                } elseif ($orientation === 8) {
                    $rotated = @imagerotate($image, 90, 0);
                    if ($rotated) {
                        imagedestroy($image);
                        $image = $rotated;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if (! imageistruecolor($image) && function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($image);
        }
        @imagealphablending($image, true);
        @imagesavealpha($image, true);

        // Perkecil dimensi secara proporsional agar ukuran file ringan (maks. 1280px)
        $origW = imagesx($image);
        $origH = imagesy($image);
        $maxDim = 1280;

        if ($origW > $maxDim || $origH > $maxDim) {
            $ratio = min($maxDim / max($origW, 1), $maxDim / max($origH, 1));
            $newW = max(1, (int) round($origW * $ratio));
            $newH = max(1, (int) round($origH * $ratio));
            $resized = imagecreatetruecolor($newW, $newH);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
            imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
            imagedestroy($image);
            $image = $resized;
        }

        $baseLabel = $kodeAset ? preg_replace('/[^A-Za-z0-9\-]/', '_', $kodeAset) : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $cleanName = substr(preg_replace('/[^A-Za-z0-9\-]/', '_', (string) $baseLabel), 0, 45) ?: 'aset';
        $filename = time().'_'.bin2hex(random_bytes(4)).'_'.$cleanName.'.webp';
        $filepath = $directory.'/'.$filename;

        // Simpan WebP dengan kompresi adaptif agar ukuran file kecil namun tetap jelas
        $saved = @imagewebp($image, $filepath, 78);
        if ($saved && is_file($filepath)) {
            clearstatcache(true, $filepath);
            if (@filesize($filepath) > 250 * 1024) {
                @imagewebp($image, $filepath, 65);
                clearstatcache(true, $filepath);
            }
            if (@filesize($filepath) > 350 * 1024) {
                @imagewebp($image, $filepath, 52);
                clearstatcache(true, $filepath);
            }
        }

        imagedestroy($image);

        if (! $saved || ! is_file($filepath)) {
            return null;
        }

        return 'foto_barang/'.$filename;
    }

    private function hapusFileFotoBarang(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }
        $cleanName = basename(trim($relativePath));
        if ($cleanName === '' || str_contains($cleanName, '..')) {
            return;
        }
        $baseDir = realpath(storage_path('app/public/foto_barang'));
        $fullPath = storage_path('app/public/foto_barang/'.$cleanName);
        $realFull = realpath($fullPath);
        if ($baseDir !== false && $realFull !== false && str_starts_with($realFull, $baseDir) && is_file($realFull)) {
            @unlink($realFull);
        }
    }

    private function ambilPathLampiranAman(string $filename): string
    {
        $cleanFilename = basename(trim($filename));
        if ($cleanFilename === '' || str_contains($filename, '..') || str_contains($filename, '/') || str_contains($filename, '\\')) {
            abort(403, 'Akses ditolak: Nama file tidak valid.');
        }

        $allowedReadExt = ['webp', 'jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'xls', 'xlsx'];
        $ext = strtolower(pathinfo($cleanFilename, PATHINFO_EXTENSION));
        if (! in_array($ext, $allowedReadExt, true)) {
            abort(403, 'Akses ditolak: Format file tidak diizinkan.');
        }

        $baseDir = realpath(storage_path('app/public/lampiran_aset'));
        $fullPath = storage_path('app/public/lampiran_aset/'.$cleanFilename);
        $realFullPath = realpath($fullPath);

        if ($baseDir === false || $realFullPath === false || ! str_starts_with($realFullPath, $baseDir) || ! is_file($realFullPath)) {
            abort(404, 'File lampiran tidak ditemukan di server.');
        }

        return $realFullPath;
    }

    /**
     * Memastikan Tipe Aset konsisten dengan aturan:
     * - "Aset Berjalan" khusus untuk kategori Kendaraan Operasional.
     * - Aset di Gudang otomatis/direkomendasikan "Aset Tidak Terpakai".
     * - Selain Kendaraan Operasional hanya boleh "Aset Tidak Berjalan" atau "Aset Tidak Terpakai".
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function validasiTipeAsetSesuaiStatus(
        ?string $namaAset,
        ?string $statusBerjalan,
        ?string $ruangan = null,
        ?string $lokasiSaatIni = null,
        $kategori = null
    ): array {
        $valid = DetailAset::validasiAtauSelaraskanTipeAset($namaAset, $statusBerjalan, false, $ruangan, $lokasiSaatIni, $kategori);
        if ($valid !== null) {
            return [$valid, null];
        }

        if (! DetailAset::apakahKendaraanOperasional($namaAset, $kategori)) {
            return [null, 'Tipe Aset "Aset Berjalan" khusus untuk kategori Kendaraan Operasional. Untuk kategori lainnya, pilih Aset Tidak Berjalan atau Aset Tidak Terpakai.'];
        }

        return [null, 'Tipe Aset harus Aset Berjalan, Aset Tidak Berjalan, atau Aset Tidak Terpakai.'];
    }

    private function validasiKeamananFileUpload($file, array $allowedExtensions = FileUploadSecurity::ALLOWED_EXTENSIONS): ?string
    {
        return FileUploadSecurity::validateUploadedFile($file, $allowedExtensions);
    }

    // [KUIZ-IMPORT] Controller utama proses Import Excel/CSV (dipanggil dari POST /masteradmin/data-aset/import & didelegasikan dari AdminAsetController)
    public function importExcel(Request $request)
    {
        // [KUIZ-IMPORT] Validasi Laravel: wajib ada file, hanya izinkan ekstensi xlsx/xls/csv, maksimal 10 MB (10240 KB)
        $request->validate([
            'file_excel' => 'required|file|extensions:xlsx,xls,csv|mimes:xlsx,xls,csv,txt|max:10240',
        ], [
            'file_excel.extensions' => 'Format file harus .xlsx, .xls, atau .csv.',
            'file_excel.mimes' => 'Format file harus .xlsx, .xls, atau .csv yang valid.',
        ]);

        try {
            $file = $request->file('file_excel');
            $ekstensi = strtolower((string) $file->getClientOriginalExtension());
            // [KUIZ-IMPORT] Validasi keamanan berlapis (FileUploadSecurity): cek MIME asli, magic bytes OLE2/OOXML ZIP, & anti-skrip PHP di dalam file
            $pesanErrorExcel = $this->validasiKeamananFileUpload($file, ['xlsx', 'xls', 'csv']);
            if ($pesanErrorExcel !== null) {
                return back()->withErrors([$pesanErrorExcel]);
            }
            // [KUIZ-IMPORT] Panggil class App\Imports\AsetImport untuk membaca isi file sementara ($file->getRealPath()) & simpan ke database
            $importer = new AsetImport;
            $hasil = $importer->import(
                $file->getRealPath(),
                $ekstensi,
                $file->getClientOriginalName()
            );

            // [KUIZ-IMPORT] Susun flash session message (success / warning jika ada duplikat / errors jika kosong) untuk ditampilkan di Frontend
            $notifikasi = self::susunNotifikasiImport($importer, $hasil, $ekstensi);
            if ($notifikasi['type'] === 'errors') {
                return back()->withErrors([$notifikasi['message']]);
            }

            return back()->with($notifikasi['type'], $notifikasi['message']);
        } catch (\Exception $e) {
            return back()->withErrors(['Gagal mengimport data: '.$e->getMessage()]);
        }
    }

    /**
     * Menyusun tipe dan pesan flash notifikasi hasil import aset.
     *
     * @return array{type: 'errors'|'warning'|'success', message: string}
     */
    public static function susunNotifikasiImport(AsetImport $importer, array $hasil, string $ekstensi = 'xlsx'): array
    {
        if ($importer->totalDibaca === 0) {
            $pesanKosong = $ekstensi === 'csv'
                ? 'Tidak ada baris data aset yang dikenali di file CSV. Unduh Template CSV agar format kolom sesuai.'
                : 'Tidak ada sheet inventaris yang dikenali. Judul sheet harus diawali "Inventaris", mis. "Inventaris DMK" atau "Inventaris DMK (Juanda)".';

            return ['type' => 'errors', 'message' => $pesanKosong];
        }

        $contoh = ! empty($importer->contohDuplikat)
            ? ' ('.implode(', ', $importer->contohDuplikat).($importer->totalDuplikat > count($importer->contohDuplikat) ? ', ...' : '').')'
            : '';

        if ($importer->totalMasuk === 0 && $importer->totalDuplikat > 0) {
            return [
                'type' => 'warning',
                'message' => "Data sudah ada! Seluruh {$importer->totalDuplikat} data pada file tersebut sama persis dengan data yang sudah tersimpan di Data Aset{$contoh}.",
            ];
        }

        $total = array_sum($hasil);
        $rincian = collect($hasil)->map(fn ($jumlah, $cabang) => "$cabang ($jumlah)")->implode(', ');

        if ($importer->totalDuplikat > 0) {
            return [
                'type' => 'warning',
                'message' => "Berhasil mengimport {$total} aset baru ({$rincian}). {$importer->totalDuplikat} baris dilewati karena data sudah ada di Data Aset{$contoh}.",
            ];
        }

        return [
            'type' => 'success',
            'message' => "Berhasil mengimport $total aset dari ".count($hasil)." cabang: $rincian",
        ];
    }

    // [KUIZ-IMPORT] Endpoint unduh template import (.xlsx atau .csv) via response()->streamDownload() agar langsung streaming ke browser tanpa simpan file sementara di server
    public function downloadTemplateImport(string $format = 'xlsx')
    {
        $fmt = strtolower(trim($format));

        if ($fmt === 'csv') {
            $rows = AsetImport::dataTemplateImport();

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                // [KUIZ-IMPORT] Tambah UTF-8 BOM (\xEF\xBB\xBF) agar karakter & kolom CSV langsung terbaca rapi saat dibuka di Microsoft Excel
                fwrite($out, "\xEF\xBB\xBF");
                foreach ($rows as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, 'template_import_aset.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        // [KUIZ-IMPORT] Generate file .xlsx pakai PhpSpreadsheet Writer langsung ke php://output
        $spreadsheet = AsetImport::buatTemplateSpreadsheet();

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'template_import_aset.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // [KUIZ-QR] BACKEND MASSAL QR: Generate seluruh QR Code aset sekaligus memakai DetailAset::chunk(200) agar hemat RAM saat aset berjumlah ribuan
    public function generateSemuaQr(Request $request)
    {
        // [KUIZ-QR] Parameter force=true memaksa regenerate semua QR; jika false hanya membuat QR yang belum ada atau kodenya berubah
        $force = filter_var($request->input('force', false), FILTER_VALIDATE_BOOLEAN);

        $directory = storage_path('app/public/qrcodes');
        if (! File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $berhasil = 0;

        DetailAset::chunk(200, function ($asets) use (&$berhasil, $directory, $force) {
            foreach ($asets as $aset) {
                $kodeBarang = $aset->kode_barang;
                $hash = md5($kodeBarang);
                $namaFile = 'qr_aset_'.$aset->aset_id.'_'.$hash.'.svg';
                $pathFile = $directory.'/'.$namaFile;

                if ($force || ! file_exists($pathFile)) {
                    $oldFiles = glob($directory.'/qr_aset_'.$aset->aset_id.'_*.svg') ?: [];
                    foreach ($oldFiles as $old) {
                        @unlink($old);
                    }

                    file_put_contents($pathFile, $aset->qrSvg());
                    $berhasil++;
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Berhasil memproses {$berhasil} label QR Code!",
        ]);
    }

    public function bulkDelete(Request $request)
    {
        $rawIds = $request->input('ids');
        $rawList = is_array($rawIds)
            ? $rawIds
            : array_filter(array_map('trim', explode(',', (string) $rawIds)), fn (string $v) => $v !== '');

        $selectAll = filter_var($request->input('select_all', false), FILTER_VALIDATE_BOOLEAN);
        $rawExcluded = $request->input('excluded_ids', []);
        $excludedList = is_array($rawExcluded)
            ? $rawExcluded
            : array_filter(array_map('trim', explode(',', (string) $rawExcluded)), fn (string $v) => $v !== '');

        $ids = DetailAset::resolveIdsUntukBulkDelete(
            $rawList,
            $selectAll,
            $excludedList,
            $request->input('search'),
            $request->input('filter_tipe'),
            $request->only(['filter_cabang', 'filter_tahun', 'filter_bulan'])
        );

        if (empty($ids)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilih minimal satu aset untuk dihapus.',
                ], 422);
            }

            return redirect()->back()->withErrors(['Pilih minimal satu aset untuk dihapus.']);
        }

        $fotoListBulk = DetailAset::query()
            ->whereIn('aset_id', $ids)
            ->whereNotNull('foto_barang')
            ->pluck('foto_barang')
            ->filter()
            ->all();

        $hasil = DetailAset::hapusMassalDanBersihkan($ids);

        foreach ($fotoListBulk as $fpBulk) {
            $this->hapusFileFotoBarang((string) $fpBulk);
        }
        $jmlTerhapus = (int) ($hasil['deleted'] ?? 0);
        $kodeList = is_array($hasil['kodes'] ?? null) ? $hasil['kodes'] : [];
        $infoCleanup = DetailAset::formatRingkasanPembersihan($hasil['cleanup']);

        if ($jmlTerhapus > 0 && class_exists(RiwayatAktivitas::class)) {
            try {
                $ringkasanKode = ! empty($kodeList)
                    ? (' ['.implode(', ', array_slice($kodeList, 0, 5)).(count($kodeList) > 5 ? ', ...' : '').']')
                    : '';
                RiwayatAktivitas::create([
                    'user_id' => Auth::id(),
                    'aktivitas' => 'Menghapus '.$jmlTerhapus.' data aset melalui checklist'
                        .($selectAll ? ' (semua halaman)' : '')
                        .$ringkasanKode
                        .$infoCleanup,
                    'modul' => 'Data Aset',
                    'status' => 'Peringatan',
                ]);
            } catch (\Throwable $e) {
            }
        }

        $pesan = $jmlTerhapus.' data aset berhasil dihapus secara massal.'.$infoCleanup;
        session()->flash('success', $pesan);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'deleted' => $jmlTerhapus,
                'cleanup' => $hasil['cleanup'],
                'message' => $pesan,
            ]);
        }

        return redirect()->back()->with('success', $pesan);
    }

    public function ambilCabangExport(Request $request)
    {
        $data = app(AsetExcelExportService::class)->ambilDaftarCabangUntukExport(
            $request->input('search'),
            $request->input('filter_tipe'),
            $request->only(['filter_cabang', 'filter_tahun', 'filter_bulan'])
        );

        return response()->json([
            'success' => true,
            'cabangs' => $data['cabangs'],
            'total_semua_aset' => $data['total_semua_aset'],
            'total_terfilter' => $data['total_terfilter'],
        ]);
    }

    public function exportExcel(Request $request)
    {
        $cabangSelection = trim((string) $request->input('cabang_id', ''));
        if ($cabangSelection === '') {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilih cabang yang akan dicetak ke Excel terlebih dahulu.',
                ], 422);
            }

            return redirect()->back()->withErrors(['Pilih cabang yang akan dicetak ke Excel terlebih dahulu.']);
        }

        $service = app(AsetExcelExportService::class);

        try {
            $spreadsheet = $service->buatSpreadsheet($cabangSelection, [
                'pic' => trim((string) $request->input('pic', '')),
                'sumber_harga' => trim((string) $request->input('sumber_harga', '')),
                'search' => $request->input('search'),
                'filter_tipe' => $request->input('filter_tipe'),
                'filter_tambahan' => $request->only(['filter_cabang', 'filter_tahun', 'filter_bulan']),
                'terapkan_filter' => filter_var($request->input('terapkan_filter', false), FILTER_VALIDATE_BOOLEAN),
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

        $namaFile = $service->buatNamaFileExport($cabangSelection);
        $labelCabang = strtolower($cabangSelection) === 'all'
            ? 'Semua Cabang (Multi-Sheet)'
            : (Cabang::whereIn('id', array_filter(array_map('intval', explode(',', $cabangSelection))))->pluck('nama_cabang')->implode(', ') ?: 'Cabang');

        if (class_exists(RiwayatAktivitas::class)) {
            try {
                RiwayatAktivitas::create([
                    'user_id' => Auth::id(),
                    'aktivitas' => 'Mencetak / mengekspor Excel Data Aset ('.$labelCabang.')',
                    'modul' => 'Data Aset',
                    'status' => 'Info',
                ]);
            } catch (\Throwable $e) {
            }
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
