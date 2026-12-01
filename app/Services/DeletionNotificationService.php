<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Message\AMQPMessage;
use RuntimeException;

class DeletionNotificationService
{
    public function __construct(private RabbitMqService $rabbitmq) {}

    public function record(Document $document, string $reason): void
    {
        $recipient = config('documents.notification_email');
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('A valid document notification email must be configured.');
        }

        $eventId = (string) Str::uuid();
        $deletedAt = now();
        DB::table('deletion_notifications')->insert([
            'event_id' => $eventId,
            'payload' => json_encode([
                'event_id' => $eventId,
                'type' => 'document.deleted',
                'to' => $recipient,
                'subject' => 'Document deleted',
                'body' => "Document \"{$document->original_name}\" was deleted ({$reason}).",
                'document' => [
                    'id' => $document->id,
                    'name' => $document->original_name,
                    'size' => $document->size,
                    'uploaded_at' => $document->created_at->toIso8601String(),
                    'expires_at' => $document->expires_at->toIso8601String(),
                ],
                'reason' => $reason,
                'deleted_at' => $deletedAt->toIso8601String(),
            ], JSON_THROW_ON_ERROR),
            'created_at' => $deletedAt,
            'updated_at' => $deletedAt,
        ]);
    }

    public function publishPending(): int
    {
        $ids = DB::table('deletion_notifications')->whereNull('published_at')->orderBy('id')->limit(100)->pluck('id');
        if ($ids->isEmpty()) {
            return 0;
        }

        return $this->rabbitmq->withChannel(function (AMQPChannel $channel, string $queue) use ($ids): int {
            $channel->confirm_select();
            $channel->set_nack_handler(function (): void {
                throw new RuntimeException('RabbitMQ rejected the notification.');
            });
            $channel->set_return_listener(function (): void {
                throw new RuntimeException('RabbitMQ could not route the notification.');
            });

            $published = 0;
            foreach ($ids as $id) {
                $published += DB::transaction(function () use ($id, $channel, $queue): int {
                    $notification = DB::table('deletion_notifications')->where('id', $id)->lockForUpdate()->first();
                    if ($notification === null || $notification->published_at !== null) {
                        return 0;
                    }

                    $channel->basic_publish(new AMQPMessage($notification->payload, [
                        'content_type' => 'application/json',
                        'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
                        'message_id' => $notification->event_id,
                        'type' => 'document.deleted',
                    ]), '', $queue, true);
                    $channel->wait_for_pending_acks_returns(5.0);
                    DB::table('deletion_notifications')->where('id', $id)->update([
                        'published_at' => now(),
                        'updated_at' => now(),
                    ]);

                    return 1;
                });
            }

            return $published;
        });
    }
}
