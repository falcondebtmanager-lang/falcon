<?php

namespace App\Models;

use App\Enums\BatchStatus;
use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UploadBatch extends Model
{
    use BelongsToClient, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => BatchStatus::class,
            'confirmed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function mapping(): BelongsTo
    {
        return $this->belongsTo(ImportMapping::class, 'mapping_id');
    }

    public function stagingRows(): HasMany
    {
        return $this->hasMany(BatchStagingRow::class, 'batch_id');
    }

    public function cases(): HasMany
    {
        return $this->hasMany(DebtCase::class, 'batch_id');
    }
}
