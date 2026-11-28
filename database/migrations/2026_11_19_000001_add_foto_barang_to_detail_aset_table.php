<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('detail_aset') && !Schema::hasColumn('detail_aset', 'foto_barang')) {
            Schema::table('detail_aset', function (Blueprint $table) {
                $table->string('foto_barang', 255)->nullable()->after('lampiran');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('detail_aset') && Schema::hasColumn('detail_aset', 'foto_barang')) {
            Schema::table('detail_aset', function (Blueprint $table) {
                $table->dropColumn('foto_barang');
            });
        }
    }
};
