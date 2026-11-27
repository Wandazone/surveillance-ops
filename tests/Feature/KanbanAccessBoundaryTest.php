<?php

namespace Tests\Feature;

use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KanbanAccessBoundaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login_when_accessing_kanban(): void
    {
        $this->get(route('kanban'))->assertRedirect(route('login'));
        $this->getJson(route('kanban.work-orders'))->assertUnauthorized();
    }

    public function test_inactive_user_is_redirected_to_login_and_cannot_access_kanban(): void
    {
        $supervisor = User::factory()->inactive()->create();
        $supervisor->assignRole('Supervisor');

        $this->actingAs($supervisor)
            ->get(route('kanban'))
            ->assertRedirect(route('login'));
    }

    public function test_supervisor_can_access_kanban_web_and_data_endpoint(): void
    {
        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $this->actingAs($supervisor)
            ->get(route('kanban'))
            ->assertOk()
            ->assertSee('Kanban Work Order');

        $this->actingAs($supervisor)
            ->getJson(route('kanban.work-orders'))
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'columns' => [
                        'draft',
                        'submitted',
                        'assigned',
                        'in_progress',
                        'pending_approval',
                        'completed',
                        'closed',
                    ],
                ],
            ]);
    }

    public function test_srv_engineer_can_access_kanban_web_and_data_endpoint(): void
    {
        $engineer = User::factory()->create();
        $engineer->assignRole('SRV Engineer');

        $this->actingAs($engineer)
            ->get(route('kanban'))
            ->assertOk()
            ->assertSee('Kanban Work Order');

        $this->actingAs($engineer)
            ->getJson(route('kanban.work-orders'))
            ->assertOk()
            ->assertJsonPath('data.columns.in_progress.title', 'In Progress');
    }

    public function test_legacy_engineer_alias_can_access_kanban(): void
    {
        $engineer = User::factory()->create();
        $engineer->assignRole('Engineer');

        $this->actingAs($engineer)
            ->get(route('kanban'))
            ->assertOk();
    }

    public function test_technician_is_strictly_forbidden_from_kanban_web_data_and_transition_endpoints(): void
    {
        $technician = User::factory()->create();
        $technician->assignRole('Technician');

        $workOrder = WorkOrder::create([
            'wo_number' => 'WO-CM-20261030-001',
            'title' => 'Camera feed check',
            'description' => 'Test work order for Kanban boundary',
            'type' => 'cm',
            'priority' => 'medium',
            'status' => WorkOrderStatus::ASSIGNED,
            'created_by' => $technician->id,
            'assigned_to' => $technician->id,
        ]);

        $this->actingAs($technician)
            ->get(route('kanban'))
            ->assertForbidden();

        $this->actingAs($technician)
            ->getJson(route('kanban.work-orders'))
            ->assertForbidden();

        $this->actingAs($technician)
            ->postJson(route('kanban.transition', $workOrder), [
                'status' => WorkOrderStatus::IN_PROGRESS->value,
            ])
            ->assertForbidden();
    }

    public function test_admin_alias_can_access_kanban_as_full_admin(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->actingAs($admin)
            ->get(route('kanban'))
            ->assertOk()
            ->assertSee('Kanban Work Order');

        $this->actingAs($admin)
            ->getJson(route('kanban.work-orders'))
            ->assertOk();
    }

    public function test_operator_cctv_is_strictly_forbidden_from_kanban(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $this->actingAs($operator)
            ->get(route('kanban'))
            ->assertForbidden();

        $this->actingAs($operator)
            ->getJson(route('kanban.work-orders'))
            ->assertForbidden();
    }

    public function test_legacy_operator_alias_is_strictly_forbidden_from_kanban(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator');

        $this->actingAs($operator)
            ->get(route('kanban'))
            ->assertForbidden();

        $this->actingAs($operator)
            ->getJson(route('kanban.work-orders'))
            ->assertForbidden();
    }

    public function test_authenticated_user_without_roles_is_forbidden_from_kanban(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('kanban'))
            ->assertForbidden();

        $this->actingAs($user)
            ->getJson(route('kanban.work-orders'))
            ->assertForbidden();
    }

    public function test_kanban_navigation_link_is_only_visible_to_authorized_roles(): void
    {
        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $srvEngineer = User::factory()->create();
        $srvEngineer->assignRole('SRV Engineer');

        $technician = User::factory()->create();
        $technician->assignRole('Technician');

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        // Supervisor sees Kanban link
        $this->actingAs($supervisor)
            ->get(route('dashboard'))
            ->assertSee(route('kanban'));

        // SRV Engineer sees Kanban link
        $this->actingAs($srvEngineer)
            ->get(route('dashboard'))
            ->assertSee(route('kanban'));

        // Technician does not see Kanban link
        $this->actingAs($technician)
            ->get(route('dashboard'))
            ->assertDontSee(route('kanban'));

        // Admin (Full Admin alias) sees Kanban link
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertSee(route('kanban'));

        // Operator CCTV does not see Kanban link
        $this->actingAs($operator)
            ->get(route('dashboard'))
            ->assertDontSee(route('kanban'));
    }

    public function test_role_permission_seeder_is_idempotent_and_safe_for_repeated_runs(): void
    {
        // Re-run seeder a second time to ensure idempotency
        $this->seed(RolePermissionSeeder::class);

        $srvEngineer = User::factory()->create();
        $srvEngineer->assignRole('SRV Engineer');

        $this->assertTrue($srvEngineer->hasPermissionTo('kanban.view'));
        $this->assertTrue($srvEngineer->hasPermissionTo('users.manage'));
        $this->assertTrue($srvEngineer->hasPermissionTo('dashboard.view'));

        $technician = User::factory()->create();
        $technician->assignRole('Technician');

        $this->assertFalse($technician->hasPermissionTo('kanban.view'));
        $this->assertTrue($technician->hasPermissionTo('work-orders.execute'));
        $this->assertFalse($technician->hasPermissionTo('users.manage'));

        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $this->assertTrue($operator->hasPermissionTo('shift-handovers.create'));
        $this->assertFalse($operator->hasPermissionTo('kanban.view'));
    }
}
