<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BeneficiaryCategory extends Model
{
    use HasUuids;

    protected $fillable = [
        'client_id', 'name', 'slug', 'color', 'description', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return array<int, string> */
    public static function colors(): array
    {
        return ['sky', 'violet', 'emerald', 'amber', 'teal', 'rose', 'orange', 'lime', 'indigo', 'slate'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function debtCases(): HasMany
    {
        return $this->hasMany(DebtCase::class, 'beneficiary_category_id');
    }

    public function isGlobal(): bool
    {
        return $this->client_id === null;
    }

    /** Categories a client may use: shared defaults plus their own. */
    public function scopeAvailableTo(Builder $query, ?string $clientId): Builder
    {
        if ($clientId === null) {
            return $query;
        }

        return $query->where(fn (Builder $query) => $query
            ->whereNull('client_id')
            ->orWhere('client_id', $clientId));
    }
}
