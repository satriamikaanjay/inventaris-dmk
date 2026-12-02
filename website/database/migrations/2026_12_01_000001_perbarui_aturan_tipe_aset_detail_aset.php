<?php

use App\Models\DetailAset;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('detail_aset') || !Schema::hasColumn('detail_aset', 'status_berjalan')) {
            return;
        }

        try {
            $col = DB::select("SHOW COLUMNS FROM `detail_aset` LIKE 'status_berjalan'");
            if (!empty($col) && isset($col[0]->Type) && str_contains(strtolower((string) $col[0]->Type), 'enum')) {
                DB::statement("ALTER TABLE `detail_aset` MODIFY COLUMN `status_berjalan` VARCHAR(100) NULL DEFAULT 'Aset Tidak Berjalan'");
            }
        } catch (\Throwable $e) {
        }

        $itemsMap = [];
        if (Schema::hasTable('items')) {
            foreach (DB::table('items')->select('id', 'nama_aset')->get() as $it) {
                $itemsMap[(int) $it->id] = (string) ($it->nama_aset ?? '');
            }
        }

        DB::table('detail_aset')
            ->select('aset_id', 'item_id', 'Ruangan', 'lokasi_saat_ini', 'status_berjalan')
            ->orderBy('aset_id')
            ->chunkById(500, function ($rows) use ($itemsMap) {
                foreach ($rows as $row) {
                    $namaAset = $itemsMap[(int) ($row->item_id ?? 0)] ?? '';
                    $target = DetailAset::tentukanTipeAsetOtomatis(
                        $namaAset,
                        $row->Ruangan ?? null,
                        $row->lokasi_saat_ini ?? null
                    );

                    if (trim((string) ($row->status_berjalan ?? '')) !== $target) {
                        DB::table('detail_aset')
                            ->where('aset_id', $row->aset_id)
                            ->update(['status_berjalan' => $target]);
                    }
                }
            }, 'aset_id');
    }

    public function down(): void
    {
        // Tidak perlu revert otomatis karena penyesuaian aturan bisnis Tipe Aset.
    }
};
