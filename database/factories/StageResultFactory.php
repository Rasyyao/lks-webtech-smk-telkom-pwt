<?php

namespace Database\Factories;

use App\Enums\StageStatus;
use App\Models\StageResult;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StageResult>
 */
class StageResultFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'stage' => 'backend_build',
            'status' => StageStatus::Passed,
            'duration_ms' => 1200,
            'log_path' => null,
        ];
    }
}
