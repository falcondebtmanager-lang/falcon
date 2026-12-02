<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ImportMapping extends Model
{
    use BelongsToClient, HasUuids;

    protected $fillable = ['client_id', 'name', 'mapping', 'created_by'];

    protected function casts(): array
    {
        return ['mapping' => 'array'];
    }
}
