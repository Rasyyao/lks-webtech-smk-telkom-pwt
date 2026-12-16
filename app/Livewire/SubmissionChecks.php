<?php

namespace App\Livewire;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Services\Grading\ScoreCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class SubmissionChecks extends Component
{
    public Submission $submission;

    public bool $isAdmin = false;

    public function render(ScoreCalculator $calculator): View
    {
        $submission = $this->submission->fresh(['module', 'stageResults', 'itemResults.testItem', 'screenshots']);
        $isPolling = in_array($submission->status, [SubmissionStatus::Queued, SubmissionStatus::Running], true);

        $backendScore = $calculator->effectiveBackendScore($submission);
        $frontendScore = $calculator->effectiveFrontendScore($submission);
        $frontendProvisional = $calculator->isFrontendProvisional($submission);
        $moduleScore = $calculator->calculateModuleScore($submission);

        $stageOrder = ['prepare', 'backend_build', 'database', 'endpoint_test', 'frontend_build', 'page_test', 'connection_test', 'finish'];
        $stages = $submission->stageResults->sortBy(function ($s) use ($stageOrder): int {
            $pos = array_search($s->stage, $stageOrder, true);

            return $pos === false ? 99 : $pos;
        })->values();

        $buildLog = null;
        $buildStage = $stages->firstWhere('stage', 'backend_build');
        if ($buildStage !== null && filled($buildStage->log_path) && Storage::disk('local')->exists($buildStage->log_path)) {
            $buildLog = (string) Storage::disk('local')->get($buildStage->log_path);
        }

        $items = $submission->itemResults
            ->sortBy(fn ($ir) => $ir->testItem?->sort_order ?? 999)
            ->values();

        return view('livewire.submission-checks', [
            'submission' => $submission,
            'isPolling' => $isPolling,
            'backendScore' => $backendScore,
            'frontendScore' => $frontendScore,
            'frontendProvisional' => $frontendProvisional,
            'moduleScore' => $moduleScore,
            'stages' => $stages,
            'items' => $items,
            'screenshots' => $submission->screenshots,
            'buildLog' => $buildLog,
            'displayTimezone' => (string) config('app.display_timezone', 'Asia/Jakarta'),
        ]);
    }
}
