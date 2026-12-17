<?php

use App\Models\Cabang;
use App\Models\DataStok;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('riwayat_perpindahans')) {
            Schema::create('riwayat_perpindahans', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('aset_id')->nullable()->index();
                $table->string('kode_aset', 120)->nullable()->index();
                $table->string('nama_aset', 255)->nullable();
                $table->unsignedBigInteger('kategori_id')->nullable();
                $table->string('kategori_nama', 120)->nullable();
                $table->unsignedBigInteger('cabang_asal_id')->nullable();
                $table->string('cabang_asal', 120)->nullable();
                $table->string('ruangan_asal', 120)->nullable();
                $table->unsignedBigInteger('cabang_tujuan_id')->nullable();
                $table->string('cabang_tujuan', 120)->nullable();
                $table->string('ruangan_tujuan', 120)->nullable();
                $table->string('penanggung_jawab', 150)->nullable();
                $table->string('sumber', 60)->default('Edit Aset');
                $table->string('nomor_referensi', 100)->nullable();
                $table->text('keterangan')->nullable();
                $table->date('tanggal_perpindahan')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // Normalisasi cabang HO -> Head Office dan penggabungan stok Aqua+Cleo -> Air Mineral, Paku Packing -> Paku
        Cabang::pastikanHeadOfficeSelaras(true);
        DataStok::selaraskanNamaStokResmi(true);
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_perpindahans');
    }
};
