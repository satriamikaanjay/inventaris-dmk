<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pembayaran_sewa_bangunans')) {
            Schema::create('pembayaran_sewa_bangunans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('aset_id')->unique();
                $table->date('kontrak_tahunan_terakhir')->nullable();
                $table->date('kontrak_tahunan_selanjutnya')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('riwayat_pembayaran_sewa_bangunans')) {
            Schema::create('riwayat_pembayaran_sewa_bangunans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('aset_id')->index();
                $table->string('kode_aset', 120)->nullable();
                $table->string('nama_aset', 180)->nullable();
                $table->string('merk', 150)->nullable();
                $table->string('cabang_nama', 150)->nullable();
                $table->date('kontrak_tahunan_terakhir')->nullable();
                $table->date('kontrak_tahunan_selanjutnya')->nullable();
                $table->text('ringkasan_perubahan')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('user_nama', 150)->nullable();
                $table->string('user_role', 60)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pembayaran_sewa_bangunans');
        Schema::dropIfExists('pembayaran_sewa_bangunans');
    }
};
