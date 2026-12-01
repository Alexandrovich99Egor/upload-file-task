<?php

namespace Database\Factories;

use App\Models\Document;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    /** @return array{original_name: string, disk: string, path: string, mime_type: string, size: int, expires_at: Carbon} */
    public function definition(): array
    {
        return [
            'original_name' => 'report.pdf',
            'disk' => 'local',
            'path' => 'documents/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => 128,
            'expires_at' => now()->addHours(24),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subSecond()]);
    }
}
