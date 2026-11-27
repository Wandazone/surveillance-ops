<?php

namespace Tests\Feature;

use App\Enums\HandoverCorrectionAction;
use App\Enums\OperationalReadinessItem;
use App\Models\IntegratedHandover;
use App\Models\ShiftOfficer;
use App\Models\ShiftTeam;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftTeamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Supervision of the HandOver Shift: cross-team log visibility,
 * audited correction, refused destructive deletion, and duplicate prevention.
 */
class HandoverGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private ShiftTeam $teamA;

    private ShiftTeam $teamB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftTeamSeeder::class);
        $this->teamA = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();
        $this->teamB = ShiftTeam::where('code', 'TEAM_B')->firstOrFail();
    }

    /** @return array{0: User, 1: ShiftOfficer} */
    private function operator(ShiftTeam $team, string $code): array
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

    private function supervisor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Supervisor');

        return $user;
    }

    /** @return array<string, mixed> */
    private function payload(ShiftTeam $targetTeam): array
    {
        return [
            'team_id' => $targetTeam->id,
            'readiness' => collect(OperationalReadinessItem::cases())
                ->mapWithKeys(fn (OperationalReadinessItem $item) => [$item->value => ['status' => 'ready', 'notes' => null]])
                ->all(),
            'operational_notes' => 'Serah terima normal.',
        ];
    }

    private function createAndAcceptHandover(User $outgoingUser, ShiftTeam $targetTeam, User $incomingUser): IntegratedHandover
    {
        $this->actingAs($outgoingUser)
            ->post(route('integrated-handovers.store'), $this->payload($targetTeam))
            ->assertRedirect();

        $handover = IntegratedHandover::latest('id')->firstOrFail();

        $this->actingAs($incomingUser)
            ->post(route('integrated-handovers.take-over', $handover), [
                'receiver_notes' => 'Diterima dengan baik.',
            ])
            ->assertRedirect();

        return $handover->fresh();
    }

    public function test_supervisor_can_see_handovers_across_teams_and_filter_by_team(): void
    {
        [$operatorA] = $this->operator($this->teamA, 'A-01');
        [$operatorB] = $this->operator($this->teamB, 'B-01');

        // Team A hands over to Team B (accepted by Operator B)
        $this->createAndAcceptHandover($operatorA, $this->teamB, $operatorB);
        // Team B hands over to Team A (accepted by Operator A)
        $this->createAndAcceptHandover($operatorB, $this->teamA, $operatorA);

        $supervisor = $this->supervisor();

        $this->actingAs($supervisor)
            ->get(route('integrated-handovers.index'))
            ->assertOk()
            ->assertSee('Operator A-01')
            ->assertSee('Operator B-01');

        $this->actingAs($supervisor)
            ->get(route('integrated-handovers.index', ['team_id' => $this->teamB->id]))
            ->assertOk()
            ->assertSee('Operator B-01');

        $this->assertSame(1, IntegratedHandover::query()->where('current_team_id', $this->teamB->id)->count());
        $this->assertSame(1, IntegratedHandover::query()->where('current_team_id', $this->teamA->id)->count());
    }

    public function test_duplicate_pending_handover_or_self_handover_for_same_team_is_rejected(): void
    {
        [$operatorA] = $this->operator($this->teamA, 'A-01');
        [$operatorA2] = $this->operator($this->teamA, 'A-02');

        // Cannot hand over to own team
        $this->actingAs($operatorA)
            ->post(route('integrated-handovers.store'), $this->payload($this->teamA))
            ->assertSessionHas('error');

        // Team A creates handover to Team B
        $this->actingAs($operatorA)
            ->post(route('integrated-handovers.store'), $this->payload($this->teamB))
            ->assertRedirect();

        // Another operator from Team A cannot create a second pending handover while the first is awaiting acceptance
        $this->actingAs($operatorA2)
            ->post(route('integrated-handovers.store'), $this->payload($this->teamB))
            ->assertSessionHas('error');

        // Nor can operatorA2 accept Team A's own handover
        $handover = IntegratedHandover::firstOrFail();
        $this->actingAs($operatorA2)
            ->post(route('integrated-handovers.take-over', $handover))
            ->assertSessionHas('error');

        $this->assertSame(1, IntegratedHandover::count());
        $this->assertSame($operatorA->id, $handover->fresh()->previousOfficer->user_id);
    }

    public function test_supervisor_correction_is_audited_and_record_identity_is_preserved(): void
    {
        [$operatorA] = $this->operator($this->teamA, 'A-01');
        [$operatorB] = $this->operator($this->teamB, 'B-01');

        $handover = $this->createAndAcceptHandover($operatorA, $this->teamB, $operatorB);
        $number = $handover->handover_number;
        $supervisor = $this->supervisor();

        $this->actingAs($supervisor)
            ->patch(route('integrated-handovers.correct', $handover), [
                'operational_notes' => 'Koreksi: radio cadangan selesai diverifikasi.',
                'reason' => 'Koreksi catatan radio berdasarkan log pemeriksaan.',
            ])
            ->assertRedirect();

        $handover->refresh();
        $this->assertSame($number, $handover->handover_number);
        $this->assertSame('Koreksi: radio cadangan selesai diverifikasi.', $handover->operational_notes);
        $this->assertDatabaseHas('handover_corrections', [
            'integrated_handover_id' => $handover->id,
            'action' => HandoverCorrectionAction::CORRECTED->value,
            'actor_id' => $supervisor->id,
        ]);
    }

    public function test_operational_handover_cannot_be_deleted_but_can_be_cancelled_with_audit(): void
    {
        [$operatorA] = $this->operator($this->teamA, 'A-01');
        [$operatorB] = $this->operator($this->teamB, 'B-01');

        $handover = $this->createAndAcceptHandover($operatorA, $this->teamB, $operatorB);
        $supervisor = $this->supervisor();

        $this->actingAs($supervisor)
            ->delete(route('integrated-handovers.destroy', $handover), ['reason' => 'Tidak boleh menghapus histori operasional.'])
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('integrated_handovers', ['id' => $handover->id]);

        $this->actingAs($supervisor)
            ->post(route('integrated-handovers.cancel', $handover), ['reason' => 'Record dibatalkan karena koreksi transaksi lapangan.'])
            ->assertRedirect();

        $this->assertDatabaseHas('handover_corrections', [
            'integrated_handover_id' => $handover->id,
            'action' => HandoverCorrectionAction::CANCELLED->value,
        ]);
        $this->assertNull($handover->fresh()->active_team_id);
    }
}
