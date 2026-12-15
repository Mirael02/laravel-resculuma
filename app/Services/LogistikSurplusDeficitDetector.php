<?php

namespace App\\Services;

use App\\Models\\LogistikItem;
use App\\Models\\Posko;
use App\\Models\\PoskoStock;
use App\\Models\\Scopes\\PoskoScope;
use Illuminate\\Support\\Collection;

class LogistikSurplusDeficitDetector
{
    public function __construct(
        private readonly LogistikNeedCalculator $needCalculator
    ) {
    }

    /**
     * Menganalisis seluruh item pada seluruh Posko yang telah disetujui dan aktif.
     *
     * Posko tanpa baris stok untuk suatu item diperlakukan memiliki stok nol.
     * Cadangan minimum adalah nilai terbesar antara kebutuhan terhitung dan
     * ambang kritis stok. Item tanpa standar kebutuhan tidak diberi rekomendasi.
     */
    public function analisisPerBarang(): Collection
    {
        $poskos = Posko::query()
            ->where('status_verifikasi', 'disetujui')
            ->where('status_operasional', 'aktif')
            ->orderBy('nama_posko')
            ->get();

        $items = LogistikItem::query()
            ->with('kategori')
            ->orderBy('nama_barang')
            ->get();

        $stocks = PoskoStock::withoutGlobalScope(PoskoScope::class)
            ->whereIn('id_posko', $poskos->pluck('id'))
            ->get()
            ->keyBy(fn (PoskoStock $stock) => $stock->id_posko . ':' . $stock->id_item_logistik);

        return $items->map(function (LogistikItem $item) use ($poskos, $stocks): array {
            $surplus = [];
            $defisit = [];
            $seimbang = [];
            $tidakDapatDihitung = [];

            foreach ($poskos as $posko) {
                $stok = $stocks->get($posko->id . ':' . $item->id);
                $jumlahTersedia = (int) ($stok?->jumlah_tersedia ?? 0);
                $ambangKritis = (int) ($stok?->ambang_batas_kritis ?? 0);
                $kebutuhan = $this->needCalculator->hitungKebutuhan($posko->id, $item);

                if (! $kebutuhan['dapat_dihitung']) {
                    $tidakDapatDihitung[] = [
                        'posko_id' => $posko->id,
                        'nama_posko' => $posko->nama_posko,
                        'jumlah_tersedia' => $jumlahTersedia,
                        'alasan' => $kebutuhan['alasan'],
                    ];

                    continue;
                }

                $jumlahKebutuhan = (int) $kebutuhan['jumlah_kebutuhan'];
                $cadanganMinimum = max($ambangKritis, $jumlahKebutuhan);
                $jumlahSurplus = max(0, $jumlahTersedia - $cadanganMinimum);
                $jumlahDefisit = max(0, $cadanganMinimum - $jumlahTersedia);

                $analisisPosko = [
                    'posko_id' => $posko->id,
                    'nama_posko' => $posko->nama_posko,
                    'jumlah_tersedia' => $jumlahTersedia,
                    'jumlah_pengungsi_sasaran' => $kebutuhan['jumlah_pengungsi_sasaran'],
                    'jumlah_kebutuhan' => $jumlahKebutuhan,
                    'ambang_batas_kritis' => $ambangKritis,
                    'cadangan_minimum' => $cadanganMinimum,
                    'jumlah_surplus' => $jumlahSurplus,
                    'jumlah_defisit' => $jumlahDefisit,
                    'satuan' => $item->satuan,
                ];

                if ($jumlahSurplus > 0) {
                    $surplus[] = $analisisPosko;
                } elseif ($jumlahDefisit > 0) {
                    $defisit[] = $analisisPosko;
                } else {
                    $seimbang[] = $analisisPosko;
                }
            }

            return [
                'item_id' => $item->id,
                'kode_barang' => $item->kode_barang,
                'nama_barang' => $item->nama_barang,
                'kategori' => $item->kategori?->nama_kategori,
                'satuan' => $item->satuan,
                'target_kelompok' => $item->target_kelompok,
                'surplus' => $surplus,
                'defisit' => $defisit,
                'seimbang' => $seimbang,
                'tidak_dapat_dihitung' => $tidakDapatDihitung,
                'total_surplus' => array_sum(array_column($surplus, 'jumlah_surplus')),
                'total_defisit' => array_sum(array_column($defisit, 'jumlah_defisit')),
            ];
        });
    }
}
