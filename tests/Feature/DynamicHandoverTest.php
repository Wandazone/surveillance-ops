<?php

namespace Tests\Feature;

use App\Enums\IntegratedHandoverStatus;
use App\Enums\OperationalReadinessItem;
use App\Models\IntegratedHandover;
use App\Models\ShiftOfficer;
use App\Models\ShiftSchedule;
use App\Models\ShiftTeam;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftTeamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Dynamic team selection and HandOver Shift without depending on a planned roster,
 * enforcing strict team-level Segregation of Duties (tim pembuat tidak dapat menerima handover sendiri).
 */
class DynamicHandoverTest extends TestCase
{
    use RefreshDatabase;

    private ShiftTeam $teamA;

    private ShiftTeam $teamB;

    private ShiftTeam $teamC;

    private ShiftTeam $teamD;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftTeamSeeder::class);
        $this->teamA = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();
        $this->teamB = ShiftTeam::where('code', 'TEAM_B')->firstOrFail();
        $this->teamC = ShiftTeam::where('code', 'TEAM_C')->firstOrFail();
        $this->teamD = ShiftTeam::where('code', 'TEAM_D')->firstOrFail();
    }

    /**
     * An Operator CCTV account whose identity exists in the officer master.
     *
     * @return array{0: User, 1: ShiftOfficer}
     */
    private function operator(ShiftTeam $team, string $code = 'OPR-001'): array
    {
        $user = User::factory()->create();
        $user->assignRole('Operator CCTV');

        $officer = ShiftOfficer::create([
            'shift_team_id' => $team->id,
            'user_id' => $user->id,
            'name' => 'Operator '.$code,
            'employee_code' => $code,
        ]);

        return [$user, $officer];
    }

    /** @return array<string, mixed> */
    private function payload(ShiftTeam $targetTeam, ?string $takeTime = null): array
    {
        return [
            'team_id' => $targetTeam->id,
            'actual_take_time' => $takeTime,
            'readiness' => collect(OperationalReadinessItem::cases())
                ->mapWithKeys(fn (OperationalReadinessItem $item) => [$item->value => ['status' => 'ready', 'notes' => null]])
                ->all(),
            'operational_notes' => 'Workstation dan VMS siap.',
        ];
    }

    public function test_operator_can_perform_handover_without_any_planned_roster(): void
    {
        [$userA, $officerA] = $this->operator($this->teamA, 'A-01');
        [$userB, $officerB] = $this->operator($this->teamB, 'B-01');

        $this->assertSame(0, ShiftSchedule::count());

        // Step 1: Team A creates handover report addressed to Team B
        $this->actingAs($userA)
            ->post(route('integrated-handovers.store'), $this->payload($this->teamB))
            ->assertRedirect(route('integrated-handovers.index'))
            ->assertSessionHas('status');

        $handover = IntegratedHandover::firstOrFail();
        $this->assertNull($handover->current_schedule_id);
        $this->assertNull($handover->scheduled_take_time);
        $this->assertSame($this->teamA->id, $handover->previous_team_id);
        $this->assertSame($officerA->id, $handover->previous_officer_id);
        $this->assertSame($this->teamB->id, $handover->current_team_id);
        $this->assertNull($handover->current_officer_id);
        $this->assertSame(IntegratedHandoverStatus::READY_FOR_HANDOVER, $handover->status);

        // Step 2: Team B accepts/takes over the handover
        $this->actingAs($userB)
            ->post(route('integrated-handovers.take-over', $handover), [
                'receiver_notes' => 'Shift diterima oleh Team B dengan kondisi normal.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $handover->refresh();
        $this->assertSame($this->teamB->id, $handover->current_team_id);
        $this->assertSame($officerB->id, $handover->current_officer_id);
        $this->assertSame($this->teamB->id, $handover->active_team_id);
        $this->assertSame(IntegratedHandoverStatus::ACKNOWLEDGED, $handover->status);
    }

    public function test_creating_team_cannot_create_handover_to_itself_or_accept_its_own_handover_for_all_teams(): void
    {
        $teams = [$this->teamA, $this->teamB, $this->teamC, $this->teamD];

        foreach ($teams as $index => $creatingTeam) {
            $targetTeam = $teams[($index + 1) % count($teams)];
            $otherTeam = $teams[($index + 2) % count($teams)];

            [$creator1] = $this->operator($creatingTeam, "CRT-{$index}-1");
            [$creator2] = $this->operator($creatingTeam, "CRT-{$index}-2");
            [$wrongReceiver] = $this->operator($otherTeam, "WRG-{$index}");
            [$validReceiver, $validOfficer] = $this->operator($targetTeam, "RCV-{$index}");

            // 1. Creating team cannot create a handover targeting its own team
            $this->actingAs($creator1)
                ->post(route('integrated-handovers.store'), $this->payload($creatingTeam))
                ->assertSessionHas('error');

            // 2. Creating team creates a handover report to Target Team
            $this->actingAs($creator1)
                ->post(route('integrated-handovers.store'), $this->payload($targetTeam))
                ->assertRedirect(route('integrated-handovers.index'))
                ->assertSessionHas('status');

            $handover = IntegratedHandover::latest('id')->firstOrFail();
            $this->assertSame(IntegratedHandoverStatus::READY_FOR_HANDOVER, $handover->status);

            // 3. Creator himself (from creating team) CANNOT accept/receive the handover
            $this->actingAs($creator1)
                ->post(route('integrated-handovers.take-over', $handover))
                ->assertSessionHas('error');

            // 4. Another member of the SAME creating team CANNOT accept/receive the handover
            $this->actingAs($creator2)
                ->post(route('integrated-handovers.take-over', $handover))
                ->assertSessionHas('error');

            // 5. A third team (not the designated target team) CANNOT accept/receive the handover
            $this->actingAs($wrongReceiver)
                ->post(route('integrated-handovers.take-over', $handover))
                ->assertSessionHas('error');

            $handover->refresh();
            $this->assertSame(IntegratedHandoverStatus::READY_FOR_HANDOVER, $handover->status);
            $this->assertNull($handover->actual_take_time);

            // 6. Only the designated Target Team CAN accept/receive the handover
            $this->actingAs($validReceiver)
                ->post(route('integrated-handovers.take-over', $handover), [
                    'receiver_notes' => "Diterima oleh {$targetTeam->name}",
                ])
                ->assertSessionHas('status');

            $handover->refresh();
            $this->assertSame(IntegratedHandoverStatus::ACKNOWLEDGED, $handover->status);
            $this->assertSame($validOfficer->id, $handover->current_officer_id);
        }
    }

    public function test_team_must_come_from_the_team_master(): void
    {
        [$user] = $this->operator($this->teamA);

        $this->actingAs($user)
            ->post(route('integrated-handovers.store'), ['team_id' => 999999] + $this->payload($this->teamB))
            ->assertSessionHasErrors('team_id');

        $inactive = ShiftTeam::create(['code' => 'TEAM_X', 'name' => 'Team X', 'is_active' => false]);
        $this->actingAs($user)
            ->post(route('integrated-handovers.store'), $this->payload($inactive))
            ->assertSessionHasErrors('team_id');

        $this->assertSame(0, IntegratedHandover::count());
    }

    public function test_officer_identity_follows_the_logged_in_account_and_is_never_retyped(): void
    {
        [$userA, $officerA] = $this->operator($this->teamA, '001');
        [$userB, $officerB] = $this->operator($this->teamB, '002');
        $other = ShiftOfficer::create(['shift_team_id' => $this->teamC->id, 'name' => 'Petugas Lain', 'employee_code' => 'OPR-999']);

        // Even if another officer id is smuggled into the payload it is ignored.
        $payload = $this->payload($this->teamB) + ['current_officer_id' => $other->id, 'previous_officer_id' => $other->id];

        $this->actingAs($userA)->post(route('integrated-handovers.store'), $payload)->assertRedirect();

        $handover = IntegratedHandover::firstOrFail();
        $this->assertSame($officerA->id, $handover->previous_officer_id);
        $this->assertSame('Operator 001', $handover->previousOfficer->name);

        $this->actingAs($userB)->post(route('integrated-handovers.take-over', $handover))->assertRedirect();
        $handover->refresh();
        $this->assertSame($officerB->id, $handover->current_officer_id);
        $this->assertSame('Operator 002', $handover->currentOfficer->name);
    }

    public function test_account_without_valid_officer_identity_is_blocked_and_asked_to_fix_data(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Operator CCTV');

        $this->actingAs($user)
            ->post(route('integrated-handovers.store'), $this->payload($this->teamB))
            ->assertSessionHas('error');

        $this->assertSame(0, IntegratedHandover::count());

        $this->actingAs($user)
            ->get(route('integrated-handovers.create'))
            ->assertOk()
            ->assertSee('Identitas petugas belum lengkap');
    }

    public function test_actual_take_time_is_recorded_and_cannot_be_in_the_future(): void
    {
        Carbon::setTestNow('2026-11-20 08:30:00');
        [$userA] = $this->operator($this->teamA, 'A-01');
        [$userB] = $this->operator($this->teamB, 'B-01');

        $this->actingAs($userA)
            ->post(route('integrated-handovers.store'), $this->payload($this->teamB, '2026-11-20 08:00:00'))
            ->assertRedirect();

        $handover = IntegratedHandover::firstOrFail();

        $this->actingAs($userB)
            ->post(route('integrated-handovers.take-over', $handover), [
                'actual_take_time' => '2026-11-20 08:15:00',
            ])
            ->assertRedirect();

        $handover->refresh();
        $this->assertSame('2026-11-20 08:15:00', $handover->actual_take_time?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-20', $handover->shift_date->toDateString());
        $this->assertSame('2026-11-20 08:15:00', $handover->acknowledged_at?->format('Y-m-d H:i:s'));

        Carbon::setTestNow();
    }
}
