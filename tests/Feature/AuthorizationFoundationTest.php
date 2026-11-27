<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AuthorizationFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_permission_middleware_denies_user_without_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_role_grants_permission_based_access(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Viewer / Management');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_administrator_receives_every_administrative_permission_including_kanban(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Administrator');

        $permissions = Permission::pluck('name');

        $this->assertNotEmpty($permissions);
        foreach ($permissions as $permission) {
            $this->assertTrue($user->hasPermissionTo($permission));
        }

        $this->assertTrue($user->hasPermissionTo('kanban.view'));
    }

    public function test_user_policy_uses_manage_users_permission(): void
    {
        $administrator = User::factory()->create();
        $administrator->assignRole('Administrator');
        $target = User::factory()->create();

        $this->assertTrue($administrator->can('update', $target));
        $this->assertFalse($target->can('update', $administrator));
    }
}
