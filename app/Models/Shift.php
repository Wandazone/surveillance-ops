<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'start_time', 'end_time', 'is_overnight', 'is_active', 'description'])]
class Shift extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_overnight' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope a query to only include active shifts.
     *
     * @param  Builder<Shift>  $query
     * @return Builder<Shift>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Determine if a given time string (H:i or H:i:s) falls within this shift window.
     */
    public function coversTime(string $time): bool
    {
        $checkTime = substr($time, 0, 8);
        if (strlen($checkTime) === 5) {
            $checkTime .= ':00';
        }

        $start = substr($this->start_time, 0, 8);
        $end = substr($this->end_time, 0, 8);

        if ($this->is_overnight) {
            // Cross-midnight: e.g. 23:00:00 to 07:00:00
            // True if time >= 23:00:00 OR time < 07:00:00
            return $checkTime >= $start || $checkTime < $end;
        }

        // Regular intra-day shift: e.g. 07:00:00 to 15:00:00
        // True if time >= 07:00:00 AND time < 15:00:00
        return $checkTime >= $start && $checkTime < $end;
    }
}
