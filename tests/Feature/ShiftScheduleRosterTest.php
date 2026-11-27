<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleViolation;
use App\Models\ShiftOfficer;
use App\Models\ShiftSchedule;
use App\Models\ShiftTeam;
use App\Models\User;
use App\Services\ShiftScheduleService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftTeamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftScheduleRosterTest extends TestCase
{
    use RefreshDatabase;

    private ShiftTeam $team;

    private ShiftOfficer $officer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftTeamSeeder::class);
        $this->team = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();
        $this->officer = ShiftOfficer::create(['shift_team_id' => $this->team->id, 'name' => 'Roster Officer', 'employee_code' => 'RST-001']);
    }

    private function supervisor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Supervisor');

        return $user;
    }

    private function payload(string $date = '2026-11-01'): array
    {
        return ['shift_date' => $date, 'shift_team_id' => $this->team->id, 'shift_officer_id' => $this->officer->id, 'scheduled_take_time' => "$date 07:00:00", 'scheduled_end_time' => "$date 15:00:00"];
    }

    public function test_roster_stores_full_timestamp_and_audit_creator(): void
    {
        $actor = $this->supervisor();
        $this->actingAs($actor)->post(route('shift-schedules.store'), $this->payload())->assertRedirect();
        $schedule = ShiftSchedule::firstOrFail();
        $this->assertSame('2026-11-01', $schedule->shift_date->toDateString());
        $this->assertSame('2026-11-01 07:00:00', $schedule->scheduled_take_time->format('Y-m-d H:i:s'));
        $this->assertNull($schedule->actual_take_time);
        $this->assertSame($actor->id, $schedule->created_by);
    }

    public function test_different_dates_are_distinct_but_duplicate_slot_is_rejected(): void
    {
        $actor = $this->supervisor();
        $this->actingAs($actor)->post(route('shift-schedules.store'), $this->payload('2026-11-01'))->assertRedirect();
        $this->actingAs($actor)->post(route('shift-schedules.store'), $this->payload('2026-11-02'))->assertRedirect();
        $this->actingAs($actor)->post(route('shift-schedules.store'), $this->payload('2026-11-01'))->assertSessionHas('error');
        $this->assertSame(2, ShiftSchedule::count());
    }

    public function test_future_roster_can_change_but_taken_history_cannot(): void
    {
        $actor = $this->supervisor();
        $this->actingAs($actor)->post(route('shift-schedules.store'), $this->payload())->assertRedirect();
        $schedule = ShiftSchedule::firstOrFail();
        $replacement = ShiftOfficer::create(['shift_team_id' => $this->team->id, 'name' => 'Replacement', 'employee_code' => 'RST-002']);
        $this->actingAs($actor)->patch(route('shift-schedules.update', $schedule), ['shift_officer_id' => $replacement->id, 'scheduled_take_time' => '2026-11-01 08:00:00', 'scheduled_end_time' => '2026-11-01 16:00:00'])->assertRedirect();
        $this->assertSame($replacement->id, $schedule->fresh()->shift_officer_id);
        app(ShiftScheduleService::class)->markActive($schedule->fresh(), $actor);
        $this->actingAs($actor)->patch(route('shift-schedules.update', $schedule), ['shift_officer_id' => $this->officer->id, 'scheduled_take_time' => '2026-11-01 09:00:00', 'scheduled_end_time' => '2026-11-01 17:00:00'])->assertSessionHas('error');
        $this->assertSame('2026-11-01 08:00:00', $schedule->fresh()->scheduled_take_time->format('Y-m-d H:i:s'));
    }

    public function test_team_mismatch_and_duplicate_takeover_are_rejected(): void
    {
        $actor = $this->supervisor();
        $teamB = ShiftTeam::where('code', 'TEAM_B')->firstOrFail();
        $officerB = ShiftOfficer::create(['shift_team_id' => $teamB->id, 'name' => 'Team B Officer', 'employee_code' => 'RST-B']);
        $payload = $this->payload('2026-11-03');
        $payload['shift_officer_id'] = $officerB->id;
        $this->actingAs($actor)->post(route('shift-schedules.store'), $payload)->assertSessionHasErrors('shift_officer_id');
        $this->actingAs($actor)->post(route('shift-schedules.store'), $this->payload('2026-11-03'))->assertRedirect();
        $service = app(ShiftScheduleService::class);
        $schedule = ShiftSchedule::firstOrFail();
        $service->markActive($schedule, $actor);
        $this->expectException(BusinessRuleViolation::class);
        $service->markActive($schedule->fresh(), $actor);
    }

    public function test_operator_can_view_but_cannot_manage_roster(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');
        $this->actingAs($operator)->get(route('shift-schedules.index'))->assertOk();
        $this->actingAs($operator)->post(route('shift-schedules.store'), $this->payload())->assertForbidden();
    }
}
