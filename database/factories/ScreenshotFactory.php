<?php

namespace Database\Factories;

use App\Enums\ScreenshotViewport;
use App\Models\Screenshot;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Screenshot>
 */
class ScreenshotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'page' => '/',
            'viewport' => ScreenshotViewport::Desktop,
            'path' => 'screenshots/1/home-desktop.png',
        ];
    }
}
