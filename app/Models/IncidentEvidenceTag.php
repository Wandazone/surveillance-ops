<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'incident_evidence_id',
    'timestamp_seconds',
    'label',
    'color',
    'created_by',
])]
class IncidentEvidenceTag extends Model
{
    protected $table = 'incident_evidence_tags';

    public const ALLOWED_COLORS = ['red', 'amber', 'cobalt', 'emerald'];

    protected function casts(): array
    {
        return [
            'timestamp_seconds' => 'float',
        ];
    }

    public function evidence(): BelongsTo
    {
        return $this->belongsTo(IncidentEvidence::class, 'incident_evidence_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function formattedTimestamp(): string
    {
        $totalSeconds = max(0.0, (float) $this->timestamp_seconds);
        $hours = (int) floor($totalSeconds / 3600);
        $minutes = (int) floor(($totalSeconds - ($hours * 3600)) / 60);
        $seconds = (int) floor($totalSeconds - ($hours * 3600) - ($minutes * 60));
        $millis = (int) round(($totalSeconds - floor($totalSeconds)) * 1000);

        if ($millis >= 1000) {
            $millis = 0;
            $seconds++;
            if ($seconds >= 60) {
                $seconds = 0;
                $minutes++;
            }
        }

        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d.%03d', $hours, $minutes, $seconds, $millis);
        }

        return sprintf('%02d:%02d.%03d', $minutes, $seconds, $millis);
    }
}
