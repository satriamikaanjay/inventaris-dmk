<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CabangController extends Controller
{
    public function index()
    {
        Cabang::pastikanHeadOfficeSelaras();
        $semua = Cabang::withCount('asets')->orderBy('nama_cabang')->get();
        $terpisah = Cabang::pisahkanHeadOfficeDanCabang($semua);
        $headOffice = $terpisah['head_office'];
        $cabangs = $terpisah['cabangs'];

        return view('masteradmin.cabang', compact('cabangs', 'headOffice'));
    }

    public function store(Request $request)
    {
        Cabang::pastikanHeadOfficeSelaras();
        $this->rapikanInput($request);

        if (Cabang::apakahHeadOffice($request->nama_cabang)) {
            $sudahAdaHo = Cabang::get()->first(fn (Cabang $c) => Cabang::apakahHeadOffice($c->nama_cabang));
            if ($sudahAdaHo) {
                return redirect()->route('cabang.index')->withErrors([
                    'Head Office (Kantor Pusat) berdiri sendiri dan sudah terdaftar di sistem.',
                ]);
            }
        }

        $request->validate([
            'nama_cabang' => ['required', 'string', 'max:100', 'unique:cabangs,nama_cabang'],
        ], $this->pesan());

        Cabang::create(['nama_cabang' => $request->nama_cabang]);

        return redirect()->route('cabang.index')
            ->with('success', 'Cabang "' . $request->nama_cabang . '" berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $cabang = Cabang::findOrFail($id);
        $this->rapikanInput($request);

        $request->validate([
            'nama_cabang' => [
                'required', 'string', 'max:100',
                Rule::unique('cabangs', 'nama_cabang')->ignore($cabang->id),
            ],
        ], $this->pesan());

        $cabang->update(['nama_cabang' => $request->nama_cabang]);

        return redirect()->route('cabang.index')->with('success', 'Cabang berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $cabang = Cabang::withCount('asets')->findOrFail($id);

        if ($cabang->asets_count > 0) {
            return redirect()->route('cabang.index')->withErrors([
                'Cabang "' . $cabang->nama_cabang . '" masih memiliki ' . $cabang->asets_count . ' aset, jadi tidak bisa dihapus.',
            ]);
        }

        $cabang->delete();

        return redirect()->route('cabang.index')->with('success', 'Cabang berhasil dihapus.');
    }

    private function rapikanInput(Request $request): void
    {
        $bersih = trim(preg_replace('/\s+/', ' ', (string) $request->input('nama_cabang')));
        $request->merge([
            'nama_cabang' => Cabang::normalisasiNama($bersih),
        ]);
    }

    private function pesan(): array
    {
        return [
            'nama_cabang.required' => 'Nama cabang wajib diisi.',
            'nama_cabang.unique'   => 'Nama cabang sudah ada.',
            'nama_cabang.max'      => 'Nama cabang maksimal 100 karakter.',
        ];
    }
}
