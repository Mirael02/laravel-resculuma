<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posko', function (Blueprint $table) {
            $table->foreignId('diajukan_oleh')
                ->nullable()
                ->after('id_bencana')
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->change();

            $table->timestamp('verified_at')
                ->nullable()
                ->change();

            $table->text('catatan_verifikasi')
                ->nullable()
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('posko', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diajukan_oleh');

            // Kolom verifikasi dibiarkan nullable agar data lama yang belum diverifikasi
            // tidak menyebabkan kegagalan saat rollback.
        });
    }
};
