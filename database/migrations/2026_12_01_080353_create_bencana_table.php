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
        Schema::create('bencana', function (Blueprint $table) {
            $table->id();

            $table->string('nama_bencana');

            $table->enum('jenis_bencana', [
                'erupsi',
                'banjir_lahar',
                'tanah_longsor'
            ]);

            $table->enum('status_gunung', [
                'normal',
                'waspada',
                'siaga',
                'awas'
            ]);

            $table->text('deskripsi_singkat');

            $table->decimal('radius_bahaya_km', 5, 2);

            $table->decimal('latitude_pusat', 10, 7);

            $table->decimal('longitude_pusat', 10, 7);

            $table->boolean('is_active');

            $table->date('tanggal_mulai');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bencana');
    }
};
