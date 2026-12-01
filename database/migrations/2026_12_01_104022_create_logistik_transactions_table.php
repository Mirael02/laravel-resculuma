<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistik_transactions', function (Blueprint $table) {
            $table->id();

            // Relasi ke tabel posko
            $table->foreignId('id_posko')
                ->constrained('posko')
                ->restrictOnDelete();

            // Relasi ke tabel logistik_items
            $table->foreignId('id_item_logistik')
                ->constrained('logistik_items')
                ->restrictOnDelete();

            // Relasi ke tabel users
            $table->foreignId('id_user')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('kode_transaksi', 50);

            $table->enum('jenis_transaksi', [
                'masuk',
                'keluar',
            ]);

            $table->integer('jumlah');

            $table->string('sumber_atau_tujuan', 255);
            $table->text('keterangan')->nullable();
            $table->string('bukti_foto', 255)->nullable();

            $table->boolean('is_public_audit')->default(false);

            $table->timestamp('tanggal_transaksi');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistik_transactions');
    }
};
