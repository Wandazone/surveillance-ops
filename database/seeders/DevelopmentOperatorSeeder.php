<?php

namespace Database\Seeders;

use App\Models\ShiftOfficer;
use App\Models\ShiftSchedule;
use App\Models\ShiftTeam;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Local/testing only: one Operator CCTV account per team, linked to the officer
 * master, plus a rotating roster (A -> B -> C -> D) starting today.
 * Credentials come from the environment; nothing is hard-coded.
 */
class DevelopmentOperatorSeeder extends Seeder
{
    /** @var array<string, array{name: string, start: string, hours: int, day: int}> */
    private const ROSTER = [
        'TEAM_A' => ['name' => 'Operator Team A', 'start' => '07:00', 'hours' => 8, 'day' => 0],
        'TEAM_B' => ['name' => 'Operator Team B', 'start' => '15:00', 'hours' => 8, 'day' => 0],
        'TEAM_C' => ['name' => 'Operator Team C', 'start' => '23:00', 'hours' => 8, 'day' => 0],
        'TEAM_D' => ['name' => 'Operator Team D', 'start' => '07:00', 'hours' => 8, 'day' => 1],
    ];

    public function run(): void
    {
        if (app()->environment('production') || ! config('foundation.seed_operators.enabled')) {
            return;
        }

        $password = config('foundation.seed_operators.password');
        $domain = config('foundation.seed_operators.email_domain');

        if (blank($password) || blank($domain)) {
            $this->command?->warn('Development operators skipped: DEVELOPMENT_OPERATOR_PASSWORD is required.');

            return;
        }

        $this->call(ShiftTeamSeeder::class);
        $today = Carbon::today(config('operations.business_timezone', config('app.timezone')));
        $rosterOwner = null;

        foreach (self::ROSTER as $teamCode => $slot) {
            $team = ShiftTeam::where('code', $teamCode)->firstOrFail();
            $letter = strtolower(substr($teamCode, -1));

            $user = User::query()->updateOrCreate(
                ['email' => "operator.{$letter}@{$domain}"],
                ['name' => $slot['name'], 'password' => $password, 'is_active' => true],
            );
            $user->syncRoles('Operator CCTV');
            $rosterOwner ??= $user;

            $officer = ShiftOfficer::query()->updateOrCreate(
                ['employee_code' => 'DEV-OPR-'.strtoupper($letter)],
                ['name' => $slot['name'], 'shift_team_id' => $team->id, 'user_id' => $user->id, 'is_active' => true],
            );

            $date = $today->copy()->addDays($slot['day']);
            $take = Carbon::parse($date->toDateString().' '.$slot['start'], $date->getTimezone());

            ShiftSchedule::query()->firstOrCreate(
                ['shift_date' => $date->toDateString(), 'scheduled_take_time' => $take, 'shift_team_id' => $team->id],
                [
                    'shift_officer_id' => $officer->id,
                    'scheduled_end_time' => $take->copy()->addHours($slot['hours']),
                    'status' => 'scheduled',
                    'created_by' => $rosterOwner->id,
                ],
            );
        }
    }
}
