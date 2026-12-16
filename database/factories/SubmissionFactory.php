<?php

namespace Database\Factories;

use App\Enums\SubmissionStatus;
use App\Models\Module;
use App\Models\Student;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Submission>
 */
class SubmissionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'module_id' => Module::factory(),
            'module_version' => 1,
            'is_module_check' => false,
            'is_late' => false,
            'backend_path' => 'submissions/backend.zip',
            'frontend_path' => null,
            'status' => SubmissionStatus::Queued,
            'current_stage' => null,
            'status_message' => null,
            'backend_score' => null,
            'frontend_auto_score' => null,
            'design_rating' => null,
            'connection_status' => null,
            'backend_override' => null,
            'frontend_override' => null,
            'override_reason' => null,
            'started_at' => null,
            'finished_at' => null,
        ];
    }
}
