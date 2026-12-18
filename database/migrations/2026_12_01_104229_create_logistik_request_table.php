<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistik_request', function (Blueprint $table) {
            $table->id();

            // Relasi ke posko pemohon
            $table->foreignId('id_pemohon_posko')
                ->constrained('posko')
                ->restrictOnDelete();

            // Relasi ke posko sumber
            $table->foreignId('id_sumber_posko')
                ->nullable()
                ->constrained('posko')
                ->restrictOnDelete();

            // Relasi ke barang logistik
            $table->foreignId('id_item_logistik')
                ->constrained('logistik_items')
                ->restrictOnDelete();

            // Relasi ke pengguna yang mengajukan
            $table->foreignId('requested_by')
                ->constrained('users')
                ->restrictOnDelete();

            // Relasi ke pengguna yang menyetujui
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('kode_request', 50)->unique();

            $table->integer('jumlah_diminta');
            $table->integer('jumlah_disetujui')->default(0);

            // Pilihan ENUM sementara, perlu disepakati
            $table->enum('sumber_pengadaan', [
                'posko_lain',
                'bpbd',
                'donatur',
            ]);

            $table->enum('tingkat_urgensi', [
                'rendah',
                'sedang',
                'tinggi',
                'darurat',
            ]);

            $table->enum('status', [
                'menunggu',
                'disetujui',
                'ditolak',
                'ditindaklanjuti',
                'dipenuhi',
            ])->default('menunggu');

            $table->text('catatan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistik_request');
    }
};
