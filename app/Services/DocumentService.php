<?php

namespace App\Services;

use App\Enums\DocumentCategory;
use App\Models\DebtCase;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentService
{
    public function activeDisk(): string
    {
        return config('filesystems.documents_disk') ?: config('filesystems.default', 'local');
    }

    public function maxFileSizeKb(): int
    {
        $mb = min(max((int) env('UPLOAD_MAX_MB', 20), 1), 50);

        return $mb * 1024;
    }

    /**
     * Store a beneficiary/case document on the active storage disk (e.g. Cloudflare R2 in production).
     */
    public function store(
        DebtCase $case,
        User $user,
        UploadedFile $file,
        DocumentCategory $category,
        ?string $title = null,
        string $visibility = 'client',
        ?string $notes = null,
        ?AuditLogger $audit = null,
    ): Document {
        $disk = $this->activeDisk();
        $originalName = basename($file->getClientOriginalName()) ?: 'document';
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        $directory = 'documents/'.$case->client_id.'/'.$case->id;
        $filename = Str::uuid()->toString().($ext !== '' ? '.'.$ext : '');

        $path = $file->storeAs($directory, $filename, $disk);

        if ($path === false) {
            throw new \RuntimeException('Failed to store document to disk ['.$disk.'].');
        }

        $effectiveVisibility = $user->isFalcon() && in_array($visibility, ['internal', 'client'], true)
            ? $visibility
            : 'client';

        $resolvedTitle = trim((string) $title) !== '' ? trim((string) $title) : $category->shortLabel();

        $document = Document::create([
            'client_id' => $case->client_id,
            'case_id' => $case->id,
            'uploaded_by' => $user->id,
            'title' => $resolvedTitle,
            'original_filename' => $originalName,
            'stored_path' => $path,
            'disk' => $disk,
            'mime_type' => $file->getMimeType() ?: ($file->getClientMimeType() ?: 'application/octet-stream'),
            'size_bytes' => $file->getSize() ?: 0,
            'category' => $category->value,
            'visibility' => $effectiveVisibility,
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
        ]);

        $case->events()->create([
            'type' => 'document',
            'description' => sprintf('Document uploaded (%s): %s', $category->shortLabel(), $document->title),
            'is_internal' => $document->visibility === 'internal',
            'created_by' => $user->id,
        ]);

        $audit?->log('document.uploaded', $document, [
            'case_id' => $case->id,
            'category' => $document->category,
            'visibility' => $document->visibility,
            'disk' => $disk,
        ]);

        return $document;
    }

    public function canAccess(User $user, Document $document): bool
    {
        if ($user->isFalcon()) {
            return true;
        }

        return $document->client_id === $user->client_id && $document->isClientVisible();
    }

    public function streamInline(Document $document): StreamedResponse
    {
        $storage = $document->storage();
        abort_unless($storage->exists($document->stored_path), 404);

        $safeFilename = str_replace(['"', '\\', "\r", "\n"], '_', $document->original_filename);

        return response()->stream(function () use ($storage, $document) {
            $stream = $storage->readStream($document->stored_path);

            if ($stream === false || $stream === null) {
                echo $storage->get($document->stored_path);

                return;
            }

            try {
                fpassthru($stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, 200, [
            'Content-Type' => $document->safeMimeType(),
            'Content-Disposition' => 'inline; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function download(Document $document): StreamedResponse
    {
        $storage = $document->storage();
        abort_unless($storage->exists($document->stored_path), 404);

        return $storage->download($document->stored_path, $document->original_filename, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function delete(Document $document, AuditLogger $audit): void
    {
        $storage = $document->storage();
        if ($document->stored_path && $storage->exists($document->stored_path)) {
            $storage->delete($document->stored_path);
        }

        $audit->log('document.deleted', $document, [
            'case_id' => $document->case_id,
            'category' => $document->category,
            'disk' => $document->diskName(),
        ]);

        $document->delete();
    }
}
