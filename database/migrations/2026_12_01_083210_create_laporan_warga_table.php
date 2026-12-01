<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_warga', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_bencana')
                ->constrained('bencana');

            $table->foreignId('id_posko')
                ->constrained('posko');

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('kode_laporan', 50);

            $table->string('nama_pelapor', 255);

            $table->string('no_whatsapp_pelapor', 20);

            $table->enum('kategori_pelapor', [
                'publik',
                'relawan',
                'petugas_posko',
                'lainnya'
            ]);

            $table->text('deskripsi_kejadian');

            $table->string('lokasi_detail', 255);

            $table->decimal('latitude', 10, 7);

            $table->decimal('longitude', 10, 7);

            $table->string('foto_bukti', 255)->nullable();

            $table->enum('status_laporan', [
                'terkirim',
                'diverifikasi',
                'ditindaklanjuti',
                'selesai',
                'ditolak'
            ]);

            $table->boolean('is_wa_sent')->default(false);

            $table->timestamp('wa_sent_at')->nullable();

            $table->text('catatan_petugas')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_warga');
    }
};
