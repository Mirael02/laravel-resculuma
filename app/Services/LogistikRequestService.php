<?php

namespace App\Services;

use App\Models\LogistikRequest;
use App\Models\PoskoStock;
use App\Models\LogistikItem;
use App\Models\Scopes\PoskoScope;
use App\Models\Posko;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LogistikRequestService
{
    public function __construct(
        private readonly LogistikStockService $stockService,
        private readonly LogistikNeedCalculator $needCalculator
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
     * Memproses persetujuan atau pengiriman. Persetujuan tidak mengubah stok;
     * stok posko sumber berkurang hanya saat status berubah menjadi ditindaklanjuti.
     */
    public function prosesPersetujuan(LogistikRequest $requestLogistik, int $idSuperAdmin, array $data): LogistikRequest
    {
        return DB::transaction(function () use ($requestLogistik, $idSuperAdmin, $data): LogistikRequest {
            $locked = LogistikRequest::whereKey($requestLogistik->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, ['ditolak', 'dipenuhi', 'ditindaklanjuti'], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan {$locked->kode_request} sudah diproses ({$locked->status}) dan tidak dapat diproses ulang.",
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
                $poskoSumber = Posko::query()
                    ->whereKey($idSumberPosko)
                    ->where('status_verifikasi', 'disetujui')
                    ->where('status_operasional', 'aktif')
                    ->lockForUpdate()
                    ->first();

                if (! $poskoSumber) {
                    throw ValidationException::withMessages([
                        'id_sumber_posko' => 'Posko sumber harus berstatus disetujui dan aktif.',
                    ]);
                }

                $stokSumber = PoskoStock::withoutGlobalScope(PoskoScope::class)
                    ->where('id_posko', $idSumberPosko)
                    ->where('id_item_logistik', $locked->id_item_logistik)
                    ->lockForUpdate()
                    ->first();

                $tersediaSumber = (int) ($stokSumber?->jumlah_tersedia ?? 0);
                if (! $stokSumber || $tersediaSumber < $jumlahDisetujui) {
                    throw ValidationException::withMessages([
                        'jumlah_disetujui' => "Stok di posko sumber tidak mencukupi (tersedia: {$tersediaSumber} unit).",
                    ]);
                }

                // Saat pengiriman, jangan mengambil stok yang masih menjadi cadangan kebutuhan posko sumber.
                if ($statusBaru === 'ditindaklanjuti') {
                    $item = LogistikItem::findOrFail($locked->id_item_logistik);
                    $kebutuhan = $this->needCalculator->hitungKebutuhan($idSumberPosko, $item);
                    if (! $kebutuhan['dapat_dihitung']) {
                        throw ValidationException::withMessages([
                            'jumlah_disetujui' => 'Kebutuhan posko sumber belum dapat dihitung; pengiriman redistribusi dibatalkan.',
                        ]);
                    }

                    $cadanganMinimum = max(
                        (int) $stokSumber->ambang_batas_kritis,
                        (int) $kebutuhan['jumlah_kebutuhan']
                    );
                    $surplus = max(0, $tersediaSumber - $cadanganMinimum);

                    if ($jumlahDisetujui > $surplus) {
                        throw ValidationException::withMessages([
                            'jumlah_disetujui' => "Jumlah melebihi surplus aman posko sumber ({$surplus} unit).",
                        ]);
                    }

                    $namaPemohon = $locked->poskoPemohon()->value('nama_posko') ?? "Posko #{$locked->id_pemohon_posko}";
                    $this->stockService->catatTransaksiKeluar(
                        $idSumberPosko,
                        $idSuperAdmin,
                        [
                            'id_item_logistik' => $locked->id_item_logistik,
                            'jumlah' => $jumlahDisetujui,
                            'sumber_atau_tujuan' => "Redistribusi ke {$namaPemohon} ({$locked->kode_request})",
                            'keterangan' => $data['catatan'] ?? $locked->catatan,
                            'is_public_audit' => true,
                            'tanggal_transaksi' => now(),
                        ]
                    );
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
     * Konfirmasi barang diterima oleh Admin Posko pemohon.
     * Stok penerima bertambah pada tahap ini; stok sumber (jika ada) sudah
     * dikurangi saat BPBD menandai permintaan sebagai ditindaklanjuti/dikirim.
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

            if ($locked->status !== 'ditindaklanjuti') {
                throw ValidationException::withMessages([
                    'request' => 'Penerimaan hanya dapat dikonfirmasi setelah BPBD menandai barang sebagai dikirim.',
                ]);
            }

            $jumlahDiterima = (int) $locked->jumlah_disetujui;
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
