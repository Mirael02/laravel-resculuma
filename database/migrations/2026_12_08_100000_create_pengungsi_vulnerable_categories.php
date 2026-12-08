<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL membuat enum Laravel sebagai varchar dengan CHECK constraint.
        // Hapus constraint lama sebelum mengubah kolom menjadi varchar nullable.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                DO $$
                DECLARE constraint_name text;
                BEGIN
                    FOR constraint_name IN
                        SELECT conname
                        FROM pg_constraint
                        WHERE conrelid = 'pengungsi'::regclass
                          AND contype = 'c'
                          AND pg_get_constraintdef(oid) ILIKE '%kelompok_rentan%'
                    LOOP
                        EXECUTE format(
                            'ALTER TABLE pengungsi DROP CONSTRAINT %I',
                            constraint_name
                        );
                    END LOOP;
                END
                $$;
            SQL);

            DB::statement('ALTER TABLE pengungsi ALTER COLUMN kelompok_rentan TYPE varchar(30)');
            DB::statement('ALTER TABLE pengungsi ALTER COLUMN kelompok_rentan DROP NOT NULL');
        } else {
            Schema::table('pengungsi', function (Blueprint $table) {
                $table->string('kelompok_rentan', 30)->nullable()->change();
            });
        }

        Schema::create('pengungsi_kelompok_rentan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengungsi_id')->constrained('pengungsi')->cascadeOnDelete();
            $table->string('kategori', 30);
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamps();
            $table->unique(['pengungsi_id', 'kategori'], 'pengungsi_kategori_unique');
        });

        // Salin kategori lama agar data yang sudah tersimpan tetap tersedia.
        DB::table('pengungsi')
            ->whereNotNull('kelompok_rentan')
            ->orderBy('id')
            ->chunk(500, function ($pengungsis) {
                foreach ($pengungsis as $pengungsi) {
                    DB::table('pengungsi_kelompok_rentan')->insertOrIgnore([
                        'pengungsi_id' => $pengungsi->id,
                        'kategori' => $pengungsi->kelompok_rentan,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengungsi_kelompok_rentan');

        // Kolom legacy dibiarkan varchar nullable agar rollback tidak menghilangkan
        // kategori baru yang mungkin sudah tersimpan di dalamnya.
    }
};
