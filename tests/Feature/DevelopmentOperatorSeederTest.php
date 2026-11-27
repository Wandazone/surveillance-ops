<?php

namespace Tests\Feature;

use App\Enums\ShiftHandoverStatus;
use App\Models\ShiftHandover;
use App\Models\ShiftOfficer;
use App\Models\ShiftSchedule;
use App\Models\ShiftTeam;
use App\Models\User;
use Database\Seeders\DevelopmentOperatorSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DevelopmentOperatorSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftSeeder::class);
        config([
            'foundation.seed_operators.enabled' => true,
            'foundation.seed_operators.password' => 'dev-operator-password',
            'foundation.seed_operators.email_domain' => 'srv-ops.test',
        ]);
    }

    public function test_disabled_by_default_in_tests(): void
    {
        config(['foundation.seed_operators.enabled' => false]);
        $this->seed(DevelopmentOperatorSeeder::class);
        $this->assertSame(0, User::where('email', 'like', '%@srv-ops.test')->count());
    }

    public function test_seeds_one_operator_account_per_team_linked_to_officer_master(): void
    {
        $this->seed(DevelopmentOperatorSeeder::class);

        foreach (['a', 'b', 'c', 'd'] as $letter) {
            $user = User::where('email', "operator.{$letter}@srv-ops.test")->firstOrFail();
            $this->assertTrue($user->hasRole('Operator CCTV'));
            $this->assertTrue($user->is_active);
            $this->assertTrue(Hash::check('dev-operator-password', $user->password));

            $officer = ShiftOfficer::where('user_id', $user->id)->firstOrFail();
            $this->assertSame('DEV-OPR-'.strtoupper($letter), $officer->employee_code);
        }

        $this->assertSame(4, ShiftOfficer::whereNotNull('user_id')->count());
    }

    public function test_roster_rotates_teams_in_handover_order(): void
    {
        $this->seed(DevelopmentOperatorSeeder::class);

        $schedules = ShiftSchedule::with('team')->orderBy('scheduled_take_time')->get();
        $this->assertSame(4, $schedules->count());

        // Team A -> B -> C -> D, then A again on the next day.
        $teamCodes = $schedules->map(fn (ShiftSchedule $schedule) => $schedule->team->code)->values();
        $this->assertSame(['TEAM_A', 'TEAM_B', 'TEAM_C', 'TEAM_D'], $teamCodes->all());
    }

    public function test_operator_can_login_and_form_resolves_officer_and_next_roster_slot(): void
    {
        $this->seed(DevelopmentOperatorSeeder::class);

        $operator = User::where('email', 'operator.a@srv-ops.test')->firstOrFail();

        $this->post(route('login.store'), [
            'email' => 'operator.a@srv-ops.test',
            'password' => 'dev-operator-password',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($operator);

        $response = $this->actingAs($operator)->get(route('handovers.create'));
        $response->assertOk();

        $officer = ShiftOfficer::where('user_id', $operator->id)->firstOrFail();
        $nextSchedule = ShiftSchedule::with('team')
            ->where('scheduled_take_time', '>', ShiftSchedule::where('shift_officer_id', $officer->id)->value('scheduled_take_time'))
            ->orderBy('scheduled_take_time')
            ->firstOrFail();

        // The prepare form marks the operator's identity and pre-targets the
        // next roster slot (Team A hands over to Team B).
        $response->assertSee($officer->name);
        $response->assertSee('value="'.$nextSchedule->shift_officer_id.'"', false);
        $this->assertSame('TEAM_B', $nextSchedule->team->code);
    }

    public function test_accepting_operator_inherits_officer_and_team_identity(): void
    {
        $this->seed(DevelopmentOperatorSeeder::class);

        $outgoing = User::where('email', 'operator.a@srv-ops.test')->firstOrFail();
        $incoming = User::where('email', 'operator.b@srv-ops.test')->firstOrFail();
        $outgoingOfficer = ShiftOfficer::where('user_id', $outgoing->id)->firstOrFail();
        $incomingOfficer = ShiftOfficer::where('user_id', $incoming->id)->firstOrFail();
        $teamA = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();
        $teamB = ShiftTeam::where('code', 'TEAM_B')->firstOrFail();

        $this->actingAs($outgoing)->post(route('handovers.store'), [
            'shift_date' => now()->toDateString(),
            'from_shift_id' => 1,
            'to_shift_id' => 1,
            'outgoing_officer_id' => $outgoingOfficer->id,
            'incoming_officer_id' => $incomingOfficer->id,
            'notes' => 'Handover dev scenario.',
        ])->assertRedirect();

        $handover = ShiftHandover::latest('id')->firstOrFail();
        $this->assertSame($outgoingOfficer->id, $handover->outgoing_officer_id);
        $this->assertSame($teamA->id, $handover->outgoing_team_id);
        $this->assertSame($incomingOfficer->id, $handover->incoming_officer_id);
        $this->assertSame($teamB->id, $handover->incoming_team_id);

        $this->actingAs($outgoing)->post(route('handovers.submit', $handover))->assertRedirect();

        $this->actingAs($incoming)->post(route('handovers.accept', $handover))->assertRedirect();
        $handover->refresh();
        $this->assertSame($incoming->id, $handover->incoming_operator_id);
        $this->assertSame(ShiftHandoverStatus::ACCEPTED, $handover->status);
    }
}
