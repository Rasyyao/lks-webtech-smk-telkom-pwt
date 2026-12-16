<?php

namespace Database\Factories;

use App\Enums\TestItemPart;
use App\Models\Module;
use App\Models\TestItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TestItem>
 */
class TestItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'part' => TestItemPart::Backend,
            'code' => 'B'.fake()->unique()->numberBetween(1, 999),
            'name' => fake()->sentence(3),
            'hint' => null,
            'weight' => 10.00,
            'expected_checks' => null,
            'sort_order' => 0,
        ];
    }
}
