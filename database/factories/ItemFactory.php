<?php

namespace Database\Factories;

use App\Enums\ItemType;
use App\Models\Item;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Item>
 */
class ItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'ITM-'.fake()->unique()->numerify('######'),
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'item_type' => ItemType::CONSUMABLE,
            'min_stock' => 0,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the item is individually serialized.
     */
    public function serialized(): static
    {
        return $this->state(fn (array $attributes) => [
            'item_type' => ItemType::SERIALIZED,
        ]);
    }

    /**
     * Indicate that the item is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
