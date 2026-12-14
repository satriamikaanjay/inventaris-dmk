<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'cabang_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('cabang_id')->nullable()->after('role')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'cabang_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('cabang_id');
            });
        }
    }
};
