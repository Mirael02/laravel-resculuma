<?php

namespace App\Policies;

use App\Models\LogistikTransaction;
use App\Models\User;

class LogistikTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->isAdminPosko() && $user->id_posko !== null);
    }

    public function view(User $user, LogistikTransaction $transaction): bool
    {
        return $user->isSuperAdmin() || $user->belongsToPosko($transaction->id_posko);
    }

    public function create(User $user): bool
    {
        return $user->isAdminPosko() && $user->id_posko !== null;
    }
}