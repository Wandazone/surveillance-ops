<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\Incident;
use App\Models\IncidentChronology;
use App\Models\IncidentEvent;
use App\Models\IncidentEvidence;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class IncidentChronologyService
{
    /**
     * Add a new chronology entry (optionally linked to an incident evidence file).
     *
     * @param  array{
     *     evidence_id?: int|null,
     *     event_time: string,
     *     camera_or_location?: string|null,
     *     action_tag?: string|null,
     *     description: string,
     *     include_in_pdf?: bool,
     *     sort_order?: int|null,
     * }  $data
     */
    public function createEntry(Incident $incident, array $data, User $actor): IncidentChronology
    {
        return DB::transaction(function () use ($incident, $data, $actor): IncidentChronology {
            $evidenceId = ! empty($data['evidence_id']) ? (int) $data['evidence_id'] : null;
            $evidence = null;

            if ($evidenceId !== null) {
                $evidence = IncidentEvidence::where('id', $evidenceId)
                    ->where('incident_id', $incident->id)
                    ->first();

                if (! $evidence) {
                    throw new BusinessRuleViolation('Selected evidence item does not belong to this incident.');
                }
            }

            $nextSort = isset($data['sort_order'])
                ? (int) $data['sort_order']
                : ((int) IncidentChronology::where('incident_id', $incident->id)->max('sort_order') + 10);

            $chronology = IncidentChronology::create([
                'incident_id' => $incident->id,
                'evidence_id' => $evidence?->id,
                'event_time' => Carbon::parse($data['event_time']),
                'camera_or_location' => isset($data['camera_or_location']) && trim((string) $data['camera_or_location']) !== ''
                    ? trim((string) $data['camera_or_location'])
                    : null,
                'action_tag' => isset($data['action_tag']) && trim((string) $data['action_tag']) !== ''
                    ? trim((string) $data['action_tag'])
                    : null,
                'description' => trim((string) $data['description']),
                'include_in_pdf' => array_key_exists('include_in_pdf', $data) ? (bool) $data['include_in_pdf'] : true,
                'sort_order' => $nextSort,
                'created_by' => $actor->id,
            ]);

            $refNote = $evidence ? " (Evidence: {$evidence->stored_filename})" : ' (Non-camera note)';
            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'chronology_added',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "Added chronology entry at {$chronology->event_time->format('d M Y H:i')}{$refNote} by {$actor->name}.",
                'metadata' => [
                    'chronology_id' => $chronology->id,
                    'evidence_id' => $evidence?->id,
                    'event_time' => $chronology->event_time->toIso8601String(),
                    'include_in_pdf' => $chronology->include_in_pdf,
                ],
            ]);

            return $chronology->load(['evidence', 'creator']);
        });
    }

    /**
     * Update an existing chronology entry.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateEntry(IncidentChronology $chronology, array $data, User $actor): IncidentChronology
    {
        return DB::transaction(function () use ($chronology, $data, $actor): IncidentChronology {
            $locked = IncidentChronology::where('id', $chronology->id)->lockForUpdate()->firstOrFail();
            $incident = $locked->incident;

            if (array_key_exists('evidence_id', $data)) {
                $evidenceId = ! empty($data['evidence_id']) ? (int) $data['evidence_id'] : null;
                if ($evidenceId !== null) {
                    $valid = IncidentEvidence::where('id', $evidenceId)
                        ->where('incident_id', $incident->id)
                        ->exists();
                    if (! $valid) {
                        throw new BusinessRuleViolation('Selected evidence item does not belong to this incident.');
                    }
                }
                $locked->evidence_id = $evidenceId;
            }

            if (array_key_exists('event_time', $data) && ! empty($data['event_time'])) {
                $locked->event_time = Carbon::parse($data['event_time']);
            }

            if (array_key_exists('camera_or_location', $data)) {
                $val = trim((string) ($data['camera_or_location'] ?? ''));
                $locked->camera_or_location = $val !== '' ? $val : null;
            }

            if (array_key_exists('action_tag', $data)) {
                $val = trim((string) ($data['action_tag'] ?? ''));
                $locked->action_tag = $val !== '' ? $val : null;
            }

            if (array_key_exists('description', $data)) {
                $locked->description = trim((string) $data['description']);
            }

            if (array_key_exists('include_in_pdf', $data)) {
                $locked->include_in_pdf = (bool) $data['include_in_pdf'];
            }

            if (array_key_exists('sort_order', $data) && $data['sort_order'] !== null) {
                $locked->sort_order = (int) $data['sort_order'];
            }

            $locked->save();

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'chronology_updated',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "Updated chronology entry #{$locked->id} ({$locked->event_time->format('d M Y H:i')}) by {$actor->name}.",
                'metadata' => [
                    'chronology_id' => $locked->id,
                    'include_in_pdf' => $locked->include_in_pdf,
                    'event_time' => $locked->event_time->toIso8601String(),
                ],
            ]);

            return $locked->fresh(['evidence', 'creator']);
        });
    }

    /**
     * Delete a chronology entry and log an immutable audit event.
     */
    public function deleteEntry(IncidentChronology $chronology, User $actor): void
    {
        DB::transaction(function () use ($chronology, $actor): void {
            $locked = IncidentChronology::where('id', $chronology->id)->lockForUpdate()->firstOrFail();
            $incident = $locked->incident;
            $chronologyId = $locked->id;
            $eventTimeLabel = $locked->event_time->format('d M Y H:i');

            $locked->delete();

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'chronology_deleted',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "Deleted chronology entry #{$chronologyId} ({$eventTimeLabel}) by {$actor->name}.",
                'metadata' => [
                    'chronology_id' => $chronologyId,
                ],
            ]);
        });
    }
}
