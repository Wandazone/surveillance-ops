<?php

namespace App\Services;

use App\Models\Shift;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;

class ShiftResolverService
{
    /**
     * Primary 24/7 rotational shifts. When windows overlap (SHIFT_4 Standby
     * overlaps SHIFT_1/SHIFT_2), the primary shift wins for desk logging.
     *
     * @var list<string>
     */
    private const PRIMARY_SHIFT_CODES = ['SHIFT_1', 'SHIFT_2', 'SHIFT_3'];

    /**
     * Canonical handover chain: key receives the handover from value.
     *
     * @var array<string, string>
     */
    private const PRECEDING_SHIFT = [
        'SHIFT_1' => 'SHIFT_3',
        'SHIFT_2' => 'SHIFT_1',
        'SHIFT_3' => 'SHIFT_2',
    ];

    /**
     * Canonical handover chain: key hands over to value.
     *
     * @var array<string, string>
     */
    private const FOLLOWING_SHIFT = [
        'SHIFT_1' => 'SHIFT_2',
        'SHIFT_2' => 'SHIFT_3',
        'SHIFT_3' => 'SHIFT_1',
    ];

    /**
     * Convert any instant to business-timezone wall-clock time.
     */
    public function toBusinessTime(?DateTimeInterface $dateTime = null): CarbonImmutable
    {
        $instant = $dateTime ? CarbonImmutable::instance($dateTime) : CarbonImmutable::now();

        return $instant->setTimezone((string) config('operations.business_timezone'));
    }

    /**
     * Resolve the active shift for an instant (defaults to now).
     */
    public function getCurrentShift(?DateTimeInterface $dateTime = null): ?Shift
    {
        $timeString = $this->toBusinessTime($dateTime)->format('H:i:s');
        $activeShifts = $this->getActiveShifts();

        foreach (self::PRIMARY_SHIFT_CODES as $code) {
            $shift = $activeShifts->firstWhere('code', $code);
            if ($shift && $shift->coversTime($timeString)) {
                return $shift;
            }
        }

        foreach ($activeShifts as $shift) {
            if (! in_array($shift->code, self::PRIMARY_SHIFT_CODES, true) && $shift->coversTime($timeString)) {
                return $shift;
            }
        }

        return null;
    }

    /**
     * Business date the shift instance started on. An overnight shift observed
     * after midnight (e.g. 03:00) belongs to the previous calendar date.
     */
    public function getShiftDate(Shift $shift, ?DateTimeInterface $dateTime = null): string
    {
        $local = $this->toBusinessTime($dateTime);

        if ($shift->is_overnight && $local->format('H:i:s') < substr((string) $shift->end_time, 0, 8)) {
            return $local->subDay()->toDateString();
        }

        return $local->toDateString();
    }

    public function getShiftByCode(string $code): ?Shift
    {
        return Shift::active()->where('code', $code)->first();
    }

    /**
     * @return Collection<int, Shift>
     */
    public function getActiveShifts(): Collection
    {
        return Shift::active()->orderBy('start_time')->get();
    }

    public function getPrecedingShift(?Shift $currentShift = null): ?Shift
    {
        $currentShift ??= $this->getCurrentShift();
        $code = $currentShift ? (self::PRECEDING_SHIFT[$currentShift->code] ?? null) : null;

        return $code ? $this->getShiftByCode($code) : null;
    }

    public function getFollowingShift(Shift $shift): ?Shift
    {
        $code = self::FOLLOWING_SHIFT[$shift->code] ?? null;

        return $code ? $this->getShiftByCode($code) : null;
    }
}
