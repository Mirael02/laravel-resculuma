<?php

namespace App\Models\Concerns;

use App\Models\Posko;
use App\Models\Scopes\PoskoScope;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Events\QueuedClosure;
use Illuminate\Support\Facades\Auth;

/**
 * @mixin Model
 *
 * @method static void addGlobalScope(Scope|Closure|string $scope, Closure|null $implementation = null)
 * @method static void creating(QueuedClosure|Closure|array|string $callback)
 */
trait BelongsToPosko
{
    public static function bootBelongsToPosko(): void
    {
        static::addGlobalScope(new PoskoScope());

        static::creating(function (Model $model): void {
            if (! Auth::check()) {
                return;
            }

            /** @var User $user */
            $user = Auth::user();

            if ($user->isAdminPosko()) {
                if ($user->id_posko === null) {
                    throw new AuthorizationException('Akun Anda belum ditugaskan ke posko manapun.');
                }

                // Kunci id_posko agar tidak bisa dimanipulasi melalui input request
                $model->setAttribute('id_posko', $user->id_posko);
            }
        });
    }

    public function posko(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'id_posko');
    }

    public function scopeForPosko(Builder $query, int $poskoId): Builder
    {
        return $query->withoutGlobalScope(PoskoScope::class)
            ->where($this->qualifyColumn('id_posko'), $poskoId);
    }
}