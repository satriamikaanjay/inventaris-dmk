<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pembayaran_kendaraans')) {
            Schema::create('pembayaran_kendaraans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('aset_id')->unique();
                $table->date('pajak_tahunan_terakhir')->nullable();
                $table->date('pajak_tahunan_selanjutnya')->nullable();
                $table->date('pajak_5_tahunan_terakhir')->nullable();
                $table->date('pajak_5_tahunan_selanjutnya')->nullable();
                $table->date('kir_terakhir')->nullable();
                $table->date('kir_selanjutnya')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_kendaraans');
    }
};
