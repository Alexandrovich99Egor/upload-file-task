<?php

namespace App\Services;

use App\Mail\DocumentDeleteMail;
use Illuminate\Support\Facades\Mail;
use UnexpectedValueException;

class DeletionNotificationConsumer
{
    public function prepare(string $body): DocumentDeleteMail
    {
        $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($payload)
            || ($payload['type'] ?? null) !== 'document.deleted'
            || ! is_string($payload['document']['name'] ?? null)
            || ! in_array($payload['reason'] ?? null, ['manual', 'expired'], true)
            || ! is_string($payload['deleted_at'] ?? null)) {
            throw new UnexpectedValueException('Invalid document.deleted payload.');
        }

        return new DocumentDeleteMail($payload['document']['name'], $payload['reason'], $payload['deleted_at']);
    }

    public function send(DocumentDeleteMail $mail, string $recipient): void
    {
        Mail::to($recipient)->send($mail);
    }
}
