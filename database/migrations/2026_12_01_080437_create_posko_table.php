<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('posko', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_bencana')
                ->constrained('bencana');

            $table->foreignId('verified_by')
                ->constrained('users');

            $table->string('kode_posko', 50);

            $table->string('nama_posko', 255);

            $table->enum('jenis_posko', [
                'utama',
                'pengungsian',
                'kesehatan',
                'logistik'
            ]);

            $table->string('kecamatan', 100);

            $table->string('desa', 100);

            $table->text('alamat_lengkap');

            $table->decimal('latitude', 10, 7);

            $table->decimal('longitude', 10, 7);

            $table->integer('kapasitas_maks');

            $table->string('nama_koordinator', 255);

            $table->string('no_hp_koordinator', 20);

            $table->enum('status_verifikasi', [
                'menunggu',
                'disetujui',
                'ditolak'
            ]);

            $table->enum('status_operasional', [
                'aktif',
                'tidak_aktif',
                'penuh'
            ]);

            $table->timestamp('verified_at');

            $table->text('catatan_verifikasi');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posko');
    }
};
