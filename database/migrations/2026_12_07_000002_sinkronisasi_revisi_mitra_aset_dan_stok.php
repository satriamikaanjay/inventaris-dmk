<?php

use App\Models\DataStok;
use App\Models\DetailAset;
use App\Models\Kategori;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kategoris')) {
            Kategori::selaraskanKategoriMurni(true);
        }

        if (Schema::hasTable('detail_aset') && Schema::hasTable('kategoris')) {
            DetailAset::selaraskanTipeBerjalanDatabase(true);
        }

        if (Schema::hasTable('data_stoks')) {
            DataStok::pastikanKolomBatasRestok();
            foreach (DataStok::query()->get() as $stok) {
                $aturan = DataStok::aturanRestokDefault($stok->nama_barang, $stok->satuan);
                $perluSimpan = false;
                if ($stok->batas_restok === null || (int) $stok->batas_restok < 1) {
                    $stok->batas_restok = $aturan['batas_restok'];
                    $perluSimpan = true;
                }
                if (trim((string) ($stok->satuan_besar ?? '')) === '') {
                    $stok->satuan_besar = $aturan['satuan_besar'];
                    $perluSimpan = true;
                }
                if ($perluSimpan) {
                    $stok->save();
                }
            }
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan data aset/stok lama
    }
};
