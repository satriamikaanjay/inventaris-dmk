<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('data_stoks')) {
            Schema::create('data_stoks', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('urutan')->default(0);
                $table->string('nama_barang', 255);
                $table->unsignedInteger('jumlah')->default(0);
                $table->string('satuan', 50)->default('-');
                $table->string('keterangan', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('data_stoks');
    }
};
