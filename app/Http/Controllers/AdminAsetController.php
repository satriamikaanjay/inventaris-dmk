<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\DetailAset;
use App\Models\Item;
use App\Models\Kategori;
use App\Models\StatusAset;
use App\Support\RolePermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAsetController extends Controller
{
    public function index(Request $request)
    {
        Kategori::selaraskanKategoriMurni();
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $items = Item::orderBy('kategori_id')->orderBy('urutan')->get();
        $statuses = StatusAset::all();
        $cabangs = Cabang::withCount('asets')->orderBy('nama_cabang')->get();

        $query = DetailAset::queryTerfilter(
            $request->input('search'),
            $request->input('filter_tipe'),
            $request->input('sort'),
            $request->only(['filter_cabang', 'filter_tahun', 'filter_bulan'])
        );

        $totalHarga = DetailAset::totalHarga($query);
        $daftarTahun = DetailAset::daftarTahunPengadaan();

        $detailAsets = $query->paginate(100)->withQueryString();

        return view('admin.data_aset', compact('detailAsets', 'kategoris', 'items', 'cabangs', 'statuses', 'totalHarga', 'daftarTahun'));
    }

    private function cekIzin(Request $request, string $aksi, string $pesan)
    {
        $role = Auth::check() ? Auth::user()->role : null;
        if (! RolePermission::can($role, 'data_aset', $aksi)) {
            return RolePermission::denyResponse($request, $pesan);
        }

        return null;
    }

    public function store(Request $request)
    {
        if ($resp = $this->cekIzin($request, 'create', 'Anda tidak memiliki izin menambah Data Aset. Hubungi Master Admin.')) {
            return $resp;
        }

        return app(ItemController::class)->storeDetail($request);
    }

    public function update(Request $request, $id)
    {
        if ($resp = $this->cekIzin($request, 'edit', 'Anda tidak memiliki izin mengubah Data Aset. Hubungi Master Admin.')) {
            return $resp;
        }

        return app(ItemController::class)->updateDetail($request, $id);
    }

    public function destroy(Request $request, $id)
    {
        if ($resp = $this->cekIzin($request, 'delete', 'Anda tidak memiliki izin menghapus Data Aset. Hubungi Master Admin.')) {
            return $resp;
        }

        return app(ItemController::class)->destroyDetail($request, $id);
    }

    public function bulkDelete(Request $request)
    {
        if ($resp = $this->cekIzin($request, 'delete', 'Anda tidak memiliki izin menghapus Data Aset. Hubungi Master Admin.')) {
            return $resp;
        }

        return app(ItemController::class)->bulkDelete($request);
    }

    // [KUIZ-IMPORT] Endpoint Import khusus role Admin: cek permission 'create' dari Roles & Permissions dulu, lalu delegasi ke ItemController::importExcel()
    public function importExcel(Request $request)
    {
        if ($resp = $this->cekIzin($request, 'create', 'Anda tidak memiliki izin mengimpor Data Aset. Hubungi Master Admin.')) {
            return $resp;
        }

        return app(ItemController::class)->importExcel($request);
    }

    // [KUIZ-IMPORT] Endpoint Unduh Template khusus role Admin: wajib punya izin 'create' sebelum mengunduh template xlsx/csv
    public function downloadTemplateImport(Request $request, string $format = 'xlsx')
    {
        if ($resp = $this->cekIzin($request, 'create', 'Anda tidak memiliki izin mengunduh template import Data Aset.')) {
            return $resp;
        }

        return app(ItemController::class)->downloadTemplateImport($format);
    }

    public function viewLampiran($filename)
    {
        return app(ItemController::class)->viewLampiran($filename);
    }

    public function downloadLampiran($filename)
    {
        return app(ItemController::class)->downloadLampiran($filename);
    }

    public function viewFotoBarang($filename)
    {
        return app(ItemController::class)->viewFotoBarang($filename);
    }

    public function downloadFotoBarang($filename)
    {
        return app(ItemController::class)->downloadFotoBarang($filename);
    }

    public function ambilCabangExport(Request $request)
    {
        if ($resp = $this->cekIzin($request, 'export', 'Anda tidak memiliki izin mengekspor / mencetak Excel Data Aset. Hubungi Master Admin.')) {
            return $resp;
        }

        return app(ItemController::class)->ambilCabangExport($request);
    }

    public function exportExcel(Request $request)
    {
        if ($resp = $this->cekIzin($request, 'export', 'Anda tidak memiliki izin mengekspor / mencetak Excel Data Aset. Hubungi Master Admin.')) {
            return $resp;
        }

        return app(ItemController::class)->exportExcel($request);
    }
}
