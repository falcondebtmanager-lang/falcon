<?php

namespace App\Models\Concerns;

use App\Models\Client;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToClient
{
    protected static function bootBelongsToClient(): void
    {
        static::addGlobalScope(new ClientScope);

        // Client users can only create rows for their own client.
        static::creating(function ($model) {
            $user = auth()->user();
            if ($user && $user->role->isClient()) {
                $model->client_id = $user->client_id;
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
