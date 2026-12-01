<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logistik_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_kategori')
                ->constrained('kategori_logistik')
                ->restrictOnDelete();

            $table->string('kode_barang', 50)->unique();
            $table->string('nama_barang', 255);
            $table->string('satuan', 50);

            $table->decimal('standar_kebutuhan_per_jiwa', 8, 2);

            $table->enum('target_kelompok', [
                'balita',
                'ibu_hamil',
                'lansia',
            ]);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logistik_items');
    }
};
