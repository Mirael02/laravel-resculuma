<?php

namespace App\Policies;

use App\Models\LogistikRequest;
use App\Models\User;

class LogistikRequestPolicy
{
    /**
     * Super Admin melihat semua pengajuan; Admin Posko melihat pengajuan poskonya.
     */
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->isAdminPosko() && $user->id_posko !== null);
    }

    /**
     * Super Admin atau Admin Posko pemohon dapat melihat detail pengajuan.
     */
    public function view(User $user, LogistikRequest $logistikRequest): bool
    {
        return $user->isSuperAdmin() || $user->belongsToPosko($logistikRequest->id_pemohon_posko);
    }

    /**
     * Hanya Admin Posko yang sudah ditugaskan ke posko yang dapat membuat pengajuan.
     */
    public function create(User $user): bool
    {
        return $user->isAdminPosko() && $user->id_posko !== null;
    }

    /**
     * Hanya Super Admin BPBD yang berwenang menyetujui, menindaklanjuti, atau menolak pengajuan.
     */
    public function approve(User $user, LogistikRequest $logistikRequest): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Hanya Admin Posko dari posko pemohon yang dapat mengonfirmasi penerimaan barang.
     */
    public function confirmReceipt(User $user, LogistikRequest $logistikRequest): bool
    {
        return $user->isAdminPosko()
            && $user->id_posko !== null
            && $user->belongsToPosko($logistikRequest->id_pemohon_posko);
    }
}
