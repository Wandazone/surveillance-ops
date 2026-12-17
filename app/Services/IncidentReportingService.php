<?php

namespace App\Services;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\StakeholderStatus;
use App\Mail\IncidentReportMail;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Models\IncidentEvidence;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class IncidentReportingService
{
    /**
     * Get aggregate report metrics for a specific date range and optional location.
     *
     * @return array{
     *     total_incidents: int,
     *     open_count: int,
     *     resolved_count: int,
     *     escalated_count: int,
     *     closed_count: int,
     *     mean_time_to_escalate_minutes: float|null,
     *     by_type: array<string, int>,
     *     by_severity: array<string, int>,
     *     by_status: array<string, int>,
     * }
     */
    public function getMetrics(CarbonInterface $startDate, CarbonInterface $endDate, ?int $locationId = null): array
    {
        $query = Incident::query()
            ->whereBetween('occurred_at', [$startDate->startOfDay(), $endDate->endOfDay()])
            ->when($locationId, fn (Builder $q) => $q->where('location_id', $locationId));

        $incidents = $query->get();
        $total = $incidents->count();

        $byType = [];
        foreach (IncidentType::cases() as $type) {
            $byType[$type->value] = 0;
        }

        $bySeverity = [];
        foreach (IncidentSeverity::cases() as $sev) {
            $bySeverity[$sev->value] = 0;
        }

        $byStatus = [];
        foreach (IncidentStatus::cases() as $stat) {
            $byStatus[$stat->value] = 0;
        }

        $escalationDurations = [];

        foreach ($incidents as $inc) {
            $typeKey = $inc->incident_type->value;
            $sevKey = $inc->severity->value;
            $statKey = $inc->status->value;

            $byType[$typeKey] = ($byType[$typeKey] ?? 0) + 1;
            $bySeverity[$sevKey] = ($bySeverity[$sevKey] ?? 0) + 1;
            $byStatus[$statKey] = ($byStatus[$statKey] ?? 0) + 1;

            if ($inc->escalated_at && $inc->occurred_at) {
                $escalationDurations[] = $inc->occurred_at->diffInMinutes($inc->escalated_at);
            }
        }

        $mtte = count($escalationDurations) > 0
            ? round(array_sum($escalationDurations) / count($escalationDurations), 1)
            : null;

        return [
            'total_incidents' => $total,
            'open_count' => ($byStatus[IncidentStatus::OPEN->value] ?? 0) + ($byStatus[IncidentStatus::INVESTIGATING->value] ?? 0),
            'resolved_count' => $byStatus[IncidentStatus::RESOLVED->value] ?? 0,
            'escalated_count' => $byStatus[IncidentStatus::ESCALATED->value] ?? 0,
            'closed_count' => $byStatus[IncidentStatus::CLOSED->value] ?? 0,
            'mean_time_to_escalate_minutes' => $mtte,
            'by_type' => $byType,
            'by_severity' => $bySeverity,
            'by_status' => $byStatus,
        ];
    }

    /**
     * Generate CSV export content for incidents within a period.
     */
    public function generateCsv(CarbonInterface $startDate, CarbonInterface $endDate, ?int $locationId = null): string
    {
        $incidents = Incident::query()
            ->with(['shift', 'location', 'reporter', 'workOrder'])
            ->whereBetween('occurred_at', [$startDate->startOfDay(), $endDate->endOfDay()])
            ->when($locationId, fn (Builder $q) => $q->where('location_id', $locationId))
            ->orderBy('occurred_at')
            ->get();

        $output = fopen('php://temp', 'r+');

        // Headers
        fputcsv($output, [
            'Incident Number',
            'Occurred At',
            'Shift',
            'Shift Date',
            'Location',
            'Equipment Reference',
            'Title',
            'Type',
            'Severity',
            'Status',
            'Reported By',
            'Escalated CM Work Order',
            'Escalated At',
            'Resolved At',
        ]);

        foreach ($incidents as $inc) {
            fputcsv($output, [
                $inc->incident_number,
                $inc->occurred_at->toDateTimeString(),
                $inc->shift?->name,
                $inc->shift_date->toDateString(),
                $inc->location?->name ?? '-',
                $inc->equipment_reference ?? '-',
                $inc->title,
                $inc->incident_type->label(),
                $inc->severity->label(),
                $inc->status->label(),
                $inc->reporter?->name,
                $inc->workOrder?->wo_number ?? '-',
                $inc->escalated_at?->toDateTimeString() ?? '-',
                $inc->resolved_at?->toDateTimeString() ?? '-',
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv ?: '';
    }

    /**
     * Build a structured email subject, plain-text summary, and mailto link for forwarding the full incident.
     *
     * @return array{subject: string, plain_text: string, mailto_url: string}
     */
    public function buildEmailSummary(Incident $incident): array
    {
        $incident->loadMissing([
            'shift',
            'location',
            'reporter',
            'supervisorVerifier',
            'stakeholders.updater',
            'technicianTicket.assignee',
            'workOrder.assignee',
            'chronologies.evidence',
        ]);

        $subject = sprintf(
            '[SRV-OPS][%s][%s] %s',
            $incident->incident_number ?: ('INC-'.$incident->id),
            strtoupper($incident->severity->label()),
            $incident->title
        );

        $lines = [
            'LAPORAN INSIDEN SURVEILLANCE (SRV OPERATION)',
            '====================================================',
            'Kode Insiden   : '.($incident->incident_number ?: '-'),
            'Judul          : '.$incident->title,
            'Jenis / Level  : '.$incident->incident_type->label().' / '.$incident->severity->label(),
            'Status         : '.$incident->status->label(),
            'Waktu Kejadian : '.($incident->occurred_at?->format('d M Y H:i') ?? '-'),
            'Lokasi / Site  : '.($incident->location?->name ?? 'Unspecified Location'),
            'Shift / Pelapor: '.($incident->shift?->name ?? '-').' / '.($incident->reporter?->name ?? 'System'),
            'Verifikasi SPV : '.($incident->supervisor_verified_at
                ? ($incident->supervisorVerifier?->name ?? 'Supervisor').' ('.$incident->supervisor_verified_at->format('d M Y H:i').')'
                : 'Belum diverifikasi'),
            '',
            'URAIAN KEJADIAN:',
            trim((string) $incident->description),
        ];

        if ($incident->footage_availability || $incident->footage_storage_location || $incident->footage_reference || $incident->footage_time_range) {
            $lines[] = '';
            $lines[] = 'REFERENSI REKAMAN CCTV:';
            $lines[] = '- Ketersediaan : '.($incident->footage_availability?->label() ?? '-');
            if ($incident->footage_storage_location) {
                $lines[] = '- Penyimpanan  : '.$incident->footage_storage_location;
            }
            if ($incident->footage_reference) {
                $lines[] = '- Referensi    : '.$incident->footage_reference;
            }
            if ($incident->footage_time_range) {
                $lines[] = '- Rentang Waktu: '.$incident->footage_time_range;
            }
        }

        $chronologies = $incident->chronologies->where('include_in_pdf', true)->values();
        if ($chronologies->isNotEmpty()) {
            $lines[] = '';
            $lines[] = 'KRONOLOGI KEJADIAN ('.$chronologies->count().' entri):';
            foreach ($chronologies as $idx => $entry) {
                $time = $entry->event_time->format('d M Y H:i');
                $loc = $entry->camera_or_location ?: 'Non-Kamera';
                $tag = $entry->action_tag ? " [{$entry->action_tag}]" : '';
                $ref = ($entry->evidence && ! $entry->evidence->trashed())
                    ? " (Ref File: {$entry->evidence->original_filename})"
                    : '';
                $lines[] = sprintf('%d. %s | %s%s: %s%s', $idx + 1, $time, $loc, $tag, trim($entry->description), $ref);
            }
        }

        $activeStakeholders = $incident->stakeholders
            ->filter(fn ($s): bool => $s->status !== StakeholderStatus::NOT_CONTACTED)
            ->values();

        if ($activeStakeholders->isNotEmpty()) {
            $lines[] = '';
            $lines[] = 'ESKALASI & STATUS STAKEHOLDER:';
            foreach ($activeStakeholders as $stk) {
                $pic = $stk->pic_name ? " (PIC: {$stk->pic_name})" : '';
                $summary = $stk->action_summary ?: $stk->resolution_notes ?: '-';
                $lines[] = sprintf('- %s [%s]%s: %s', $stk->department, $stk->status->label(), $pic, trim($summary));
            }
        }

        if ($incident->technicianTicket) {
            $lines[] = '';
            $lines[] = 'TINDAK LANJUT CM TICKET: '.$incident->technicianTicket->ticket_number.' ('.$incident->technicianTicket->status->label().')';
        } elseif ($incident->workOrder) {
            $lines[] = '';
            $lines[] = 'TINDAK LANJUT WORK ORDER: '.$incident->workOrder->wo_number.' ('.$incident->workOrder->status->label().')';
        }

        if ($incident->resolution_notes) {
            $lines[] = '';
            $lines[] = 'CATATAN RESOLUSI KESELURUHAN:';
            $lines[] = trim((string) $incident->resolution_notes);
        }

        $lines[] = '';
        $lines[] = 'Link Sistem: '.route('incidents.show', ['incident' => $incident, 'panel' => 'chronology']);

        $plainText = implode("\n", $lines);

        // Keep mailto body within standard mail client URL limits (~1600 chars)
        $mailtoBody = mb_strlen($plainText) > 1600
            ? mb_substr($plainText, 0, 1520)."\n\n[Ringkasan dipotong untuk batas URL email. Lampirkan Full Incident Report PDF untuk detail lengkap.]"
            : $plainText;

        $mailtoUrl = 'mailto:?subject='.rawurlencode($subject).'&body='.rawurlencode($mailtoBody);

        return [
            'subject' => $subject,
            'plain_text' => $plainText,
            'mailto_url' => $mailtoUrl,
        ];
    }

    /**
     * Generate a management-ready Full Incident & Visual Chronology PDF report.
     *
     * @return array{binary: string, filename: string, entries_count: int}
     */
    public function generateChronologyPdf(Incident $incident, User $actor, bool $recordAuditEvent = true): array
    {
        $incident->loadMissing([
            'shift',
            'location',
            'reporter',
            'supervisorVerifier',
            'stakeholders.updater',
            'technicianTicket.assignee',
            'workOrder.assignee',
        ]);

        $entries = $incident->chronologies()
            ->with(['evidence', 'creator'])
            ->where('include_in_pdf', true)
            ->orderBy('event_time')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $evidenceService = app(IncidentEvidenceService::class);
        $preparedEntries = $entries->map(function ($entry) use ($evidenceService): array {
            $evidence = $entry->evidence;
            $imageDataUri = null;
            $referenceFilename = null;
            $mediaType = null;
            $hasSnapshot = false;

            if ($evidence instanceof IncidentEvidence && ! $evidence->trashed()) {
                $referenceFilename = $evidence->original_filename;
                $mediaType = $evidence->media_type->value;

                $raw = $evidence->isImage()
                    ? $evidenceService->readNasMediaBytes($evidence->storage_path, $evidence->root_path)
                    : $evidenceService->readSnapshotBytes($evidence->snapshot_path);

                if (is_string($raw) && $raw !== '') {
                    $mime = $evidence->isImage() ? $evidence->mime_type : 'image/jpeg';
                    $imageDataUri = 'data:'.$mime.';base64,'.base64_encode($raw);
                    $hasSnapshot = $evidence->isVideo();
                }
            }

            return [
                'id' => $entry->id,
                'event_time' => $entry->event_time,
                'camera_or_location' => $entry->camera_or_location,
                'action_tag' => $entry->action_tag,
                'description' => $entry->description,
                'creator_name' => $entry->creator?->name ?? 'System',
                'reference_filename' => $referenceFilename,
                'stored_filename' => $evidence?->stored_filename,
                'media_type' => $mediaType,
                'file_hash' => $evidence?->file_hash,
                'image_data_uri' => $imageDataUri,
                'has_snapshot' => $hasSnapshot,
            ];
        })->all();

        $activeStakeholders = $incident->stakeholders
            ->filter(fn ($s): bool => $s->status !== StakeholderStatus::NOT_CONTACTED)
            ->values();

        // Include legacy public evidence_photos if present so no visual evidence is lost when forwarding
        $legacyPhotos = [];
        $publicDisk = Storage::disk('public');
        foreach ($incident->normalizedEvidencePhotos() as $photo) {
            $url = (string) ($photo['url'] ?? '');
            if (! str_starts_with($url, '/storage/')) {
                continue;
            }
            $rel = ltrim(substr($url, strlen('/storage/')), '/');
            if ($rel !== '' && $publicDisk->exists($rel)) {
                $raw = $publicDisk->get($rel);
                if (is_string($raw) && $raw !== '') {
                    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
                    $mime = match ($ext) {
                        'png' => 'image/png',
                        'webp' => 'image/webp',
                        default => 'image/jpeg',
                    };
                    $legacyPhotos[] = [
                        'data_uri' => 'data:'.$mime.';base64,'.base64_encode($raw),
                        'caption' => trim((string) ($photo['caption'] ?? '')),
                        'filename' => (string) ($photo['filename'] ?? basename($rel)),
                        'stage' => (string) ($photo['stage'] ?? 'general'),
                    ];
                }
            }
        }

        $printedAt = Carbon::now();

        $pdf = Pdf::loadView('incidents.chronology-pdf', [
            'incident' => $incident,
            'entries' => $preparedEntries,
            'activeStakeholders' => $activeStakeholders,
            'legacyPhotos' => $legacyPhotos,
            'printedBy' => $actor,
            'printedAt' => $printedAt,
        ])->setPaper('a4', 'portrait');

        $binary = $pdf->output();
        $safeCode = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($incident->incident_number ?: $incident->id));
        $filename = sprintf('incident-report-%s-%s.pdf', $safeCode, $printedAt->format('Ymd-His'));

        if ($recordAuditEvent) {
            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'chronology_pdf_exported',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "Exported full incident report PDF ({$filename}) containing ".count($preparedEntries)." chronology entry(ies) by {$actor->name}.",
                'metadata' => [
                    'filename' => $filename,
                    'entries_count' => count($preparedEntries),
                    'stakeholders_count' => $activeStakeholders->count(),
                ],
            ]);
        }

        return [
            'binary' => $binary,
            'filename' => $filename,
            'entries_count' => count($preparedEntries),
        ];
    }

    /**
     * Send the full incident report email (with optional PDF attachment) and record an immutable audit event.
     *
     * @param  list<string>  $toEmails
     * @param  list<string>  $ccEmails
     * @return array{to: list<string>, cc: list<string>, attached_pdf: bool, pdf_filename: string|null}
     */
    public function sendReportEmail(
        Incident $incident,
        array $toEmails,
        array $ccEmails,
        ?string $introNotes,
        bool $attachPdf,
        User $actor
    ): array {
        $incident->loadMissing([
            'shift',
            'location',
            'reporter',
            'supervisorVerifier',
            'stakeholders.updater',
            'technicianTicket.assignee',
            'workOrder.assignee',
            'chronologies.evidence',
        ]);

        $pdfData = $attachPdf ? $this->generateChronologyPdf($incident, $actor, false) : null;

        $activeStakeholders = $incident->stakeholders
            ->filter(fn ($s): bool => $s->status !== StakeholderStatus::NOT_CONTACTED)
            ->values();

        $chronologies = $incident->chronologies
            ->where('include_in_pdf', true)
            ->values();

        $mailable = new IncidentReportMail(
            incident: $incident,
            chronologies: $chronologies,
            activeStakeholders: $activeStakeholders,
            sentBy: $actor,
            introNotes: $introNotes,
            pdfBinary: $pdfData['binary'] ?? null,
            pdfFilename: $pdfData['filename'] ?? null
        );

        $pendingMail = Mail::to($toEmails);
        if (! empty($ccEmails)) {
            $pendingMail->cc($ccEmails);
        }
        $pendingMail->send($mailable);

        $recipientSummary = implode(', ', $toEmails);
        IncidentEvent::create([
            'incident_id' => $incident->id,
            'actor_id' => $actor->id,
            'event_type' => 'incident_emailed',
            'from_status' => $incident->status->value,
            'to_status' => $incident->status->value,
            'notes' => "Forwarded incident report via email to {$recipientSummary}".($attachPdf ? ' (with PDF attachment)' : '')." by {$actor->name}.",
            'metadata' => [
                'to' => $toEmails,
                'cc' => $ccEmails,
                'attached_pdf' => $attachPdf,
                'pdf_filename' => $pdfData['filename'] ?? null,
            ],
        ]);

        return [
            'to' => $toEmails,
            'cc' => $ccEmails,
            'attached_pdf' => $attachPdf,
            'pdf_filename' => $pdfData['filename'] ?? null,
        ];
    }
}
