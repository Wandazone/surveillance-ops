<?php

namespace App\Models;

use App\Enums\EvidenceMediaType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'incident_id',
    'original_filename',
    'stored_filename',
    'storage_path',
    'root_path',
    'media_type',
    'mime_type',
    'file_size',
    'file_hash',
    'snapshot_path',
    'captured_at',
    'uploaded_by',
])]
class IncidentEvidence extends Model
{
    use SoftDeletes;

    protected $table = 'incident_evidences';

    protected function casts(): array
    {
        return [
            'media_type' => EvidenceMediaType::class,
            'file_size' => 'integer',
            'captured_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function chronologies(): HasMany
    {
        return $this->hasMany(IncidentChronology::class, 'evidence_id');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(IncidentEvidenceTag::class, 'incident_evidence_id')
            ->orderBy('timestamp_seconds')
            ->orderBy('id');
    }

    public function isVideo(): bool
    {
        return $this->media_type === EvidenceMediaType::VIDEO;
    }

    public function isImage(): bool
    {
        return $this->media_type === EvidenceMediaType::IMAGE;
    }

    public function humanFileSize(): string
    {
        $bytes = max(0, (int) $this->file_size);
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1).' KB';
        }
        if ($bytes < 1073741824) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        return number_format($bytes / 1073741824, 2).' GB';
    }
}
