<?php

namespace App\Services;

use App\Models\LogistikItem;
use App\Models\Pengungsi;
use App\Models\Scopes\PoskoScope;

class LogistikNeedCalculator
{
    /**
     * Bobot awal yang disepakati untuk kelompok sasaran.
     * Dapat dipindahkan ke pengaturan Super Admin pada tahap berikutnya.
     */
    public const BOBOT_PRIORITAS_DEFAULT = [
        'balita' => 1.00,
        'lansia' => 1.00,
        'ibu_hamil' => 1.00,
    ];

    /**
     * Standar kebutuhan mengikuti satuan/periode yang ditentukan pada data item.
     * Periode tidak diasumsikan sebagai harian oleh algoritma.
     */
    public function hitungKebutuhan(int $idPosko, LogistikItem $item): array
    {
        $standar = (float) $item->standar_kebutuhan_per_jiwa;
        $bobot = self::BOBOT_PRIORITAS_DEFAULT[$item->target_kelompok] ?? null;

        if ($standar <= 0 || $bobot === null) {
            return [
                'dapat_dihitung' => false,
                'alasan' => 'Standar kebutuhan atau bobot kelompok sasaran belum tersedia.',
                'jumlah_pengungsi_sasaran' => 0,
                'standar_kebutuhan_per_jiwa' => $standar,
                'bobot_prioritas' => $bobot,
                'jumlah_kebutuhan' => null,
            ];
        }

        $jumlahPengungsiSasaran = Pengungsi::withoutGlobalScope(PoskoScope::class)
            ->where('id_posko', $idPosko)
            ->where('status_pengungsi', 'terdaftar')
            ->whereExists(function ($query) use ($item) {
                $query->selectRaw('1')
                    ->from('pengungsi_kelompok_rentan')
                    ->whereColumn('pengungsi_kelompok_rentan.pengungsi_id', 'pengungsi.id')
                    ->where('pengungsi_kelompok_rentan.kategori', $item->target_kelompok);
            })
            ->count();

        return [
            'dapat_dihitung' => true,
            'alasan' => null,
            'jumlah_pengungsi_sasaran' => $jumlahPengungsiSasaran,
            'standar_kebutuhan_per_jiwa' => $standar,
            'bobot_prioritas' => $bobot,
            'jumlah_kebutuhan' => (int) ceil($jumlahPengungsiSasaran * $standar * $bobot),
        ];
    }
}
