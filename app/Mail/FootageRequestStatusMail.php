<?php

namespace App\Mail;

use App\Models\FootageRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FootageRequestStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public FootageRequest $footageRequest,
        public ?string $notes = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[SRV-OPS] Notifikasi Permohonan Footage CCTV {$this->footageRequest->request_number} — {$this->footageRequest->status->label()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.footage-request-status',
        );
    }
}
