<?php

namespace App\Casts;

use App\Enums\IncidentType;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Safely casts incident_type to IncidentType when recognized, and preserves raw string fallback for unknown legacy values.
 *
 * @implements CastsAttributes<IncidentType|string|null, IncidentType|string|null>
 */
class SafeIncidentTypeCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): IncidentType|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof IncidentType) {
            return $value;
        }

        $raw = (string) $value;

        return IncidentType::tryFrom($raw) ?? $raw;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof IncidentType) {
            return $value->value;
        }

        return trim((string) $value);
    }
}
