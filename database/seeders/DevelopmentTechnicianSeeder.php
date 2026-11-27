<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local/testing only: Technician accounts for CM field execution.
 * Credentials come from the environment; nothing is hard-coded.
 */
class DevelopmentTechnicianSeeder extends Seeder
{
    /** @var array<string, string> */
    private const TECHNICIANS = [
        'a' => 'Teknisi A',
        'b' => 'Teknisi B',
    ];

    public function run(): void
    {
        if (app()->environment('production') || ! config('foundation.seed_technicians.enabled')) {
            return;
        }

        $password = config('foundation.seed_technicians.password');
        $domain = config('foundation.seed_technicians.email_domain');

        if (blank($password) || blank($domain)) {
            $this->command?->warn('Development technicians skipped: DEVELOPMENT_TECHNICIAN_PASSWORD is required.');

            return;
        }

        foreach (self::TECHNICIANS as $letter => $name) {
            $user = User::query()->updateOrCreate(
                ['email' => "technician.{$letter}@{$domain}"],
                ['name' => $name, 'password' => $password, 'is_active' => true],
            );
            $user->syncRoles('Technician');
        }
    }
}
