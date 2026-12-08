<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;
use RuntimeException;

return new class extends Migration
{
    private const UNIQUE_INDEX = 'posko_stocks_posko_item_unique';

    public function up(): void
    {
        $duplicate = DB::table('posko_stocks')
            ->select('id_posko', 'id_item_logistik')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('id_posko', 'id_item_logistik')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicate) {
            throw new RuntimeException(
                'Tidak dapat menambahkan unique constraint posko_stocks: ditemukan data ganda '
                . "untuk id_posko={$duplicate->id_posko} dan id_item_logistik={$duplicate->id_item_logistik}. "
                . 'Gabungkan/periksa data stok yang duplikat terlebih dahulu, lalu jalankan migration kembali.'
            );
        }

        Schema::table('posko_stocks', function (Blueprint $table) {
            $table->unique(
                ['id_posko', 'id_item_logistik'],
                self::UNIQUE_INDEX
            );
        });
    }

    public function down(): void
    {
        Schema::table('posko_stocks', function (Blueprint $table) {
            $table->dropUnique(self::UNIQUE_INDEX);
        });
    }
};
