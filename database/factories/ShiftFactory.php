<?php

namespace Database\Factories;

use App\Models\Shift;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shift>
 */
class ShiftFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'SHIFT_'.fake()->unique()->numerify('###'),
            'name' => fake()->words(2, true).' Shift',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
            'is_overnight' => false,
            'is_active' => true,
            'description' => fake()->sentence(),
        ];
    }

    /**
     * Indicate that the shift runs overnight across midnight.
     */
    public function overnight(): static
    {
        return $this->state(fn (array $attributes) => [
            'start_time' => '23:00:00',
            'end_time' => '07:00:00',
            'is_overnight' => true,
        ]);
    }

    /**
     * Indicate that the shift is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
