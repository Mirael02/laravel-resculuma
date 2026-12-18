<?php

namespace App\Services;

use App\Models\LogistikItem;
use App\Models\LogistikTransaction;
use App\Models\Posko;
use App\Models\PoskoStock;
use App\Models\Scopes\PoskoScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LogistikRedistributionExecutionService
{
    public function __construct(
        private readonly LogistikNeedCalculator $needCalculator,
        private readonly LogistikStockService $stockService
    ) {
    }

    /**
     * Menjalankan rekomendasi yang telah dipilih dan disetujui Super Admin.
     * Stok sumber dan tujuan serta dua transaksi audit diproses atomik.
     *
     * @return array{kode_redistribusi: string, transaksi_keluar: LogistikTransaction, transaksi_masuk: LogistikTransaction}
     */
    public function jalankan(
        int $idItem,
        int $idPoskoPengirim,
        int $idPoskoPenerima,
        int $jumlah,
        int $idSuperAdmin
    ): array {
        if ($jumlah < 1) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah redistribusi minimal 1 unit.',
            ]);
        }

        return DB::transaction(function () use (
            $idItem,
            $idPoskoPengirim,
            $idPoskoPenerima,
            $jumlah,
            $idSuperAdmin
        ): array {
            if ($idPoskoPengirim === $idPoskoPenerima) {
                throw ValidationException::withMessages([
                    'id_posko_penerima' => 'Posko pengirim dan penerima harus berbeda.',
                ]);
            }

            $item = LogistikItem::findOrFail($idItem);

            $poskos = Posko::query()
                ->whereIn('id', [$idPoskoPengirim, $idPoskoPenerima])
                ->where('status_verifikasi', 'disetujui')
                ->where('status_operasional', 'aktif')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($poskos->count() !== 2) {
                throw ValidationException::withMessages([
                    'posko' => 'Posko pengirim dan penerima harus berstatus disetujui serta aktif.',
                ]);
            }

            $stokPengirim = PoskoStock::withoutGlobalScope(PoskoScope::class)
                ->where('id_posko', $idPoskoPengirim)
                ->where('id_item_logistik', $idItem)
                ->lockForUpdate()
                ->first();

            if (! $stokPengirim) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok Posko pengirim tidak ditemukan.',
                ]);
            }

            $stokPenerima = PoskoStock::withoutGlobalScope(PoskoScope::class)
                ->where('id_posko', $idPoskoPenerima)
                ->where('id_item_logistik', $idItem)
                ->lockForUpdate()
                ->first();

            $kebutuhanPengirim = $this->needCalculator->hitungKebutuhan($idPoskoPengirim, $item);
            $kebutuhanPenerima = $this->needCalculator->hitungKebutuhan($idPoskoPenerima, $item);

            if (! $kebutuhanPengirim['dapat_dihitung'] || ! $kebutuhanPenerima['dapat_dihitung']) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Kebutuhan salah satu Posko tidak dapat dihitung. Rekomendasi tidak dapat dijalankan.',
                ]);
            }

            $cadanganPengirim = max(
                (int) $stokPengirim->ambang_batas_kritis,
                (int) $kebutuhanPengirim['jumlah_kebutuhan']
            );
            $surplusTerkini = max(0, (int) $stokPengirim->jumlah_tersedia - $cadanganPengirim);

            $stokPenerimaSaatIni = (int) ($stokPenerima?->jumlah_tersedia ?? 0);
            $ambangPenerima = (int) ($stokPenerima?->ambang_batas_kritis ?? 10);
            $cadanganPenerima = max(
                $ambangPenerima,
                (int) $kebutuhanPenerima['jumlah_kebutuhan']
            );
            $defisitTerkini = max(0, $cadanganPenerima - $stokPenerimaSaatIni);

            if ($jumlah > $surplusTerkini) {
                throw ValidationException::withMessages([
                    'jumlah' => "Jumlah melebihi surplus terkini Posko pengirim ({$surplusTerkini} {$item->satuan}). Muat ulang rekomendasi sebelum mencoba lagi.",
                ]);
            }

            if ($jumlah > $defisitTerkini) {
                throw ValidationException::withMessages([
                    'jumlah' => "Jumlah melebihi defisit terkini Posko penerima ({$defisitTerkini} {$item->satuan}). Muat ulang rekomendasi sebelum mencoba lagi.",
                ]);
            }

            $kodeRedistribusi = sprintf('RDS-%s-%s', now()->format('Ymd'), strtoupper(Str::random(6)));
            $namaPengirim = $poskos->get($idPoskoPengirim)->nama_posko;
            $namaPenerima = $poskos->get($idPoskoPenerima)->nama_posko;

            $transaksiKeluar = $this->stockService->catatTransaksiKeluar(
                $idPoskoPengirim,
                $idSuperAdmin,
                [
                    'id_item_logistik' => $idItem,
                    'jumlah' => $jumlah,
                    'sumber_atau_tujuan' => "Redistribusi ke {$namaPenerima} ({$kodeRedistribusi})",
                    'keterangan' => 'Redistribusi Smart Logistics yang disetujui dan dijalankan Super Admin.',
                    'tanggal_transaksi' => now(),
                ]
            );

            $transaksiMasuk = $this->stockService->catatTransaksiMasuk(
                $idPoskoPenerima,
                $idSuperAdmin,
                [
                    'id_item_logistik' => $idItem,
                    'jumlah' => $jumlah,
                    'sumber_atau_tujuan' => "Redistribusi dari {$namaPengirim} ({$kodeRedistribusi})",
                    'keterangan' => 'Penerimaan redistribusi Smart Logistics yang dijalankan Super Admin.',
                    'tanggal_transaksi' => now(),
                ]
            );

            return [
                'kode_redistribusi' => $kodeRedistribusi,
                'transaksi_keluar' => $transaksiKeluar,
                'transaksi_masuk' => $transaksiMasuk,
            ];
        });
    }
}
