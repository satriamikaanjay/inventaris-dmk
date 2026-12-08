<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use App\Models\Kategori;
use App\Models\RiwayatAktivitas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class KategoriController extends Controller
{
    private function catatRiwayat(string $aktivitas, string $modul = 'Kategori Aset', string $status = 'Berhasil'): void
    {
        if (!class_exists(RiwayatAktivitas::class)) {
            return;
        }

        try {
            $userId = Auth::id();
            $sudahAda = RiwayatAktivitas::where('user_id', $userId)
                ->where('aktivitas', $aktivitas)
                ->where('created_at', '>=', now()->subSeconds(10))
                ->exists();

            if ($sudahAda) {
                return;
            }

            $riwayat = new RiwayatAktivitas();
            $table = $riwayat->getTable();
            $data = [];

            if (Schema::hasColumn($table, 'user_id')) {
                $data['user_id'] = $userId;
            }
            if (Schema::hasColumn($table, 'aktivitas')) {
                $data['aktivitas'] = $aktivitas;
            }
            if (Schema::hasColumn($table, 'modul')) {
                $data['modul'] = $modul;
            }
            if (Schema::hasColumn($table, 'status')) {
                $data['status'] = $status;
            }

            $riwayat->forceFill($data)->save();
        } catch (\Throwable $e) {
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'kode_kategori' => 'required|string|max:50',
        ]);

        $kategori = Kategori::create([
            'nama_kategori' => $request->nama_kategori,
            'kode_kategori' => $request->kode_kategori,
        ]);

        $this->catatRiwayat(
            'Menambah kategori aset baru: ' . $kategori->nama_kategori . ' (' . $kategori->kode_kategori . ')',
            'Kategori Aset',
            'Berhasil'
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Kategori baru berhasil ditambahkan!'
            ]);
        }

        return redirect()->back()->with('success', 'Kategori baru berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $kategori = Kategori::findOrFail($id);
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:255', Rule::unique('kategoris', 'nama_kategori')->ignore($kategori->id)],
            'kode_kategori' => ['required', 'string', 'max:50', Rule::unique('kategoris', 'kode_kategori')->ignore($kategori->id)],
        ], [
            'nama_kategori.unique' => 'Nama kategori sudah digunakan.',
            'kode_kategori.unique' => 'Kode kategori sudah digunakan.',
        ]);

        $namaLama = $kategori->nama_kategori;
        $kodeLama = (string) $kategori->kode_kategori;
        $validated['kode_kategori'] = strtoupper(trim((string) $validated['kode_kategori']));
        $validated['nama_kategori'] = trim((string) $validated['nama_kategori']);

        $kategori->update($validated);
        $jmlKodeBerubah = Kategori::sinkronkanAwalanKodeAset((int) $kategori->id, (string) $kategori->kode_kategori, $kodeLama);

        if (Schema::hasTable('detail_aset') && Schema::hasColumn('detail_aset', 'kategori')) {
            \Illuminate\Support\Facades\DB::table('detail_aset')
                ->where('kategori_id', $kategori->id)
                ->update(['kategori' => $kategori->nama_kategori]);
        }

        $infoKode = $jmlKodeBerubah > 0 ? " ({$jmlKodeBerubah} kode aset ikut diperbarui)" : '';
        $this->catatRiwayat(
            'Memperbarui kategori aset: ' . $namaLama . ' (' . $kodeLama . ') menjadi ' . $kategori->nama_kategori . ' (' . $kategori->kode_kategori . ')' . $infoKode,
            'Kategori Aset',
            'Informasi'
        );

        $pesanSukses = 'Kategori berhasil diperbarui!' . $infoKode;
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $pesanSukses,
            ]);
        }

        return redirect()->back()->with('success', $pesanSukses);
    }

    public function destroy(Request $request, $id)
    {
        $kategori = Kategori::findOrFail($id);
        $namaKat = $kategori->nama_kategori;
        $kodeKat = $kategori->kode_kategori;

        try {
            $kategori->delete();
        } catch (QueryException $e) {
            $pesan = 'Kategori tidak dapat dihapus karena masih digunakan oleh data lain.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $pesan], 422);
            }
            return redirect()->back()->withErrors([$pesan]);
        }

        $this->catatRiwayat(
            'Menghapus kategori aset: ' . $namaKat . ' (' . $kodeKat . ')',
            'Kategori Aset',
            'Peringatan'
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil dihapus!'
            ]);
        }

        return redirect()->back()->with('success', 'Kategori berhasil dihapus!');
    }
}