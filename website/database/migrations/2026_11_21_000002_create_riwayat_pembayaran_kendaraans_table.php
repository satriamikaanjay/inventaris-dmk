<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('riwayat_pembayaran_kendaraans')) {
            Schema::create('riwayat_pembayaran_kendaraans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('aset_id')->index();
                $table->string('kode_aset', 120)->nullable();
                $table->string('nama_aset', 180)->nullable();
                $table->string('merk', 150)->nullable();
                $table->string('cabang_nama', 150)->nullable();
                $table->date('pajak_tahunan_terakhir')->nullable();
                $table->date('pajak_tahunan_selanjutnya')->nullable();
                $table->date('pajak_5_tahunan_terakhir')->nullable();
                $table->date('pajak_5_tahunan_selanjutnya')->nullable();
                $table->date('kir_terakhir')->nullable();
                $table->date('kir_selanjutnya')->nullable();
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
        Schema::dropIfExists('riwayat_pembayaran_kendaraans');
    }
};
