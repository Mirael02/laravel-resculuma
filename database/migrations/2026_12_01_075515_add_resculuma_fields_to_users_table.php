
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
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'nama');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('id_posko')
                ->nullable()
                ->after('id');

            $table->string('nomor_telepon', 20)
                ->nullable()
                ->after('email');

            $table->enum('role', [
                'publik',
                'admin_posko',
                'super_admin'
            ])->default('publik')->after('password');

            $table->boolean('is_active')
                ->default(true)
                ->after('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'id_posko',
                'nomor_telepon',
                'role',
                'is_active'
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('nama', 'name');
        });
    }
};
