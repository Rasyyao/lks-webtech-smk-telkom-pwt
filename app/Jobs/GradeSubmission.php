<?php

namespace App\Jobs;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Services\Grading\ResultImporter;
use App\Services\Grading\SubmissionRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GradeSubmission implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1320;

    public function __construct(
        public readonly int $submissionId,
    ) {}

    public function handle(SubmissionRunner $runner, ResultImporter $importer): void
    {
        $submission = Submission::query()->find($this->submissionId);

        if ($submission === null) {
            return;
        }

        $submission->forceFill([
            'status' => SubmissionStatus::Running,
            'current_stage' => 'prepare',
            'status_message' => null,
            'started_at' => now(),
        ])->save();

        $resultData = $runner->run($submission);
        $importer->import($submission, $resultData);
    }

    public function failed(?Throwable $exception): void
    {
        $submission = Submission::query()->find($this->submissionId);

        if ($submission === null) {
            return;
        }

        if ($exception !== null) {
            $timestamp = now()->timezone((string) config('app.display_timezone', 'Asia/Jakarta'))->format('H:i:s');
            Storage::disk('local')->append(
                "logs/{$submission->id}/terminal.log",
                "[{$timestamp} WIB] [exception] {$exception->getMessage()}",
            );
        }

        // System error never saves a score
        $submission->forceFill([
            'status' => SubmissionStatus::SystemError,
            'status_message' => 'Grading system error. Please ask your coach to regrade.',
            'backend_score' => null,
            'frontend_auto_score' => null,
            'finished_at' => now(),
        ])->save();
    }
}
