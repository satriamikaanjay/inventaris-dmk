<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pembayaran_sewa_bangunans') && ! Schema::hasColumn('pembayaran_sewa_bangunans', 'jenis_sewa')) {
            Schema::table('pembayaran_sewa_bangunans', function (Blueprint $table) {
                $table->string('jenis_sewa', 50)->nullable()->after('aset_id');
            });
        }

        if (Schema::hasTable('riwayat_pembayaran_sewa_bangunans') && ! Schema::hasColumn('riwayat_pembayaran_sewa_bangunans', 'jenis_sewa')) {
            Schema::table('riwayat_pembayaran_sewa_bangunans', function (Blueprint $table) {
                $table->string('jenis_sewa', 50)->nullable()->after('cabang_nama');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pembayaran_sewa_bangunans') && Schema::hasColumn('pembayaran_sewa_bangunans', 'jenis_sewa')) {
            Schema::table('pembayaran_sewa_bangunans', function (Blueprint $table) {
                $table->dropColumn('jenis_sewa');
            });
        }

        if (Schema::hasTable('riwayat_pembayaran_sewa_bangunans') && Schema::hasColumn('riwayat_pembayaran_sewa_bangunans', 'jenis_sewa')) {
            Schema::table('riwayat_pembayaran_sewa_bangunans', function (Blueprint $table) {
                $table->dropColumn('jenis_sewa');
            });
        }
    }
};
