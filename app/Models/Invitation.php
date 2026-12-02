<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Invitation extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['role' => Role::class, 'expires_at' => 'datetime', 'accepted_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /** Create an invitation; returns [model, rawToken]. Only the hash is stored. */
    public static function issue(string $email, Role $role, ?string $clientId, User $by, int $days = 3): array
    {
        $raw = Str::random(64);

        $invite = static::create([
            'email' => strtolower($email),
            'role' => $role,
            'client_id' => $clientId,
            'token_hash' => hash('sha256', $raw),
            'expires_at' => now()->addDays($days),
            'invited_by' => $by->id,
        ]);

        return [$invite, $raw];
    }

    public static function findValid(string $rawToken): ?self
    {
        return static::where('token_hash', hash('sha256', $rawToken))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
