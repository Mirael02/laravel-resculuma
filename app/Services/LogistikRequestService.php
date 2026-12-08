<?php

namespace App\Services;

use App\Models\LogistikRequest;
use App\Models\PoskoStock;
use App\Models\Scopes\PoskoScope;
use App\Models\Posko;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LogistikRequestService
{
    public function __construct(
        private readonly LogistikStockService $stockService
    ) {}

    /**
     * Mengajukan permintaan logistik baru dari Admin Posko ke Super Admin BPBD.
     */
    public function ajukanRequest(int $idPosko, int $idUser, array $data): LogistikRequest
    {
        return DB::transaction(function () use ($idPosko, $idUser, $data): LogistikRequest {
            $idItem = (int) $data['id_item_logistik'];
            $sumberPengadaan = $data['sumber_pengadaan'];
            $idSumberPosko = $sumberPengadaan === 'posko_lain' && ! empty($data['id_sumber_posko'])
                ? (int) $data['id_sumber_posko']
                : null;

            if ($idSumberPosko !== null && $idSumberPosko === $idPosko) {
                throw ValidationException::withMessages([
                    'id_sumber_posko' => 'Posko sumber redistribusi tidak boleh sama dengan posko pemohon.',
                ]);
            }

            // Cek status stok terkini di posko pemohon untuk penyesuaian urgensi otomatis
            $stokSaatIni = PoskoStock::withoutGlobalScope(PoskoScope::class)
                ->where('id_posko', $idPosko)
                ->where('id_item_logistik', $idItem)
                ->first();

            $urgensi = $data['tingkat_urgensi'];
            if ($stokSaatIni?->status_stok === 'kritis' && in_array($urgensi, ['rendah', 'sedang'], true)) {
                $urgensi = 'darurat';
            }

            return LogistikRequest::create([
                'id_pemohon_posko' => $idPosko,
                'id_sumber_posko' => $idSumberPosko,
                'id_item_logistik' => $idItem,
                'requested_by' => $idUser,
                'kode_request' => $this->generateKodeRequest(),
                'jumlah_diminta' => (int) $data['jumlah_diminta'],
                'sumber_pengadaan' => $sumberPengadaan,
                'tingkat_urgensi' => $urgensi,
                'status' => 'menunggu',
                'catatan' => $data['catatan'] ?? null,
            ]);
        });
    }

    /**
     * Memproses verifikasi & persetujuan pengajuan logistik oleh Super Admin BPBD.
     */
    public function prosesPersetujuan(LogistikRequest $requestLogistik, int $idSuperAdmin, array $data): LogistikRequest
    {
        return DB::transaction(function () use ($requestLogistik, $idSuperAdmin, $data): LogistikRequest {
            $locked = LogistikRequest::whereKey($requestLogistik->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, ['ditolak', 'dipenuhi'], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan {$locked->kode_request} sudah berstatus final ({$locked->status}) dan tidak dapat diubah lagi.",
                ]);
            }

            $statusBaru = $data['status'];

            if ($statusBaru === 'ditolak') {
                $locked->update([
                    'approved_by' => $idSuperAdmin,
                    'jumlah_disetujui' => 0,
                    'status' => 'ditolak',
                    'catatan' => $data['catatan'] ?? $locked->catatan,
                ]);

                return $locked->fresh();
            }

            $jumlahDisetujui = (int) ($data['jumlah_disetujui'] ?? 0);
            if ($jumlahDisetujui < 1 || $jumlahDisetujui > $locked->jumlah_diminta) {
                throw ValidationException::withMessages([
                    'jumlah_disetujui' => "Jumlah yang disetujui harus antara 1 hingga {$locked->jumlah_diminta} unit.",
                ]);
            }

            $sumberPengadaan = $data['sumber_pengadaan'] ?? $locked->sumber_pengadaan;
            $idSumberPosko = $sumberPengadaan === 'posko_lain' && ! empty($data['id_sumber_posko'])
                ? (int) $data['id_sumber_posko']
                : null;

            if ($sumberPengadaan === 'posko_lain' && $idSumberPosko === null) {
                throw ValidationException::withMessages([
                    'id_sumber_posko' => 'Pilih posko sumber surplus apabila sumber pengadaan berasal dari posko lain.',
                ]);
            }

            if ($idSumberPosko !== null && $idSumberPosko === (int) $locked->id_pemohon_posko) {
                throw ValidationException::withMessages([
                    'id_sumber_posko' => 'Posko sumber redistribusi tidak boleh sama dengan posko pemohon.',
                ]);
            }

            if ($idSumberPosko !== null) {
                $stokSumber = PoskoStock::withoutGlobalScope(PoskoScope::class)
                    ->where('id_posko', $idSumberPosko)
                    ->where('id_item_logistik', $locked->id_item_logistik)
                    ->first();

                $tersediaSumber = $stokSumber?->jumlah_tersedia ?? 0;
                if ($tersediaSumber < $jumlahDisetujui) {
                    throw ValidationException::withMessages([
                        'jumlah_disetujui' => "Stok di posko sumber tidak mencukupi untuk redistribusi (tersedia: {$tersediaSumber} unit).",
                    ]);
                }
            }

            $locked->update([
                'approved_by' => $idSuperAdmin,
                'jumlah_disetujui' => $jumlahDisetujui,
                'sumber_pengadaan' => $sumberPengadaan,
                'id_sumber_posko' => $idSumberPosko,
                'status' => $statusBaru,
                'catatan' => $data['catatan'] ?? $locked->catatan,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Konfirmasi barang diterima oleh Admin Posko pemohon:
     * Mengubah status menjadi 'dipenuhi' dan menyinkronkan stok otomatis.
     */
    public function konfirmasiPenerimaan(LogistikRequest $requestLogistik, int $idPosko, int $idUser): LogistikRequest
    {
        return DB::transaction(function () use ($requestLogistik, $idPosko, $idUser): LogistikRequest {
            $locked = LogistikRequest::with(['poskoPemohon', 'item'])
                ->whereKey($requestLogistik->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $locked->id_pemohon_posko !== $idPosko) {
                throw ValidationException::withMessages([
                    'request' => 'Anda tidak berwenang mengonfirmasi pengajuan milik posko lain.',
                ]);
            }

            if (! in_array($locked->status, ['disetujui', 'ditindaklanjuti'], true)) {
                throw ValidationException::withMessages([
                    'request' => 'Hanya pengajuan berstatus disetujui atau ditindaklanjuti yang dapat dikonfirmasi penerimaannya.',
                ]);
            }

            $jumlahDiterima = $locked->jumlah_disetujui ?? $locked->jumlah_diminta;

            // 1. Jika sumber berasal dari redistribusi posko lain, catat barang keluar pada posko sumber
            if ($locked->sumber_pengadaan === 'posko_lain' && $locked->id_sumber_posko !== null) {
                $namaPemohon = $locked->poskoPemohon?->nama_posko ?? "Posko #{$locked->id_pemohon_posko}";

                $this->stockService->catatTransaksiKeluar(
                    (int) $locked->id_sumber_posko,
                    $idUser,
                    [
                        'id_item_logistik' => $locked->id_item_logistik,
                        'jumlah' => $jumlahDiterima,
                        'sumber_atau_tujuan' => "Redistribusi ke {$namaPemohon} ({$locked->kode_request})",
                        'keterangan' => $locked->catatan,
                        'is_public_audit' => true,
                        'tanggal_transaksi' => now(),
                    ]
                );
            }

            // 2. Catat barang masuk pada posko pemohon & hitung ulang status stok otomatis
            $namaSumberPosko = $locked->id_sumber_posko !== null
                ? (Posko::whereKey($locked->id_sumber_posko)->value('nama_posko') ?? 'Posko Lain')
                : 'Posko Lain';

            $labelSumber = match ($locked->sumber_pengadaan) {
                'posko_lain' => "Redistribusi {$namaSumberPosko}",
                'donatur' => 'Penyaluran Donatur Terkoordinasi',
                default => 'Drop Logistik BPBD Kabupaten Lumajang',
            };

            $this->stockService->catatTransaksiMasuk(
                $idPosko,
                $idUser,
                [
                    'id_item_logistik' => $locked->id_item_logistik,
                    'jumlah' => $jumlahDiterima,
                    'sumber_atau_tujuan' => "{$labelSumber} ({$locked->kode_request})",
                    'keterangan' => $locked->catatan,
                    'is_public_audit' => true,
                    'tanggal_transaksi' => now(),
                ]
            );

            $locked->update([
                'status' => 'dipenuhi',
            ]);

            return $locked->fresh();
        });
    }
    private function generateKodeRequest(): string
    {
        return sprintf('REQ-%s-%s', now()->format('Ymd'), strtoupper(Str::random(5)));
    }
}
