<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\ShiftOfficer;
use App\Models\ShiftSchedule;
use App\Models\ShiftTeam;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ShiftScheduleService
{
    public function getPaginated(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return ShiftSchedule::query()->with(['team', 'officer', 'creator', 'updater'])
            ->when(! empty($filters['date']), fn (Builder $q) => $q->whereDate('shift_date', $filters['date']))
            ->when(! empty($filters['team_id']), fn (Builder $q) => $q->where('shift_team_id', $filters['team_id']))
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['from']), fn (Builder $q) => $q->whereDate('shift_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn (Builder $q) => $q->whereDate('shift_date', '<=', $filters['to']))
            ->orderByDesc('scheduled_take_time')->paginate($perPage);
    }

    public function create(array $data, User $actor): ShiftSchedule
    {
        return DB::transaction(function () use ($data, $actor): ShiftSchedule {
            $team = ShiftTeam::findOrFail($data['shift_team_id']);
            $officer = ShiftOfficer::findOrFail($data['shift_officer_id']);
            $this->assertOfficerBelongsToTeam($officer, $team);
            $takeTime = Carbon::parse($data['scheduled_take_time']);
            $endTime = Carbon::parse($data['scheduled_end_time']);
            $this->assertTimeOrder($takeTime, $endTime);
            $this->assertNoDuplicateSlot($data['shift_date'], $takeTime, $team->id);

            return ShiftSchedule::create([
                'shift_date' => $data['shift_date'], 'shift_team_id' => $team->id,
                'shift_officer_id' => $officer->id, 'scheduled_take_time' => $takeTime,
                'scheduled_end_time' => $endTime, 'status' => $data['status'] ?? 'scheduled',
                'created_by' => $actor->id,
            ]);
        });
    }

    public function update(ShiftSchedule $schedule, array $data, User $actor): ShiftSchedule
    {
        return DB::transaction(function () use ($schedule, $data, $actor): ShiftSchedule {
            $locked = ShiftSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            if ($locked->actual_take_time !== null || $locked->status !== 'scheduled') {
                throw new BusinessRuleViolation('Only future scheduled roster rows can be edited.');
            }

            $takeTime = isset($data['scheduled_take_time']) ? Carbon::parse($data['scheduled_take_time']) : $locked->scheduled_take_time;
            $endTime = isset($data['scheduled_end_time']) ? Carbon::parse($data['scheduled_end_time']) : $locked->scheduled_end_time;
            $this->assertTimeOrder($takeTime, $endTime);

            if (isset($data['shift_officer_id'])) {
                $officer = ShiftOfficer::findOrFail($data['shift_officer_id']);
                $this->assertOfficerBelongsToTeam($officer, $locked->team);
                $locked->shift_officer_id = $officer->id;
            }
            $this->assertNoDuplicateSlot($locked->shift_date->toDateString(), $takeTime, $locked->shift_team_id, $locked->id);
            $locked->scheduled_take_time = $takeTime;
            $locked->scheduled_end_time = $endTime;
            $locked->updated_by = $actor->id;
            $locked->save();

            return $locked->fresh(['team', 'officer', 'creator', 'updater']);
        });
    }

    public function markActive(ShiftSchedule $schedule, User $actor): ShiftSchedule
    {
        return DB::transaction(function () use ($schedule, $actor): ShiftSchedule {
            $locked = ShiftSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            if ($locked->actual_take_time !== null) {
                throw BusinessRuleViolation::conflict('This schedule has already been taken over.');
            }
            if ($locked->status === 'completed') {
                throw new BusinessRuleViolation('A completed schedule cannot be taken over again.');
            }
            $locked->actual_take_time = Carbon::now();
            $locked->status = 'active';
            $locked->updated_by = $actor->id;
            $locked->save();

            return $locked->fresh(['team', 'officer']);
        });
    }

    private function assertOfficerBelongsToTeam(ShiftOfficer $officer, ShiftTeam $team): void
    {
        if (! $officer->is_active || $officer->shift_team_id !== $team->id) {
            throw new BusinessRuleViolation('The selected officer is inactive or does not belong to the selected team.');
        }
    }

    private function assertTimeOrder(Carbon $takeTime, Carbon $endTime): void
    {
        if ($endTime->lessThanOrEqualTo($takeTime)) {
            throw new BusinessRuleViolation('Scheduled end time must be after the scheduled take time.');
        }
    }

    private function assertNoDuplicateSlot(string $date, Carbon $takeTime, int $teamId, ?int $ignoreId = null): void
    {
        $exists = ShiftSchedule::query()->whereDate('shift_date', $date)
            ->where('scheduled_take_time', $takeTime)->where('shift_team_id', $teamId)
            ->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))->exists();
        if ($exists) {
            throw BusinessRuleViolation::conflict('A roster with the same date, take time, and team already exists.');
        }
    }
}
