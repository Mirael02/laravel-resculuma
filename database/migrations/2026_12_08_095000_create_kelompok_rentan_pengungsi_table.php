<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelompok_rentan_pengungsi', function (Blueprint $table) {
            $table->string('kode', 30)->primary();
            $table->string('nama', 60);
        });

        DB::table('kelompok_rentan_pengungsi')->insert([
            ['kode' => 'balita', 'nama' => 'Balita'],
            ['kode' => 'ibu_hamil', 'nama' => 'Ibu Hamil'],
            ['kode' => 'ibu_menyusui', 'nama' => 'Ibu Menyusui'],
            ['kode' => 'lansia', 'nama' => 'Lansia'],
            ['kode' => 'disabilitas', 'nama' => 'Penyandang Disabilitas'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('kelompok_rentan_pengungsi');
    }
};
