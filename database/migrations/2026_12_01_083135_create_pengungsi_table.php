<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengungsi', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_posko')
                ->constrained('posko');

            $table->foreignId('recorded_by')
                ->constrained('users');

            $table->string('nik', 16);

            $table->string('nama_lengkap', 255);

            $table->enum('jenis_kelamin', [
                'laki_laki',
                'perempuan'
            ]);

            $table->integer('usia');

            $table->string('desa_asal', 100);

            $table->string('kecamatan_asal', 100);

            $table->enum('kelompok_rentan', [
                'bayi',
                'balita',
                'anak',
                'ibu_hamil',
                'lansia'
            ]);

            $table->text('kebutuhan_khusus')->nullable();

            $table->enum('status_pengungsi', [
                'terdaftar',
                'pindah_posko',
                'kembali',
                'selesai'
            ]);

            $table->date('tanggal_masuk');

            $table->date('tanggal_keluar')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengungsi');
    }
};
