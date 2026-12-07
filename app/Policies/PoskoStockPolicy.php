<?php

namespace App\Policies;

use App\Models\PoskoStock;
use App\Models\User;

class PoskoStockPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->isAdminPosko() && $user->id_posko !== null);
    }

    public function view(User $user, PoskoStock $poskoStock): bool
    {
        return $user->isSuperAdmin() || $user->belongsToPosko($poskoStock->id_posko);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->isAdminPosko() && $user->id_posko !== null);
    }

    public function update(User $user, PoskoStock $poskoStock): bool
    {
        return $user->isSuperAdmin() || $user->belongsToPosko($poskoStock->id_posko);
    }

    public function delete(User $user, PoskoStock $poskoStock): bool
    {
        return $user->isSuperAdmin() || $user->belongsToPosko($poskoStock->id_posko);
    }
}