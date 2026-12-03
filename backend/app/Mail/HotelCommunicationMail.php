<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class HotelCommunicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $headline,
        public readonly string $bodyText,
        public readonly ?string $actionLabel = null,
        public readonly ?string $actionUrl = null,
        public readonly ?string $pdfStoragePath = null,
        public readonly ?string $pdfFilename = null,
        public readonly string $propertyName = 'Maison Aurelia'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->propertyName} — {$this->headline}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.hotel_communication',
        );
    }

    public function attachments(): array
    {
        if ($this->pdfStoragePath && Storage::disk('local')->exists($this->pdfStoragePath)) {
            return [
                Attachment::fromStorageDisk('local', $this->pdfStoragePath)
                    ->as($this->pdfFilename ?? 'receipt.pdf')
                    ->withMime('application/pdf'),
            ];
        }

        return [];
    }
}
