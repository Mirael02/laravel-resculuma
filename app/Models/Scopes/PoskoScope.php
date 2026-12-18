<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class PoskoScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if ($model instanceof User || ! Auth::check()) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->isAdminPosko()) {
            if ($user->id_posko === null) {
                $builder->whereRaw('1 = 0');
                return;
            }

            $builder->where($model->qualifyColumn('id_posko'), $user->id_posko);
        }
    }
}
