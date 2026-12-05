<?php

namespace Database\Factories;

use App\Models\WarehouseItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WarehouseItem>
 */
class WarehouseItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'category' => 'إيواء',
            'unit' => WarehouseItem::UNIT_PIECE,
        ];
    }

    public function stopped(): static
    {
        return $this->state(fn (): array => ['deactivated_at' => now()]);
    }
}
