<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class DocumentService
{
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
