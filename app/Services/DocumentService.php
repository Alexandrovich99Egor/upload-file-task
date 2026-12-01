<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DocumentService
{
    public function __construct(private DeletionNotificationService $notifications) {}

    public function paginate(): LengthAwarePaginator
    {
        return Document::query()->latest('id')->paginate(15);
    }

    public function delete(int $id, bool $expiredOnly = false): bool
    {
        return DB::transaction(function () use ($id, $expiredOnly): bool {
            $document = Document::query()->lockForUpdate()->find($id);

            if ($document === null || ($expiredOnly && $document->expires_at->isFuture())) {
                return false;
            }

            $this->notifications->record($document, $expiredOnly ? 'expired' : 'manual');

            $storage = Storage::disk($document->disk);

            if ($storage->exists($document->path) && ! $storage->delete($document->path)) {
                throw new RuntimeException('Failed to delete document from storage.');
            }

            $document->delete();

            return true;
        });
    }

    public function deleteExpired(): int
    {
        $deleted = 0;
        $failed = 0;
        Document::query()->where('expires_at', '<=', now())->select('id')
            ->chunkById(100, function (Collection $documents) use (&$deleted, &$failed): void {
                foreach ($documents as $document) {
                    try {
                        $deleted += (int) $this->delete($document->id, true);
                    } catch (Throwable $exception) {
                        $failed++;
                        report($exception);
                    }
                }
            });

        if ($failed > 0) {
            throw new RuntimeException("Failed to delete {$failed} expired documents; deleted {$deleted}.");
        }

        return $deleted;
    }

    public function upload(UploadedFile $file): Document
    {
        $disk = 'local';
        $path = $file->store('documents', $disk);

        if ($path === false) {
            throw new RuntimeException('Failed to store uploaded document.');
        }

        try {
            $document = Document::create([
                'original_name' => $file->getClientOriginalName(),
                'disk' => $disk,
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'expires_at' => now()->addHours(24),
            ]);
        } catch (Throwable $exception) {
            try {
                if (! Storage::disk($disk)->delete($path)) {
                    report(new RuntimeException('Failed to clean up document after database error.'));
                }
            } catch (Throwable $cleanupException) {
                report($cleanupException);
            }

            throw $exception;
        }

        return $document;
    }
}
