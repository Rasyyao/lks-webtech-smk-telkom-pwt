<?php

namespace Database\Factories;

use App\Enums\ModuleStatus;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->words(3, true);

        return [
            'title' => Str::title($title),
            'slug' => Str::slug($title),
            'description' => fake()->sentence(),
            'status' => ModuleStatus::Draft,
            'opens_at' => null,
            'closes_at' => null,
            'backend_weight' => 50,
            'frontend_weight' => 50,
            'config' => null,
            'version' => 1,
            'checked_version' => null,
        ];
    }
}
