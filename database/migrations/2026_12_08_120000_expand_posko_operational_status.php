<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(<<<'SQL'
                DO $$
                DECLARE constraint_name text;
                BEGIN
                    FOR constraint_name IN
                        SELECT conname
                        FROM pg_constraint
                        WHERE conrelid = 'posko'::regclass
                          AND contype = 'c'
                          AND pg_get_constraintdef(oid) ILIKE '%status_operasional%'
                    LOOP
                        EXECUTE format('ALTER TABLE posko DROP CONSTRAINT %I', constraint_name);
                    END LOOP;
                END
                $$;
            SQL);
            DB::statement('ALTER TABLE posko ALTER COLUMN status_operasional TYPE varchar(30)');
        } else {
            Schema::table('posko', function (Blueprint $table) {
                $table->string('status_operasional', 30)->change();
            });
        }
    }

    public function down(): void
    {
        // Kolom tetap berupa string agar status baru tidak menyebabkan kehilangan data.
    }
};
