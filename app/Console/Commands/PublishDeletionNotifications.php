<?php

namespace App\Console\Commands;

use App\Services\DeletionNotificationService;
use Illuminate\Console\Command;

class PublishDeletionNotifications extends Command
{
    protected $signature = 'documents:publish-notifications';

    protected $description = 'Publish pending deletion notifications to RabbitMQ';

    public function handle(DeletionNotificationService $service): int
    {
        $count = $service->publishPending();
        $this->info("Processed: {$count}");

        return self::SUCCESS;
    }
}
