<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_stoks') && !Schema::hasColumn('data_stoks', 'foto_barang')) {
            Schema::table('data_stoks', function (Blueprint $table) {
                $table->string('foto_barang', 255)->nullable()->after('keterangan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('data_stoks') && Schema::hasColumn('data_stoks', 'foto_barang')) {
            Schema::table('data_stoks', function (Blueprint $table) {
                $table->dropColumn('foto_barang');
            });
        }
    }
};
