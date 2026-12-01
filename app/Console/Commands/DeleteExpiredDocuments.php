<?php

namespace App\Console\Commands;

use App\Services\DocumentService;
use Illuminate\Console\Command;

class DeleteExpiredDocuments extends Command
{
    protected $signature = 'documents:delete-expired';

    protected $description = 'Delete documents whose retention period has expired';

    public function handle(DocumentService $service): int
    {
        $count = $service->deleteExpired();
        $this->info("Processed: {$count}");

        return self::SUCCESS;
    }
}
