<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_stoks') && ! Schema::hasColumn('data_stoks', 'harga')) {
            Schema::table('data_stoks', function (Blueprint $table) {
                $table->decimal('harga', 15, 2)->default(0)->after('nama_barang');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('data_stoks') && Schema::hasColumn('data_stoks', 'harga')) {
            Schema::table('data_stoks', function (Blueprint $table) {
                $table->dropColumn('harga');
            });
        }
    }
};
