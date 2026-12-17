<?php

namespace App\Mail;

use App\Models\Incident;
use App\Models\IncidentChronology;
use App\Models\IncidentStakeholder;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class IncidentReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, IncidentChronology>  $chronologies
     * @param  Collection<int, IncidentStakeholder>  $activeStakeholders
     */
    public function __construct(
        public Incident $incident,
        public Collection $chronologies,
        public Collection $activeStakeholders,
        public User $sentBy,
        public ?string $introNotes = null,
        public ?string $pdfBinary = null,
        public ?string $pdfFilename = null
    ) {}

    public function envelope(): Envelope
    {
        $code = $this->incident->incident_number ?: ('INC-'.$this->incident->id);
        $severity = strtoupper($this->incident->severity->label());

        return new Envelope(
            subject: "[SRV-OPS][{$code}][{$severity}] {$this->incident->title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.incident-report',
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if ($this->pdfBinary === null || $this->pdfFilename === null) {
            return [];
        }

        return [
            Attachment::fromData(fn (): string => $this->pdfBinary, $this->pdfFilename)
                ->withMime('application/pdf'),
        ];
    }
}
