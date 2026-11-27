<?php

namespace Database\Seeders;

use App\Models\ShiftTeam;
use Illuminate\Database\Seeder;

class ShiftTeamSeeder extends Seeder
{
    private const TEAMS = [
        ['code' => 'TEAM_A', 'name' => 'Team A'],
        ['code' => 'TEAM_B', 'name' => 'Team B'],
        ['code' => 'TEAM_C', 'name' => 'Team C'],
        ['code' => 'TEAM_D', 'name' => 'Team D'],
    ];

    public function run(): void
    {
        foreach (self::TEAMS as $team) {
            ShiftTeam::updateOrCreate(['code' => $team['code']], $team + ['is_active' => true]);
        }
    }
}
