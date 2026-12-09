<?php

namespace App\Services;

use App\Models\Posko;
use App\Models\Scopes\PoskoScope;

class NearestPoskoService
{
    /**
     * Pilih Posko terdekat yang telah disetujui, berstatus operasional aktif,
     * dan memiliki koordinat. Penerima WhatsApp dimuat terpisah dari
     * penentuan Posko agar persetujuan notifikasi tidak memengaruhi penugasan.
     */
    public function findNearestOperationalPosko(float $latitude, float $longitude): ?Posko
    {
        $poskos = Posko::withoutGlobalScope(PoskoScope::class)
            ->with(['users' => fn ($query) => $query
                ->where('role', 'admin_posko')
                ->where('is_active', true)
                ->where('is_on_duty', true)
                ->where('whatsapp_notifications_enabled', true)
                ->whereNotNull('nomor_telepon')])
            ->where('status_verifikasi', 'disetujui')
            ->where('status_operasional', 'aktif')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get();

        return $poskos
            ->map(function (Posko $posko) use ($latitude, $longitude) {
                $posko->jarak_laporan_km = $this->distanceInKm(
                    $latitude,
                    $longitude,
                    (float) $posko->latitude,
                    (float) $posko->longitude
                );

                return $posko;
            })
            ->sortBy('jarak_laporan_km')
            ->first();
    }

    private function distanceInKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1, sqrt($a)));
    }
}
