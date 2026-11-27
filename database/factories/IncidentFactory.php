<?php

namespace Database\Factories;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Models\Incident;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'incident_number' => 'INC-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'shift_id' => Shift::factory(),
            'shift_date' => now()->toDateString(),
            'reported_by' => User::factory(),
            'incident_type' => IncidentType::CAMERA_OFFLINE,
            'severity' => IncidentSeverity::MEDIUM,
            'status' => IncidentStatus::OPEN,
            'equipment_reference' => 'CAM-'.fake()->numerify('###'),
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(12),
            'occurred_at' => now(),
        ];
    }

    public function status(IncidentStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
