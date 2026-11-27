<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DevelopmentTechnicianSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DevelopmentTechnicianSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        config([
            'foundation.seed_technicians.enabled' => true,
            'foundation.seed_technicians.password' => 'dev-technician-password',
            'foundation.seed_technicians.email_domain' => 'srv-ops.test',
        ]);
    }

    public function test_disabled_by_default_in_tests(): void
    {
        config(['foundation.seed_technicians.enabled' => false]);
        $this->seed(DevelopmentTechnicianSeeder::class);
        $this->assertSame(0, User::where('email', 'like', 'technician.%@srv-ops.test')->count());
    }

    public function test_seeds_technician_accounts_with_technician_role(): void
    {
        $this->seed(DevelopmentTechnicianSeeder::class);

        foreach (['a', 'b'] as $letter) {
            $user = User::where('email', "technician.{$letter}@srv-ops.test")->firstOrFail();
            $this->assertTrue($user->hasRole('Technician'));
            $this->assertTrue($user->is_active);
            $this->assertTrue(Hash::check('dev-technician-password', $user->password));
            $this->assertFalse($user->hasPermissionTo('kanban.view'));
            $this->assertTrue($user->hasPermissionTo('work-orders.execute'));
            $this->assertFalse($user->hasPermissionTo('users.manage'));
        }
    }

    public function test_technician_can_login(): void
    {
        $this->seed(DevelopmentTechnicianSeeder::class);

        $technician = User::where('email', 'technician.a@srv-ops.test')->firstOrFail();

        $this->post(route('login.store'), [
            'email' => 'technician.a@srv-ops.test',
            'password' => 'dev-technician-password',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($technician);
    }
}
