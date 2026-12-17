<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value', 'updated_by'])]
class AppSetting extends Model
{
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $row = static::where('key', $key)->first();

        return ($row && $row->value !== null && trim($row->value) !== '')
            ? $row->value
            : $default;
    }

    public static function setValue(string $key, ?string $value, ?int $actorId = null): void
    {
        $normalized = $value !== null && trim($value) !== '' ? trim($value) : null;

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $normalized, 'updated_by' => $actorId]
        );
    }
}
