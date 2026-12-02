<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Tenant isolation. A signed-in client user only ever sees rows for their own
 * client. Falcon roles see everything. Outside a web session (queue jobs,
 * console) no scope is applied, so jobs must filter by client_id explicitly.
 */
class ClientScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->role->isFalcon()) {
            return;
        }

        // A client user with no client_id must see nothing, never everything.
        $builder->where($model->getTable().'.client_id', $user->client_id ?? '00000000-0000-0000-0000-000000000000');
    }
}
