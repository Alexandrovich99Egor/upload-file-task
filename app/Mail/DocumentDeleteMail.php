<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DocumentDeleteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $documentName,
        public string $reason = 'manual',
        public ?string $deletedAt = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Document deleted: {$this->documentName}",
        );
    }

    public function content(): Content
    {
        $reasonLabel = $this->reason === 'expired' ? 'Expired (24h)' : 'Manual deletion';
        $time = e($this->deletedAt ?? now()->toIso8601String());
        $documentName = e($this->documentName);

        return new Content(
            htmlString: "
                <h2>Document Deleted</h2>
                <p><strong>File:</strong> {$documentName}</p>
                <p><strong>Reason:</strong> {$reasonLabel}</p>
                <p><strong>Deleted at:</strong> {$time}</p>
            ",
        );
    }
}
