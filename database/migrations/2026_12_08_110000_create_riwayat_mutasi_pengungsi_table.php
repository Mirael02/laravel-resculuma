<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_mutasi_pengungsi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengungsi_id')->constrained('pengungsi')->cascadeOnDelete();
            $table->foreignId('posko_asal_id')->constrained('posko');
            $table->foreignId('posko_tujuan_id')->constrained('posko');
            $table->foreignId('diproses_oleh')->constrained('users');
            $table->date('tanggal_mutasi');
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->index(['posko_asal_id', 'tanggal_mutasi']);
            $table->index(['posko_tujuan_id', 'tanggal_mutasi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_mutasi_pengungsi');
    }
};
