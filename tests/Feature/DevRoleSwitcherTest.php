<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class DevRoleSwitcherTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create([
            'name' => 'Development Administrator',
            'email' => 'admin@example.test',
            'is_active' => true,
        ]);
        $this->admin->syncRoles('Administrator');

        $this->operator = User::factory()->create([
            'name' => 'Operator Team A',
            'email' => 'operator.a@srv-ops.test',
            'is_active' => true,
        ]);
        $this->operator->syncRoles('Operator CCTV');

        $this->technician = User::factory()->create([
            'name' => 'Teknisi A',
            'email' => 'technician.a@srv-ops.test',
            'is_active' => true,
        ]);
        $this->technician->syncRoles('Technician');
    }

    public function test_guest_can_quick_login_as_admin(): void
    {
        $response = $this->post(route('dev.switch-role', 'admin'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_admin_can_switch_to_operator_and_session_tracks_original_admin(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('dev.switch-user', $this->operator));

        $response->assertSessionHas('dev_original_admin_id', $this->admin->id);
        $this->assertAuthenticatedAs($this->operator);

        // Operator boundary check: Cannot access kanban
        $kanbanResponse = $this->get(route('kanban'));
        $kanbanResponse->assertForbidden();
    }

    public function test_operator_can_switch_to_technician_and_access_technician_routes(): void
    {
        $this->actingAs($this->operator)
            ->withSession(['dev_original_admin_id' => $this->admin->id]);

        $response = $this->post(route('dev.switch-role', 'technician-a'));

        $this->assertAuthenticatedAs($this->technician);

        // Technician can access work orders, but kanban is restricted to Supervisor & SRV Engineer per product baseline
        $woResponse = $this->get(route('work-orders.index'));
        $woResponse->assertOk();
        $this->get(route('kanban'))->assertForbidden();
    }

    public function test_restore_user_returns_session_to_original_admin(): void
    {
        $this->actingAs($this->technician)
            ->withSession(['dev_original_admin_id' => $this->admin->id]);

        $response = $this->post(route('dev.restore-user'));

        $this->assertAuthenticatedAs($this->admin);
        $this->assertFalse(session()->has('dev_original_admin_id'));
    }

    public function test_dev_routes_return_404_when_not_in_dev_environment(): void
    {
        Config::set('app.debug', false);
        $this->app->detectEnvironment(fn () => 'production');

        $this->withoutMiddleware();
        $this->actingAs($this->admin);

        $response = $this->post(route('dev.switch-role', 'operator-a'));
        $response->assertNotFound();
    }
}
