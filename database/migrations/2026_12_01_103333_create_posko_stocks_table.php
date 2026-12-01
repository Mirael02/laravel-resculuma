<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posko_stocks', function (Blueprint $table) {
            $table->id();

            // Relasi ke tabel posko
            $table->foreignId('id_posko')
                ->constrained('posko')
                ->restrictOnDelete();

            // Relasi ke tabel logistik_items
            $table->foreignId('id_item_logistik')
                ->constrained('logistik_items')
                ->restrictOnDelete();

            $table->integer('jumlah_tersedia')->default(0);
            $table->integer('ambang_batas_kritis')->default(0);

            $table->enum('status_stok', [
                'aman',
                'menipis',
                'kritis',
            ])->default('aman');

            $table->timestamp('last_synced_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posko_stocks');
    }
};
