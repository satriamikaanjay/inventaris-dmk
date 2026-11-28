<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pengajuan_asets')) {
            return;
        }

        Schema::table('pengajuan_asets', function (Blueprint $table) {
            if (!Schema::hasColumn('pengajuan_asets', 'data_stok_id')) {
                $table->unsignedBigInteger('data_stok_id')->nullable()->index()->after('aset_id');
            }
            if (!Schema::hasColumn('pengajuan_asets', 'satuan')) {
                $table->string('satuan', 50)->nullable()->after('unit_jumlah');
            }
            if (!Schema::hasColumn('pengajuan_asets', 'stok_sudah_dipotong')) {
                $table->boolean('stok_sudah_dipotong')->default(false)->after('status');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('pengajuan_asets')) {
            return;
        }

        Schema::table('pengajuan_asets', function (Blueprint $table) {
            $dropCols = [];
            foreach (['data_stok_id', 'satuan', 'stok_sudah_dipotong'] as $col) {
                if (Schema::hasColumn('pengajuan_asets', $col)) {
                    $dropCols[] = $col;
                }
            }
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
