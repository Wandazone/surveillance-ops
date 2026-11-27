<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DevelopmentAdministratorSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production') || ! config('foundation.seed_admin.enabled')) {
            return;
        }

        $email = config('foundation.seed_admin.email');
        $password = config('foundation.seed_admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('Development administrator skipped: email and password are required.');

            return;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => config('foundation.seed_admin.name'),
                'password' => $password,
                'is_active' => true,
            ],
        );

        $user->syncRoles('Administrator');
    }
}
