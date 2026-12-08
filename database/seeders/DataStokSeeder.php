<?php

namespace Database\Seeders;

use App\Models\DataStok;
use Illuminate\Database\Seeder;

class DataStokSeeder extends Seeder
{
    /**
     * Daftar stok awal sesuai catatan persediaan DMK.
     *
     * @return array<int, array{urutan: int, nama_barang: string, jumlah: int, satuan: string, keterangan: ?string}>
     */
    public static function daftarAwal(): array
    {
        return [
            ['urutan' => 1,  'nama_barang' => 'Lakban Dmk',        'jumlah' => 1968, 'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 2,  'nama_barang' => 'Lakban Merah',      'jumlah' => 133,  'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 3,  'nama_barang' => 'Lakban Biru',       'jumlah' => 102,  'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 4,  'nama_barang' => 'Lakban Bening',     'jumlah' => 136,  'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 5,  'nama_barang' => 'Lakban Cokelat',    'jumlah' => 137,  'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 6,  'nama_barang' => 'Lakban Hijau',      'jumlah' => 126,  'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 7,  'nama_barang' => 'Lakban Kuning',     'jumlah' => 254,  'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 8,  'nama_barang' => 'Lakban Fregile',    'jumlah' => 29,   'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 9,  'nama_barang' => 'Thermal Label',     'jumlah' => 87,   'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 10, 'nama_barang' => 'Kertas A4',         'jumlah' => 12,   'satuan' => 'Rim',   'keterangan' => null],
            ['urutan' => 11, 'nama_barang' => 'Wrapping',          'jumlah' => 4,    'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 12, 'nama_barang' => 'Tali stripping',    'jumlah' => 2,    'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 13, 'nama_barang' => 'Kertas 2 Ply',      'jumlah' => 0,    'satuan' => '-',     'keterangan' => 'Stok kosong'],
            ['urutan' => 14, 'nama_barang' => 'Bubble Wrap',       'jumlah' => 2,    'satuan' => 'Ball',  'keterangan' => null],
            ['urutan' => 15, 'nama_barang' => 'Gesper',            'jumlah' => 1,    'satuan' => 'Kg',    'keterangan' => null],
            ['urutan' => 16, 'nama_barang' => 'Tali rafia',        'jumlah' => 1,    'satuan' => 'Ball',  'keterangan' => null],
            ['urutan' => 17, 'nama_barang' => 'Tinta Spidol',      'jumlah' => 12,   'satuan' => 'Botol', 'keterangan' => null],
            ['urutan' => 18, 'nama_barang' => 'Plastik Buah besar','jumlah' => 2,    'satuan' => 'Roll',  'keterangan' => null],
            ['urutan' => 19, 'nama_barang' => 'Paku Packing',      'jumlah' => 3,    'satuan' => 'Kilo',  'keterangan' => null],
            ['urutan' => 20, 'nama_barang' => 'Galon Cleo',        'jumlah' => 10,   'satuan' => 'Buah',  'keterangan' => null],
            ['urutan' => 21, 'nama_barang' => 'Galon Aqua',        'jumlah' => 6,    'satuan' => 'Buah',  'keterangan' => null],
            ['urutan' => 22, 'nama_barang' => 'Kayu Packing',      'jumlah' => 356,  'satuan' => 'Ikat',  'keterangan' => null],
            ['urutan' => 23, 'nama_barang' => 'Kardus',            'jumlah' => 1,    'satuan' => 'Ikat',  'keterangan' => null],
            ['urutan' => 24, 'nama_barang' => 'Pallet',            'jumlah' => 5,    'satuan' => 'Biji',  'keterangan' => null],
        ];
    }

    public function run(): void
    {
        DataStok::pastikanKolomBatasRestok();
        foreach (self::daftarAwal() as $item) {
            $aturan = DataStok::aturanRestokDefault($item['nama_barang'], $item['satuan']);
            DataStok::firstOrCreate(
                ['nama_barang' => $item['nama_barang']],
                $item + $aturan
            );
        }
    }
}
