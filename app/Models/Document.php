<?php

namespace App\Models;

use App\Enums\DocumentCategory;
use App\Models\Concerns\BelongsToClient;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    use BelongsToClient, HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer'];
    }

    public function debtCase(): BelongsTo
    {
        return $this->belongsTo(DebtCase::class, 'case_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isClientVisible(): bool
    {
        return $this->visibility === 'client';
    }

    public function diskName(): string
    {
        return $this->disk ?: 'local';
    }

    public function storage(): Filesystem
    {
        return Storage::disk($this->diskName());
    }

    public function categoryEnum(): ?DocumentCategory
    {
        return DocumentCategory::tryFrom((string) $this->category);
    }

    public function categoryLabel(): string
    {
        return $this->categoryEnum()?->label() ?? ucwords(str_replace('_', ' ', (string) $this->category));
    }

    public function categoryShortLabel(): string
    {
        return $this->categoryEnum()?->shortLabel() ?? ucwords(str_replace('_', ' ', (string) $this->category));
    }

    public function categoryBadgeTone(): string
    {
        return $this->categoryEnum()?->badgeTone() ?? 'bg-slate-100 text-slate-700';
    }

    public function extension(): string
    {
        return strtolower(pathinfo((string) $this->original_filename, PATHINFO_EXTENSION));
    }

    public function isImage(): bool
    {
        $mime = strtolower((string) $this->mime_type);
        $ext = $this->extension();

        return in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif', 'image/bmp'], true)
            || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true);
    }

    public function isPdf(): bool
    {
        return strtolower((string) $this->mime_type) === 'application/pdf' || $this->extension() === 'pdf';
    }

    public function isTextPreviewable(): bool
    {
        return in_array(strtolower((string) $this->mime_type), ['text/plain', 'text/csv', 'application/csv'], true)
            || in_array($this->extension(), ['txt', 'csv'], true);
    }

    public function isViewableInline(): bool
    {
        return $this->isImage() || $this->isPdf() || $this->isTextPreviewable();
    }

    public function safeMimeType(): string
    {
        if ($this->isPdf()) {
            return 'application/pdf';
        }

        if ($this->isImage()) {
            return match ($this->extension()) {
                'png' => 'image/png',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
                'bmp' => 'image/bmp',
                default => 'image/jpeg',
            };
        }

        if ($this->extension() === 'csv') {
            return 'text/csv; charset=UTF-8';
        }

        if ($this->extension() === 'txt') {
            return 'text/plain; charset=UTF-8';
        }

        return $this->mime_type ?: 'application/octet-stream';
    }

    public function humanSize(): string
    {
        $bytes = max(0, (int) $this->size_bytes);

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / (1024 * 1024), 2).' MB';
    }
}
