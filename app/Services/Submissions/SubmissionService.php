<?php

namespace App\Services\Submissions;

use App\Enums\SubmissionStatus;
use App\Jobs\GradeSubmission;
use App\Models\Module;
use App\Models\Student;
use App\Models\Submission;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class SubmissionService
{
    public function __construct(
        private readonly ZipValidator $zipValidator,
    ) {}

    public function hasActiveSubmission(Student $student): bool
    {
        return Submission::query()
            ->where('student_id', $student->id)
            ->where('is_module_check', false)
            ->whereIn('status', [SubmissionStatus::Queued, SubmissionStatus::Running])
            ->exists();
    }

    public function submit(
        Student $student,
        Module $module,
        ?UploadedFile $backendZip,
        ?UploadedFile $frontendZip,
    ): Submission {
        if (! $module->isOpen()) {
            abort(404);
        }

        if ($backendZip === null && $frontendZip === null) {
            throw ValidationException::withMessages([
                'backend_zip' => 'Upload a backend ZIP, a frontend ZIP, or both.',
            ]);
        }

        if ($this->hasActiveSubmission($student)) {
            throw ValidationException::withMessages([
                'backend_zip' => 'You already have a queued or running submission. Wait for it to finish before submitting again.',
            ]);
        }

        if ($backendZip !== null) {
            $this->zipValidator->validateBackend($backendZip->getRealPath(), 'backend_zip');
        }

        if ($frontendZip !== null) {
            $this->zipValidator->validateFrontend($frontendZip->getRealPath(), 'frontend_zip');
        }

        $directory = "submissions/{$student->id}/{$module->id}";
        $backendPath = $backendZip?->store($directory, 'local');
        $frontendPath = $frontendZip?->store($directory, 'local');

        $isLate = $module->closes_at !== null && now()->utc()->gt($module->closes_at->copy()->utc());

        $submission = Submission::query()->create([
            'student_id' => $student->id,
            'module_id' => $module->id,
            'module_version' => $module->version,
            'is_module_check' => false,
            'is_late' => $isLate,
            'backend_path' => $backendPath,
            'frontend_path' => $frontendPath,
            'status' => SubmissionStatus::Queued,
        ]);

        GradeSubmission::dispatch($submission->id);

        return $submission;
    }
}
