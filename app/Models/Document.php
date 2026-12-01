<?php

namespace App\Models;

use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['original_name', 'disk', 'path', 'mime_type', 'size', 'expires_at'])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory;

    /** @return array{size: string, expires_at: string} */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'expires_at' => 'immutable_datetime',
        ];
    }
}
