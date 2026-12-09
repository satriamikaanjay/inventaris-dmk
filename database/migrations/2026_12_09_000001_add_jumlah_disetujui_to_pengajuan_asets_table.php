<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengajuan_asets') && ! Schema::hasColumn('pengajuan_asets', 'jumlah_disetujui')) {
            Schema::table('pengajuan_asets', function (Blueprint $table) {
                $table->integer('jumlah_disetujui')->nullable()->after('unit_jumlah');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengajuan_asets') && Schema::hasColumn('pengajuan_asets', 'jumlah_disetujui')) {
            Schema::table('pengajuan_asets', function (Blueprint $table) {
                $table->dropColumn('jumlah_disetujui');
            });
        }
    }
};
