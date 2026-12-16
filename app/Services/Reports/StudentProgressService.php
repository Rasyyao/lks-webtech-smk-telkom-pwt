<?php

namespace App\Services\Reports;

use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Models\ItemResult;
use App\Models\Module;
use App\Models\Student;
use App\Services\Grading\ScoreCalculator;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class StudentProgressService
{
    public function __construct(
        private readonly ScoreCalculator $scoreCalculator,
    ) {}

    /**
     * Compute per-module progress, best scores, missed modules, improvement, and most-failed items for one student.
     *
     * @return array{
     *     student: Student,
     *     modules: list<array{
     *         module: Module,
     *         attempts: int,
     *         first_score: ?float,
     *         best_backend: ?float,
     *         best_frontend: ?float,
     *         best_score: float,
     *         improvement: float,
     *         missed: bool
     *     }>,
     *     overall_average: float,
     *     missed_modules_count: int,
     *     most_failed_items: list<array{code: string, name: string, module_title: string, fail_count: int}>
     * }
     */
    public function forStudent(
        Student $student,
        ?CarbonInterface $fromUtc = null,
        ?CarbonInterface $toUtc = null,
        ?Module $onlyModule = null,
    ): array {
        $modules = $onlyModule !== null
            ? collect([$onlyModule])
            : Module::query()
                ->where('status', ModuleStatus::Published)
                ->orderBy('opens_at')
                ->orderBy('id')
                ->get();

        $moduleIds = $modules->pluck('id');

        $submissionsQuery = $student->submissions()
            ->where('is_module_check', false)
            ->where('status', SubmissionStatus::Graded)
            ->when($moduleIds->isNotEmpty(), fn ($q) => $q->whereIn('module_id', $moduleIds))
            ->when($fromUtc !== null, fn ($q) => $q->where('created_at', '>=', $fromUtc))
            ->when($toUtc !== null, fn ($q) => $q->where('created_at', '<=', $toUtc))
            ->orderBy('created_at')
            ->orderBy('id');

        $submissions = $moduleIds->isEmpty() ? collect() : $submissionsQuery->get();
        $subsByModule = $submissions->groupBy('module_id');

        $moduleRows = [];
        $totalScore = 0.0;
        $missedCount = 0;

        foreach ($modules as $module) {
            $modSubs = $subsByModule->get($module->id, collect());
            $attempts = $modSubs->count();
            $missed = $attempts === 0;

            if ($missed) {
                $missedCount++;
                $moduleRows[] = [
                    'module' => $module,
                    'attempts' => 0,
                    'first_score' => null,
                    'best_backend' => null,
                    'best_frontend' => null,
                    'best_score' => 0.0,
                    'improvement' => 0.0,
                    'missed' => true,
                ];

                continue;
            }

            $firstScore = $this->scoreCalculator->calculateModuleScore($modSubs->first(), $module) ?? 0.0;
            $bestBackend = null;
            $bestFrontend = null;

            foreach ($modSubs as $sub) {
                $be = $this->scoreCalculator->effectiveBackendScore($sub);
                $fe = $this->scoreCalculator->effectiveFrontendScore($sub);

                if ($be !== null && ($bestBackend === null || $be > $bestBackend)) {
                    $bestBackend = $be;
                }
                if ($fe !== null && ($bestFrontend === null || $fe > $bestFrontend)) {
                    $bestFrontend = $fe;
                }
            }

            $wb = ((float) $module->backend_weight) / 100.0;
            $wf = ((float) $module->frontend_weight) / 100.0;
            $bestScore = ($wb * ($bestBackend ?? 0.0)) + ($wf * ($bestFrontend ?? 0.0));
            $totalScore += $bestScore;

            $moduleRows[] = [
                'module' => $module,
                'attempts' => $attempts,
                'first_score' => round($firstScore, 2),
                'best_backend' => $bestBackend !== null ? round($bestBackend, 2) : null,
                'best_frontend' => $bestFrontend !== null ? round($bestFrontend, 2) : null,
                'best_score' => round($bestScore, 2),
                'improvement' => round($bestScore - $firstScore, 2),
                'missed' => false,
            ];
        }

        $overallAverage = $modules->isEmpty() ? 0.0 : round($totalScore / $modules->count(), 2);

        // Most-failed items across the matched submissions
        $submissionIds = $submissions->pluck('id');
        $mostFailed = $this->computeMostFailedItems($submissionIds);

        return [
            'student' => $student,
            'modules' => $moduleRows,
            'overall_average' => $overallAverage,
            'missed_modules_count' => $missedCount,
            'most_failed_items' => $mostFailed,
        ];
    }

    /**
     * @param  Collection<int, int>  $submissionIds
     * @return list<array{code: string, name: string, module_title: string, fail_count: int}>
     */
    private function computeMostFailedItems(Collection $submissionIds): array
    {
        if ($submissionIds->isEmpty()) {
            return [];
        }

        $itemResults = ItemResult::query()
            ->whereIn('submission_id', $submissionIds)
            ->with('testItem.module')
            ->get();

        $counts = [];

        foreach ($itemResults as $ir) {
            $item = $ir->testItem;
            if ($item === null) {
                continue;
            }

            $checks = $ir->checks ?? [];
            $hasFailure = collect($checks)->contains(fn ($c) => empty($c['passed']))
                || ($item->expected_checks !== null && $ir->passed_checks < $item->expected_checks);

            if (! $hasFailure) {
                continue;
            }

            $key = (string) $item->id;
            if (! isset($counts[$key])) {
                $counts[$key] = [
                    'code' => $item->code,
                    'name' => $item->name,
                    'module_title' => $item->module?->title ?? '',
                    'fail_count' => 0,
                ];
            }
            $counts[$key]['fail_count']++;
        }

        usort($counts, fn (array $a, array $b): int => $b['fail_count'] <=> $a['fail_count'] ?: strcmp($a['code'], $b['code']));

        return array_slice(array_values($counts), 0, 10);
    }
}
