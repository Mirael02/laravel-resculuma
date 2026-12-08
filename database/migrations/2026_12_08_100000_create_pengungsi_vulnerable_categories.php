<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengungsi', function (Blueprint $table) {
            $table->enum('kelompok_rentan', [
                'balita',
                'ibu_hamil',
                'ibu_menyusui',
                'lansia',
                'disabilitas',
            ])->nullable()->change();
        });

        Schema::create('pengungsi_kelompok_rentan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengungsi_id')->constrained('pengungsi')->cascadeOnDelete();
            $table->string('kategori', 30);
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamps();
            $table->unique(['pengungsi_id', 'kategori'], 'pengungsi_kategori_unique');
        });

        // Migrasikan kategori lama ke tabel relasi agar data yang sudah ada tetap terbaca.
        DB::table('pengungsi')
            ->whereNotNull('kelompok_rentan')
            ->orderBy('id')
            ->chunk(500, function ($pengungsis) {
                foreach ($pengungsis as $pengungsi) {
                    DB::table('pengungsi_kelompok_rentan')->insertOrIgnore([
                        'pengungsi_id' => $pengungsi->id,
                        'kategori' => $pengungsi->kelompok_rentan,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengungsi_kelompok_rentan');

        Schema::table('pengungsi', function (Blueprint $table) {
            $table->enum('kelompok_rentan', [
                'balita',
                'ibu_hamil',
                'lansia',
            ])->nullable(false)->default('balita')->change();
        });
    }
};
