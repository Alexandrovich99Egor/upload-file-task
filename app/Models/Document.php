<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['original_name', 'disk', 'path', 'mime_type', 'size', 'expires_at'])]
class Document extends Model
{
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'expires_at' => 'immutable_datetime',
        ];
    }
}
