<?php

use App\Models\Kategori;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Kategori::selaraskanKategoriMurni();
    }

    public function down(): void
    {
        // Penyelarasan kategori bersifat satu arah mengikuti standar kategori murni terbaru.
    }
};
