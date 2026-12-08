<?php

namespace App\Services;

use App\Models\LogistikItem;
use App\Models\LogistikTransaction;
use App\Models\Pengungsi;
use App\Models\PoskoStock;
use App\Models\Scopes\PoskoScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LogistikStockService
{
    /**
     * Mencatat transaksi barang masuk (Inbound) dari donatur atau drop logistik BPBD.
     */
    public function catatTransaksiMasuk(int $idPosko, int $idUser, array $data): LogistikTransaction
    {
        return DB::transaction(function () use ($idPosko, $idUser, $data): LogistikTransaction {
            $item = LogistikItem::findOrFail($data['id_item_logistik']);
            $jumlahMasuk = (int) $data['jumlah'];

            $stok = PoskoStock::withoutGlobalScope(PoskoScope::class)
                ->where('id_posko', $idPosko)
                ->where('id_item_logistik', $item->id)
                ->lockForUpdate()
                ->first();

            $jumlahBaru = ($stok?->jumlah_tersedia ?? 0) + $jumlahMasuk;
            $ambangKritis = isset($data['ambang_batas_kritis']) && $data['ambang_batas_kritis'] !== null
                ? (int) $data['ambang_batas_kritis']
                : ($stok?->ambang_batas_kritis ?? 10);

            $kalkulasi = $this->hitungStatusStok($idPosko, $item, $jumlahBaru, $ambangKritis);

            if ($stok) {
                $stok->update([
                    'jumlah_tersedia' => $jumlahBaru,
                    'ambang_batas_kritis' => $ambangKritis,
                    'status_stok' => $kalkulasi['status_stok'],
                    'last_synced_at' => now(),
                ]);
            } else {
                PoskoStock::withoutGlobalScope(PoskoScope::class)->create([
                    'id_posko' => $idPosko,
                    'id_item_logistik' => $item->id,
                    'jumlah_tersedia' => $jumlahBaru,
                    'ambang_batas_kritis' => $ambangKritis,
                    'status_stok' => $kalkulasi['status_stok'],
                    'last_synced_at' => now(),
                ]);
            }

            return LogistikTransaction::withoutGlobalScope(PoskoScope::class)->create([
                'id_posko' => $idPosko,
                'id_item_logistik' => $item->id,
                'id_user' => $idUser,
                'kode_transaksi' => $this->generateKodeTransaksi('IN'),
                'jenis_transaksi' => 'masuk',
                'jumlah' => $jumlahMasuk,
                'sumber_atau_tujuan' => $data['sumber_atau_tujuan'],
                'keterangan' => $data['keterangan'] ?? null,
                'bukti_foto' => $data['bukti_foto'] ?? null,
                'is_public_audit' => (bool) ($data['is_public_audit'] ?? false),
                'tanggal_transaksi' => $data['tanggal_transaksi'],
            ]);
        });
    }

    /**
     * Mencatat distribusi/barang keluar (Outbound) dengan validasi ketat agar stok tidak minus.
     */
    public function catatTransaksiKeluar(int $idPosko, int $idUser, array $data): LogistikTransaction
    {
        return DB::transaction(function () use ($idPosko, $idUser, $data): LogistikTransaction {
            $item = LogistikItem::findOrFail($data['id_item_logistik']);
            $jumlahKeluar = (int) $data['jumlah'];

            $stok = PoskoStock::withoutGlobalScope(PoskoScope::class)
                ->where('id_posko', $idPosko)
                ->where('id_item_logistik', $item->id)
                ->lockForUpdate()
                ->first();

            $stokTersedia = $stok?->jumlah_tersedia ?? 0;

            if (! $stok || $stokTersedia < $jumlahKeluar) {
                throw ValidationException::withMessages([
                    'jumlah' => "Distribusi keluar ditolak karena stok {$item->nama_barang} tidak mencukupi (tersedia: {$stokTersedia} {$item->satuan}, diminta keluar: {$jumlahKeluar} {$item->satuan}).",
                ]);
            }

            $jumlahBaru = $stokTersedia - $jumlahKeluar;
            $kalkulasi = $this->hitungStatusStok($idPosko, $item, $jumlahBaru, $stok->ambang_batas_kritis);

            $stok->update([
                'jumlah_tersedia' => $jumlahBaru,
                'status_stok' => $kalkulasi['status_stok'],
                'last_synced_at' => now(),
            ]);

            return LogistikTransaction::withoutGlobalScope(PoskoScope::class)->create([
                'id_posko' => $idPosko,
                'id_item_logistik' => $item->id,
                'id_user' => $idUser,
                'kode_transaksi' => $this->generateKodeTransaksi('OUT'),
                'jenis_transaksi' => 'keluar',
                'jumlah' => $jumlahKeluar,
                'sumber_atau_tujuan' => $data['sumber_atau_tujuan'],
                'keterangan' => $data['keterangan'] ?? null,
                'bukti_foto' => $data['bukti_foto'] ?? null,
                'is_public_audit' => (bool) ($data['is_public_audit'] ?? false),
                'tanggal_transaksi' => $data['tanggal_transaksi'],
            ]);
        });
    }

    /**
     * Menghitung status stok (aman, menipis, kritis) berdasarkan rasio stok terhadap pengungsi.
     */
    public function hitungStatusStok(int $idPosko, LogistikItem $item, int $jumlahTersedia, int $ambangBatasKritis): array
    {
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

        $kebutuhanRasio = (int) ceil($jumlahPengungsiSasaran * (float) $item->standar_kebutuhan_per_jiwa);
        $batasKritisEfektif = max($ambangBatasKritis, $kebutuhanRasio);

        if ($batasKritisEfektif <= 0) {
            $status = $jumlahTersedia > 0 ? 'aman' : 'kritis';
            $rasio = null;
        } else {
            $rasio = round($jumlahTersedia / $batasKritisEfektif, 2);

            if ($jumlahTersedia <= $batasKritisEfektif) {
                $status = 'kritis';
            } elseif ($jumlahTersedia <= ($batasKritisEfektif * 2)) {
                $status = 'menipis';
            } else {
                $status = 'aman';
            }
        }

        return [
            'status_stok' => $status,
            'jumlah_pengungsi_sasaran' => $jumlahPengungsiSasaran,
            'kebutuhan_rasio' => $kebutuhanRasio,
            'batas_kritis_efektif' => $batasKritisEfektif,
            'rasio_kecukupan' => $rasio,
        ];
    }

    /**
     * Menyinkronkan ulang status seluruh item stok di suatu posko ketika jumlah pengungsi berubah.
     */
    public function sinkronkanSemuaStokPosko(int $idPosko): void
    {
        $daftarStok = PoskoStock::withoutGlobalScope(PoskoScope::class)
            ->with('item')
            ->where('id_posko', $idPosko)
            ->get();

        foreach ($daftarStok as $stok) {
            if (! $stok->item) {
                continue;
            }

            $kalkulasi = $this->hitungStatusStok(
                $idPosko,
                $stok->item,
                $stok->jumlah_tersedia,
                $stok->ambang_batas_kritis
            );

            $stok->update([
                'status_stok' => $kalkulasi['status_stok'],
                'last_synced_at' => now(),
            ]);
        }
    }

    private function generateKodeTransaksi(string $prefix): string
    {
        return sprintf('TRX-%s-%s-%s', $prefix, now()->format('Ymd'), strtoupper(Str::random(5)));
    }
}
