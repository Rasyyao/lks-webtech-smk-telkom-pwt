<?php

namespace App\Livewire;

use App\Enums\SubmissionStatus;
use App\Enums\TestItemPart;
use App\Jobs\GradeSubmission;
use App\Models\Submission;
use App\Services\Grading\ScoreCalculator;
use App\Services\Grading\WorkerStatusService;
use App\Services\Modules\ModulePublishReadiness;
use App\Support\TerminalLogFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class AdminWorkerMonitor extends Component
{
    public ?int $selectedRunId = null;

    public string $scope = 'all'; // all | module_checks | students

    public string $activeTab = 'results'; // results | terminal | stage_logs

    public string $checkFilter = 'all'; // all | passed | failed | backend | frontend | connection

    public string $checkSearch = '';

    public bool $expandAllChecks = false;

    public string $terminalMode = 'formatted'; // formatted | raw

    public ?string $selectedStageLog = null;

    public function mount(?int $initialRunId = null): void
    {
        if ($initialRunId !== null && Submission::query()->whereKey($initialRunId)->exists()) {
            $this->selectedRunId = $initialRunId;
        } else {
            $activeOrLatest = Submission::query()
                ->orderByRaw("CASE WHEN status = 'running' THEN 0 WHEN status = 'queued' THEN 1 ELSE 2 END")
                ->orderByDesc('id')
                ->first();

            $this->selectedRunId = $activeOrLatest?->id;
        }

        $this->syncDefaultsForSelectedRun();
    }

    public function setScope(string $scope): void
    {
        if (in_array($scope, ['all', 'module_checks', 'students'], true)) {
            $this->scope = $scope;
        }
    }

    public function selectRun(int $submissionId): void
    {
        $this->selectedRunId = $submissionId;
        $this->checkFilter = 'all';
        $this->checkSearch = '';
        $this->expandAllChecks = false;
        $this->selectedStageLog = null;
        $this->syncDefaultsForSelectedRun();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['results', 'terminal', 'stage_logs'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function inspectStageLog(string $stageName): void
    {
        $this->selectedStageLog = $stageName;
        $this->activeTab = 'stage_logs';
    }

    public function setCheckFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'passed', 'failed', 'backend', 'frontend', 'connection'], true)) {
            $this->checkFilter = $filter;
        }
    }

    public function toggleExpandAllChecks(): void
    {
        $this->expandAllChecks = ! $this->expandAllChecks;
    }

    public function setTerminalMode(string $mode): void
    {
        if (in_array($mode, ['formatted', 'raw'], true)) {
            $this->terminalMode = $mode;
        }
    }

    public function requeueRun(int $submissionId): void
    {
        abort_unless(Auth::check(), 403);

        $submission = Submission::query()->find($submissionId);
        if ($submission === null) {
            return;
        }

        $submission->forceFill([
            'status' => SubmissionStatus::Queued,
            'current_stage' => null,
            'status_message' => null,
            'started_at' => null,
            'finished_at' => null,
        ])->save();

        GradeSubmission::dispatch($submission->id);
        $this->selectedRunId = $submission->id;
        $this->activeTab = 'terminal';
    }

    public function cancelQueuedRun(int $submissionId): void
    {
        abort_unless(Auth::check(), 403);

        $submission = Submission::query()->find($submissionId);
        if ($submission === null || $submission->status !== SubmissionStatus::Queued) {
            return;
        }

        $submission->forceFill([
            'status' => SubmissionStatus::Rejected,
            'status_message' => 'Cancelled by coach from Worker Monitor.',
            'finished_at' => now(),
        ])->save();
    }

    public function clearFailedJobs(): void
    {
        abort_unless(Auth::check(), 403);

        if (Schema::hasTable('failed_jobs')) {
            DB::table('failed_jobs')->delete();
        }
    }

    public function render(
        WorkerStatusService $workerStatusService,
        ScoreCalculator $scoreCalculator,
        ModulePublishReadiness $publishReadiness,
    ): View {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $workerStatus = $workerStatusService->status();

        $runsQuery = Submission::query()
            ->with(['student:id,name', 'module:id,title,version,status,checked_version,backend_weight,frontend_weight'])
            ->when($this->scope === 'module_checks', fn ($q) => $q->where('is_module_check', true))
            ->when($this->scope === 'students', fn ($q) => $q->where('is_module_check', false))
            ->orderByRaw("CASE WHEN status = 'running' THEN 0 WHEN status = 'queued' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->limit(25);

        $runs = $runsQuery->get();

        $selectedRun = $this->selectedRunId !== null
            ? Submission::query()
                ->with([
                    'student:id,name',
                    'module.files',
                    'module.testItems',
                    'stageResults',
                    'itemResults.testItem',
                    'screenshots',
                ])
                ->find($this->selectedRunId)
            : $runs->first();

        $stageOrder = ['prepare', 'backend_build', 'database', 'endpoint_test', 'frontend_build', 'page_test', 'connection_test', 'finish'];
        $orderedStages = collect();
        $terminalLog = '';
        $parsedTerminal = [];
        $stageLogs = [];
        $runScores = null;
        $itemSummary = [
            'total_items' => 0,
            'passed_items' => 0,
            'failed_items' => 0,
            'total_checks' => 0,
            'passed_checks' => 0,
            'backend_count' => 0,
            'frontend_count' => 0,
            'connection_count' => 0,
        ];
        $filteredItems = collect();
        $readiness = null;
        $totalDurationMs = null;

        if ($selectedRun !== null) {
            $orderedStages = $selectedRun->stageResults
                ->sortBy(function ($stage) use ($stageOrder): int {
                    $idx = array_search($stage->stage, $stageOrder, true);

                    return $idx === false ? 99 : $idx;
                })
                ->values();

            $durationSum = $orderedStages->sum(fn ($s) => (int) ($s->duration_ms ?? 0));
            if ($durationSum > 0) {
                $totalDurationMs = $durationSum;
            }

            $terminalPath = "logs/{$selectedRun->id}/terminal.log";
            if (Storage::disk('local')->exists($terminalPath)) {
                $terminalLog = (string) Storage::disk('local')->get($terminalPath);
                $parsedTerminal = TerminalLogFormatter::parse($terminalLog);
            }

            foreach ($orderedStages as $stage) {
                if (filled($stage->log_path) && Storage::disk('local')->exists($stage->log_path)) {
                    $stageLogs[$stage->stage] = [
                        'stage' => $stage->stage,
                        'status' => $stage->status->value,
                        'duration_ms' => $stage->duration_ms,
                        'content' => (string) Storage::disk('local')->get($stage->log_path),
                    ];
                }
            }

            if ($stageLogs !== [] && ($this->selectedStageLog === null || ! array_key_exists($this->selectedStageLog, $stageLogs))) {
                $this->selectedStageLog = array_key_exists('endpoint_test', $stageLogs)
                    ? 'endpoint_test'
                    : (string) array_key_first($stageLogs);
            }

            $backendScore = $scoreCalculator->effectiveBackendScore($selectedRun);
            $frontendScore = $scoreCalculator->effectiveFrontendScore($selectedRun);
            $moduleScore = $selectedRun->module !== null
                ? $scoreCalculator->calculateModuleScore($selectedRun, $selectedRun->module)
                : null;

            $runScores = [
                'module' => $moduleScore,
                'backend' => $backendScore,
                'frontend' => $frontendScore,
                'frontend_provisional' => $scoreCalculator->isFrontendProvisional($selectedRun),
                'connection' => $selectedRun->connection_status?->value,
            ];

            $allItems = $selectedRun->itemResults
                ->sortBy(fn ($ir) => $ir->testItem?->sort_order ?? 9999)
                ->values();

            foreach ($allItems as $ir) {
                $checks = is_array($ir->checks) ? $ir->checks : [];
                $checkTotal = count($checks);
                $checkPassed = (int) $ir->passed_checks;
                $itemPassed = $checkTotal > 0 && collect($checks)->every(fn ($c) => ! empty($c['passed']));

                $itemSummary['total_items']++;
                if ($itemPassed) {
                    $itemSummary['passed_items']++;
                } else {
                    $itemSummary['failed_items']++;
                }

                $itemSummary['total_checks'] += $checkTotal;
                $itemSummary['passed_checks'] += $checkPassed;

                match ($ir->testItem?->part) {
                    TestItemPart::Backend => $itemSummary['backend_count']++,
                    TestItemPart::Frontend => $itemSummary['frontend_count']++,
                    TestItemPart::Connection => $itemSummary['connection_count']++,
                    default => null,
                };
            }

            $search = strtolower(trim($this->checkSearch));
            $filteredItems = $allItems->filter(function ($ir) use ($search): bool {
                $checks = is_array($ir->checks) ? $ir->checks : [];
                $itemPassed = count($checks) > 0 && collect($checks)->every(fn ($c) => ! empty($c['passed']));
                $part = $ir->testItem?->part?->value;

                $matchesFilter = match ($this->checkFilter) {
                    'passed' => $itemPassed,
                    'failed' => ! $itemPassed,
                    'backend' => $part === TestItemPart::Backend->value,
                    'frontend' => $part === TestItemPart::Frontend->value,
                    'connection' => $part === TestItemPart::Connection->value,
                    default => true,
                };

                if (! $matchesFilter) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $haystack = strtolower(
                    ($ir->testItem?->code ?? '').' '.($ir->testItem?->name ?? '').' '.collect($checks)->pluck('name')->implode(' '),
                );

                return str_contains($haystack, $search);
            })->values();

            if ($selectedRun->is_module_check && $selectedRun->module !== null) {
                $readiness = $publishReadiness->evaluate($selectedRun->module, $selectedRun);
            }
        }

        $pendingQueueJobs = Schema::hasTable('jobs')
            ? DB::table('jobs')->count()
            : 0;

        $failedJobs = Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')
                ->orderByDesc('failed_at')
                ->limit(10)
                ->get()
                ->map(function (object $job): array {
                    $firstLine = strtok((string) $job->exception, "\n") ?: 'Job failed';

                    return [
                        'id' => $job->id,
                        'uuid' => $job->uuid ?? null,
                        'queue' => $job->queue,
                        'failed_at' => $job->failed_at,
                        'summary' => mb_strimwidth($firstLine, 0, 220, '...'),
                        'exception' => mb_strimwidth((string) $job->exception, 0, 2000, '...'),
                    ];
                })
            : collect();

        return view('livewire.admin-worker-monitor', [
            'workerStatus' => $workerStatus,
            'lastSeenFormatted' => $workerStatus['last_seen_at'] !== null
                ? $workerStatus['last_seen_at']->copy()->timezone($displayTimezone)->format('d M Y, H:i:s').' WIB'
                : 'Never reported',
            'pendingQueueJobs' => $pendingQueueJobs,
            'failedJobs' => $failedJobs,
            'runs' => $runs,
            'selectedRun' => $selectedRun,
            'orderedStages' => $orderedStages,
            'totalDurationMs' => $totalDurationMs,
            'runScores' => $runScores,
            'itemSummary' => $itemSummary,
            'filteredItems' => $filteredItems,
            'readiness' => $readiness,
            'terminalLog' => $terminalLog,
            'parsedTerminal' => $parsedTerminal,
            'stageLogs' => $stageLogs,
            'activeStageLog' => $this->selectedStageLog !== null && isset($stageLogs[$this->selectedStageLog])
                ? $stageLogs[$this->selectedStageLog]
                : ($stageLogs !== [] ? reset($stageLogs) : null),
            'queueConnection' => (string) config('queue.default', 'database'),
            'graderBinary' => (string) config('grader.binary', '/opt/grader/bin/grade'),
            'graderSudoUser' => (string) config('grader.sudo_user', 'grader'),
            'graderUseSudo' => app()->environment('production') || (bool) config('grader.use_sudo', true),
            'displayTimezone' => $displayTimezone,
        ]);
    }

    private function syncDefaultsForSelectedRun(): void
    {
        if ($this->selectedRunId === null) {
            $this->activeTab = 'terminal';

            return;
        }

        $run = Submission::query()
            ->withCount('itemResults')
            ->find($this->selectedRunId);

        if ($run !== null && $run->status === SubmissionStatus::Graded && $run->item_results_count > 0) {
            $this->activeTab = 'results';
        } else {
            $this->activeTab = 'terminal';
        }
    }
}
