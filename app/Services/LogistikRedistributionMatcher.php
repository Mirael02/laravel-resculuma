<?php

namespace App\\Services;

use App\\Models\\Posko;
use Illuminate\\Support\\Collection;

class LogistikRedistributionMatcher
{
    public function __construct(
        private readonly LogistikSurplusDeficitDetector $detector
    ) {
    }

    /**
     * Mencocokkan Posko surplus dengan Posko defisit untuk barang yang sama.
     * Rekomendasi hanya berupa data; metode ini tidak mengubah stok.
     */
    public function buatRekomendasi(): Collection
    {
        return $this->detector->analisisPerBarang()
            ->map(function (array $analisis): array {
                $surplus = collect($analisis['surplus'])
                    ->map(fn (array $row) => $row + ['sisa_surplus' => $row['jumlah_surplus']])
                    ->values()
                    ->all();

                $defisit = collect($analisis['defisit'])
                    ->map(fn (array $row) => $row + ['sisa_defisit' => $row['jumlah_defisit']])
                    ->values()
                    ->all();

                $poskoIds = collect($surplus)->pluck('posko_id')
                    ->merge(collect($defisit)->pluck('posko_id'))
                    ->unique()
                    ->values();

                $poskoCoordinates = Posko::query()
                    ->whereIn('id', $poskoIds)
                    ->get(['id', 'latitude', 'longitude'])
                    ->keyBy('id');

                $rekomendasi = [];

                foreach ($defisit as $penerimaIndex => $penerima) {
                    while ($defisit[$penerimaIndex]['sisa_defisit'] > 0) {
                        $kandidat = collect($surplus)
                            ->filter(fn (array $pengirim) => $pengirim['sisa_surplus'] > 0)
                            ->map(function (array $pengirim, int $index) use ($penerima, $poskoCoordinates): array {
                                return [
                                    'index' => $index,
                                    'jarak_km' => $this->hitungJarakKm(
                                        $poskoCoordinates->get($pengirim['posko_id']),
                                        $poskoCoordinates->get($penerima['posko_id'])
                                    ),
                                    'sisa_surplus' => $pengirim['sisa_surplus'],
                                ];
                            })
                            ->sort(function (array $a, array $b): int {
                                if ($a['jarak_km'] === null && $b['jarak_km'] !== null) {
                                    return 1;
                                }

                                if ($a['jarak_km'] !== null && $b['jarak_km'] === null) {
                                    return -1;
                                }

                                return ($a['jarak_km'] <=> $b['jarak_km'])
                                    ?: ($b['sisa_surplus'] <=> $a['sisa_surplus']);
                            })
                            ->values();

                        if ($kandidat->isEmpty()) {
                            break;
                        }

                        $pilihan = $kandidat->first();
                        $pengirimIndex = $pilihan['index'];
                        $jumlahDisarankan = min(
                            $surplus[$pengirimIndex]['sisa_surplus'],
                            $defisit[$penerimaIndex]['sisa_defisit']
                        );

                        if ($jumlahDisarankan <= 0) {
                            break;
                        }

                        $sisaSurplus = $surplus[$pengirimIndex]['sisa_surplus'] - $jumlahDisarankan;
                        $sisaDefisit = $defisit[$penerimaIndex]['sisa_defisit'] - $jumlahDisarankan;

                        $rekomendasi[] = [
                            'item_id' => $analisis['item_id'],
                            'kode_barang' => $analisis['kode_barang'],
                            'nama_barang' => $analisis['nama_barang'],
                            'satuan' => $analisis['satuan'],
                            'id_posko_pengirim' => $surplus[$pengirimIndex]['posko_id'],
                            'nama_posko_pengirim' => $surplus[$pengirimIndex]['nama_posko'],
                            'id_posko_penerima' => $defisit[$penerimaIndex]['posko_id'],
                            'nama_posko_penerima' => $defisit[$penerimaIndex]['nama_posko'],
                            'jumlah_disarankan' => $jumlahDisarankan,
                            'jarak_km' => $pilihan['jarak_km'],
                            'sisa_surplus_pengirim' => $sisaSurplus,
                            'sisa_defisit_penerima' => $sisaDefisit,
                        ];

                        $surplus[$pengirimIndex]['sisa_surplus'] = $sisaSurplus;
                        $defisit[$penerimaIndex]['sisa_defisit'] = $sisaDefisit;
                    }
                }

                return [
                    'item_id' => $analisis['item_id'],
                    'kode_barang' => $analisis['kode_barang'],
                    'nama_barang' => $analisis['nama_barang'],
                    'satuan' => $analisis['satuan'],
                    'total_rekomendasi' => array_sum(array_column($rekomendasi, 'jumlah_disarankan')),
                    'rekomendasi' => $rekomendasi,
                ];
            });
    }

    /**
     * Jarak garis lurus berdasarkan koordinat Posko (rumus Haversine).
     * Jika koordinat tidak lengkap, kandidat tetap dapat dicocokkan
     * setelah kandidat yang memiliki jarak dihitung.
     */
    private function hitungJarakKm(?Posko $asal, ?Posko $tujuan): ?float
    {
        if (
            ! $asal || ! $tujuan
            || $asal->latitude === null || $asal->longitude === null
            || $tujuan->latitude === null || $tujuan->longitude === null
        ) {
            return null;
        }

        $lat1 = deg2rad((float) $asal->latitude);
        $lat2 = deg2rad((float) $tujuan->latitude);
        $deltaLat = $lat2 - $lat1;
        $deltaLon = deg2rad((float) $tujuan->longitude - (float) $asal->longitude);

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($deltaLon / 2) ** 2;

        return round(6371 * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }
}
