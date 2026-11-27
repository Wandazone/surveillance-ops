<?php

namespace App\Mail;

use App\Models\RoomAccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RoomAccessStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public RoomAccessRequest $accessRequest,
        public string $eventLabel = 'Status Updated',
        public ?string $operatorNotes = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[SRV-OPS] Notifikasi Akses Ruangan CCTV {$this->accessRequest->request_number} — {$this->accessRequest->status->label()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.room-access-status',
        );
    }
}
