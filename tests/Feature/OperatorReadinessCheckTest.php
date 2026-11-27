<?php

namespace Tests\Feature;

use App\Enums\ReadinessCheckItem;
use App\Enums\ReadinessItemStatus;
use App\Enums\ReadinessVerificationStatus;
use App\Enums\ShiftHandoverStatus;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Models\Location;
use App\Models\OperatorReadinessCheck;
use App\Models\Shift;
use App\Models\ShiftHandover;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\OperatorReadinessService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatorReadinessCheckTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $operator2;

    protected User $supervisor;

    protected User $engineer;

    protected User $technician;

    protected Shift $shift;

    protected Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftSeeder::class);

        $this->operator = User::factory()->create(['name' => 'Operator CCTV User']);
        $this->operator->assignRole('Operator CCTV');

        $this->operator2 = User::factory()->create(['name' => 'Next Operator CCTV User']);
        $this->operator2->assignRole('Operator CCTV');

        $this->supervisor = User::factory()->create(['name' => 'Supervisor User']);
        $this->supervisor->assignRole('Supervisor');

        $this->engineer = User::factory()->create(['name' => 'SRV Engineer User']);
        $this->engineer->assignRole('SRV Engineer');

        $this->technician = User::factory()->create(['name' => 'Technician User']);
        $this->technician->assignRole('Technician');

        $this->shift = Shift::first();
        $this->location = Location::firstOrCreate(
            ['code' => 'CR-01'],
            ['name' => 'Main Control Room', 'is_active' => true]
        );
    }

    public function test_operator_can_view_readiness_checks_index_and_create_form(): void
    {
        $response = $this->actingAs($this->operator)
            ->get(route('readiness-checks.index'));

        $response->assertOk()
            ->assertViewIs('readiness.index')
            ->assertSee('Operator Device &amp; System Readiness', false);

        $createResponse = $this->actingAs($this->operator)
            ->get(route('readiness-checks.create'));

        $createResponse->assertOk()
            ->assertViewIs('readiness.create')
            ->assertSee('Suhu Monitoring Ruangan')
            ->assertSee('Perangkat Radio Komunikasi')
            ->assertSee('Monitor / Video Wall')
            ->assertSee('View Camera CCTV');
    }

    public function test_unauthenticated_or_unauthorized_user_cannot_access_readiness_checks(): void
    {
        $this->get(route('readiness-checks.index'))
            ->assertRedirect(route('login'));

        $userWithoutRole = User::factory()->create();
        $this->actingAs($userWithoutRole)
            ->get(route('readiness-checks.index'))
            ->assertForbidden();

        $this->actingAs($userWithoutRole)
            ->get(route('readiness-checks.create'))
            ->assertForbidden();
    }

    public function test_submitting_all_normal_results_does_not_create_technician_ticket(): void
    {
        $payload = [
            'shift_id' => $this->shift->id,
            'shift_date' => now()->format('Y-m-d'),
            'location_id' => $this->location->id,
            'notes' => 'All systems functional and green at shift start.',
            'items' => [
                'room_temperature' => ['status' => ReadinessItemStatus::NORMAL->value],
                'radio_devices' => ['status' => ReadinessItemStatus::NORMAL->value],
                'monitors' => ['status' => ReadinessItemStatus::NORMAL->value],
                'camera_views' => ['status' => ReadinessItemStatus::NORMAL->value],
            ],
        ];

        $response = $this->actingAs($this->operator)
            ->post(route('readiness-checks.store'), $payload);

        $check = OperatorReadinessCheck::first();
        $this->assertNotNull($check);
        $response->assertRedirect(route('readiness-checks.show', $check));

        $this->assertDatabaseCount('operator_readiness_checks', 1);
        $this->assertDatabaseCount('operator_readiness_items', 4);
        $this->assertSame(4, $check->items()->where('status', ReadinessItemStatus::NORMAL)->count());

        // Normal check must NOT create any Work Orders
        $this->assertDatabaseCount('work_orders', 0);
    }

    public function test_submitting_problem_or_unable_to_check_requires_issue_details_and_action_taken(): void
    {
        $invalidPayload = [
            'shift_id' => $this->shift->id,
            'shift_date' => now()->format('Y-m-d'),
            'items' => [
                'room_temperature' => ['status' => ReadinessItemStatus::PROBLEM->value], // missing issue_details & action_taken
                'radio_devices' => ['status' => ReadinessItemStatus::UNABLE_TO_CHECK->value], // missing issue_details & action_taken
                'monitors' => ['status' => ReadinessItemStatus::NORMAL->value],
                'camera_views' => ['status' => ReadinessItemStatus::NORMAL->value],
            ],
        ];

        $response = $this->actingAs($this->operator)
            ->post(route('readiness-checks.store'), $invalidPayload);

        $response->assertSessionHasErrors([
            'items.room_temperature.issue_details',
            'items.room_temperature.action_taken',
            'items.radio_devices.issue_details',
            'items.radio_devices.action_taken',
        ]);

        $this->assertDatabaseCount('operator_readiness_checks', 0);
        $this->assertDatabaseCount('work_orders', 0);
    }

    public function test_submitting_problem_creates_cm_work_order_in_submitted_status_with_audit_trail(): void
    {
        $payload = [
            'shift_id' => $this->shift->id,
            'shift_date' => now()->format('Y-m-d'),
            'location_id' => $this->location->id,
            'notes' => 'Room AC failing, room temp critical.',
            'items' => [
                'room_temperature' => [
                    'status' => ReadinessItemStatus::PROBLEM->value,
                    'issue_details' => 'Suhu monitoring ruangan 29C, AC 1 unit mati kompresor.',
                    'action_taken' => 'Buka pintu ventilasi dan lapor teknisi duty.',
                ],
                'radio_devices' => ['status' => ReadinessItemStatus::NORMAL->value],
                'monitors' => ['status' => ReadinessItemStatus::NORMAL->value],
                'camera_views' => ['status' => ReadinessItemStatus::NORMAL->value],
            ],
        ];

        $response = $this->actingAs($this->operator)
            ->post(route('readiness-checks.store'), $payload);

        $check = OperatorReadinessCheck::first();
        $this->assertNotNull($check);
        $response->assertRedirect(route('readiness-checks.show', $check));

        // 1 CM Work Order should be created
        $this->assertDatabaseCount('work_orders', 1);
        $workOrder = WorkOrder::first();

        $this->assertSame('CM', $workOrder->type);
        $this->assertSame(WorkOrderStatus::SUBMITTED, $workOrder->status);
        $this->assertSame(WorkOrderPriority::HIGH, $workOrder->priority);
        $this->assertSame($this->location->id, $workOrder->location_id);
        $this->assertSame($this->operator->id, $workOrder->created_by);
        $this->assertStringContainsString('Suhu Monitoring Ruangan', $workOrder->title);

        // Item linkage
        $tempItem = $check->items()->where('item_key', ReadinessCheckItem::ROOM_TEMPERATURE)->first();
        $this->assertNotNull($tempItem);
        $this->assertSame($workOrder->id, $tempItem->work_order_id);
        $this->assertSame(ReadinessVerificationStatus::PENDING, $tempItem->verification_status);

        // Audit history event created
        $this->assertDatabaseHas('work_order_events', [
            'work_order_id' => $workOrder->id,
            'actor_id' => $this->operator->id,
            'event_type' => 'created_from_readiness_check',
        ]);
    }

    public function test_repeated_form_submission_does_not_create_duplicate_work_order_and_links_to_existing(): void
    {
        // 1st shift check creates the CM ticket
        $firstPayload = [
            'shift_id' => $this->shift->id,
            'shift_date' => now()->format('Y-m-d'),
            'location_id' => $this->location->id,
            'items' => [
                'camera_views' => [
                    'status' => ReadinessItemStatus::PROBLEM->value,
                    'issue_details' => 'Matrix Camera View 04 blackout.',
                    'action_taken' => 'Restart client monitor, feed tetap hilang.',
                ],
                'room_temperature' => ['status' => ReadinessItemStatus::NORMAL->value],
                'radio_devices' => ['status' => ReadinessItemStatus::NORMAL->value],
                'monitors' => ['status' => ReadinessItemStatus::NORMAL->value],
            ],
        ];

        $this->actingAs($this->operator)
            ->post(route('readiness-checks.store'), $firstPayload);

        $this->assertDatabaseCount('work_orders', 1);
        $originalWorkOrder = WorkOrder::first();

        // 2nd shift check runs next shift while the ticket is still unresolved (status = submitted)
        $secondPayload = [
            'shift_id' => $this->shift->id,
            'shift_date' => now()->addDay()->format('Y-m-d'),
            'location_id' => $this->location->id,
            'items' => [
                'camera_views' => [
                    'status' => ReadinessItemStatus::PROBLEM->value,
                    'issue_details' => 'Matrix Camera View 04 masih blackout sejak shift sebelumnya.',
                    'action_taken' => 'Koordinasi dengan tim teknisi shift 2.',
                ],
                'room_temperature' => ['status' => ReadinessItemStatus::NORMAL->value],
                'radio_devices' => ['status' => ReadinessItemStatus::NORMAL->value],
                'monitors' => ['status' => ReadinessItemStatus::NORMAL->value],
            ],
        ];

        $this->actingAs($this->operator2)
            ->post(route('readiness-checks.store'), $secondPayload);

        // MUST NOT create duplicate ticket!
        $this->assertDatabaseCount('work_orders', 1);
        $this->assertDatabaseCount('operator_readiness_checks', 2);

        $secondCheck = OperatorReadinessCheck::latest('id')->first();
        $secondCamItem = $secondCheck->items()->where('item_key', ReadinessCheckItem::CAMERA_VIEWS)->first();

        // Second check item is linked to the existing Work Order
        $this->assertSame($originalWorkOrder->id, $secondCamItem->work_order_id);

        // Audit trail reflects de-duplication linking
        $this->assertDatabaseHas('work_order_events', [
            'work_order_id' => $originalWorkOrder->id,
            'actor_id' => $this->operator2->id,
            'event_type' => 'readiness_check_linked',
        ]);
    }

    public function test_unresolved_readiness_tickets_appear_in_active_issues_and_shift_handover(): void
    {
        $payload = [
            'shift_id' => $this->shift->id,
            'shift_date' => now()->format('Y-m-d'),
            'location_id' => $this->location->id,
            'items' => [
                'radio_devices' => [
                    'status' => ReadinessItemStatus::PROBLEM->value,
                    'issue_details' => 'Radio HT channel 2 kresek/mati total.',
                    'action_taken' => 'Ganti baterai cadangan, tetap mati.',
                ],
                'room_temperature' => ['status' => ReadinessItemStatus::NORMAL->value],
                'monitors' => ['status' => ReadinessItemStatus::NORMAL->value],
                'camera_views' => ['status' => ReadinessItemStatus::NORMAL->value],
            ],
        ];

        $this->actingAs($this->operator)
            ->post(route('readiness-checks.store'), $payload);

        $service = app(OperatorReadinessService::class);
        $activeIssues = $service->getActiveIssues();
        $this->assertCount(1, $activeIssues);
        $this->assertSame(ReadinessCheckItem::RADIO_DEVICES, $activeIssues->first()->item_key);

        // Check Handover Create view renders the active readiness issue
        $response = $this->actingAs($this->operator)
            ->get(route('handovers.create'));

        $response->assertOk()
            ->assertSee('Unresolved Equipment Issues')
            ->assertSee('Radio HT channel 2 kresek/mati total');

        // Check Handover Show view renders the active readiness issue
        $handover = ShiftHandover::create([
            'handover_number' => 'HO-TEST-001',
            'shift_date' => now()->format('Y-m-d'),
            'from_shift_id' => $this->shift->id,
            'to_shift_id' => $this->shift->id,
            'outgoing_operator_id' => $this->operator->id,
            'status' => ShiftHandoverStatus::SUBMITTED,
            'submitted_at' => now(),
            'checklist' => ['cctv_live_feeds_verified' => true],
        ]);

        $showResponse = $this->actingAs($this->operator2)
            ->get(route('handovers.show', $handover));

        $showResponse->assertOk()
            ->assertSee('Unresolved Equipment Readiness Issues & Technician Tickets', false)
            ->assertSee('Radio HT channel 2 kresek/mati total');
    }

    public function test_operator_cannot_verify_item_ready_before_technician_completes_work_order(): void
    {
        $payload = [
            'shift_id' => $this->shift->id,
            'shift_date' => now()->format('Y-m-d'),
            'location_id' => $this->location->id,
            'items' => [
                'monitors' => [
                    'status' => ReadinessItemStatus::PROBLEM->value,
                    'issue_details' => 'Monitor 2 flicker.',
                    'action_taken' => 'Ganti kabel HDMI.',
                ],
                'room_temperature' => ['status' => ReadinessItemStatus::NORMAL->value],
                'radio_devices' => ['status' => ReadinessItemStatus::NORMAL->value],
                'camera_views' => ['status' => ReadinessItemStatus::NORMAL->value],
            ],
        ];

        $this->actingAs($this->operator)
            ->post(route('readiness-checks.store'), $payload);

        $check = OperatorReadinessCheck::first();
        $item = $check->items()->where('item_key', ReadinessCheckItem::MONITORS)->first();
        $this->assertSame(ReadinessVerificationStatus::PENDING, $item->verification_status);

        // Attempt verify while WorkOrder is in 'submitted'
        $response = $this->actingAs($this->operator)
            ->post(route('readiness-checks.verify', $item), [
                'verification_notes' => 'Mencoba verifikasi sebelum selesai.',
            ]);

        $response->assertSessionHasErrors(['verification']);
        $item->refresh();
        $this->assertSame(ReadinessVerificationStatus::PENDING, $item->verification_status);
        $this->assertNull($item->verified_at);
    }

    public function test_operator_can_verify_item_ready_after_technician_completes_work_order(): void
    {
        $payload = [
            'shift_id' => $this->shift->id,
            'shift_date' => now()->format('Y-m-d'),
            'location_id' => $this->location->id,
            'items' => [
                'monitors' => [
                    'status' => ReadinessItemStatus::PROBLEM->value,
                    'issue_details' => 'Monitor 2 flicker.',
                    'action_taken' => 'Ganti kabel HDMI.',
                ],
                'room_temperature' => ['status' => ReadinessItemStatus::NORMAL->value],
                'radio_devices' => ['status' => ReadinessItemStatus::NORMAL->value],
                'camera_views' => ['status' => ReadinessItemStatus::NORMAL->value],
            ],
        ];

        $this->actingAs($this->operator)
            ->post(route('readiness-checks.store'), $payload);

        $check = OperatorReadinessCheck::first();
        $item = $check->items()->where('item_key', ReadinessCheckItem::MONITORS)->first();
        $workOrder = $item->workOrder;

        // Technician/SPV completes the work order
        $workOrder->update(['status' => WorkOrderStatus::COMPLETED]);

        // Operator verifies device ready
        $response = $this->actingAs($this->operator)
            ->post(route('readiness-checks.verify', $item), [
                'verification_notes' => 'Monitor 2 sudah normal kembali dan tidak berkedip.',
            ]);

        $response->assertRedirect();
        $item->refresh();

        $this->assertSame(ReadinessVerificationStatus::VERIFIED, $item->verification_status);
        $this->assertSame($this->operator->id, $item->verified_by);
        $this->assertNotNull($item->verified_at);
        $this->assertSame('Monitor 2 sudah normal kembali dan tidak berkedip.', $item->verification_notes);

        // Audit trail on work order
        $this->assertDatabaseHas('work_order_events', [
            'work_order_id' => $workOrder->id,
            'actor_id' => $this->operator->id,
            'event_type' => 'readiness_verified',
        ]);
    }

    public function test_operator_cctv_cannot_access_kanban_board_backend_check(): void
    {
        // Strict requirement: Kanban board remains accessible ONLY to Supervisor and SRV Engineer.
        $this->actingAs($this->operator)
            ->get(route('kanban'))
            ->assertForbidden();

        $this->actingAs($this->operator2)
            ->get(route('kanban'))
            ->assertForbidden();

        $this->actingAs($this->supervisor)
            ->get(route('kanban'))
            ->assertOk();

        $this->actingAs($this->engineer)
            ->get(route('kanban'))
            ->assertOk();
    }
}
