<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_warga', function (Blueprint $table) {
            $table->foreignId('id_posko')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_on_duty')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_on_duty');
        });

        // id_posko sengaja tetap nullable agar laporan tanpa posko terpilih
        // tetap dapat dipertahankan ketika migration di-rollback.
    }
};
