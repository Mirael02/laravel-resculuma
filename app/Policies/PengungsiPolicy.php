<?php

namespace App\Policies;

use App\Models\Pengungsi;
use App\Models\User;

class PengungsiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->isAdminPosko() && $user->id_posko !== null);
    }

    public function view(User $user, Pengungsi $pengungsi): bool
    {
        return $user->isSuperAdmin() || $user->belongsToPosko($pengungsi->id_posko);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->isAdminPosko() && $user->id_posko !== null);
    }

    public function update(User $user, Pengungsi $pengungsi): bool
    {
        return $user->isSuperAdmin() || $user->belongsToPosko($pengungsi->id_posko);
    }

    public function delete(User $user, Pengungsi $pengungsi): bool
    {
        return $user->isSuperAdmin() || $user->belongsToPosko($pengungsi->id_posko);
    }
}
