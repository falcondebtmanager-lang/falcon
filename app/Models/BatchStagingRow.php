<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * No client_id column: access is always via the parent batch, which is tenant
 * scoped. Never query this model without going through an authorised batch.
 */
class BatchStagingRow extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'raw_data' => 'array',
            'mapped_data' => 'array',
            'validation_errors' => 'array',
            'is_duplicate' => 'boolean',
            'is_excluded' => 'boolean',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(UploadBatch::class, 'batch_id');
    }
}
