<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_cannot_access_authenticated_area(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_active_authenticated_user_with_permission_can_access_authenticated_area(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Warehouse');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Foundation phase');
    }

    public function test_active_user_can_login_and_logout(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Warehouse');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_is_logged_out_if_deactivated_during_a_session(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_application_shell_and_login_enforce_srv_operation_design_system(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('SRV Operation')
            ->assertSee('data-theme-toggle', false)
            ->assertDontSee('StockCore');

        $user = User::factory()->create();
        $user->assignRole('Supervisor');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('SRV Operation')
            ->assertSee('data-theme-toggle', false)
            ->assertSee('data-sidebar-collapse', false)
            ->assertDontSee('StockCore')
            ->assertDontSee('Enterprise System');
    }
}
