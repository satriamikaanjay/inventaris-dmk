<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengajuan_asets') && ! Schema::hasColumn('pengajuan_asets', 'keputusan_aset')) {
            Schema::table('pengajuan_asets', function (Blueprint $table) {
                $table->string('keputusan_aset', 50)->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pengajuan_asets') && Schema::hasColumn('pengajuan_asets', 'keputusan_aset')) {
            Schema::table('pengajuan_asets', function (Blueprint $table) {
                $table->dropColumn('keputusan_aset');
            });
        }
    }
};
