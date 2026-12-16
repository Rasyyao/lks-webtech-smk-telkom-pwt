<?php

namespace App\Services\Grading;

use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Models\Module;
use App\Models\Student;
use App\Models\Submission;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class LeaderboardService
{
    public function __construct(
        private readonly ScoreCalculator $scoreCalculator,
    ) {}

    /**
     * Rank students by best backend score (overall across published modules, or for one module).
     * Ignores late submissions, system errors, rejected submissions, and module checks.
     * Ties are broken by who reached their best score first (submission created_at).
     *
     * @return Collection<int, array{rank: int, student: Student, score: float, reached_at: ?CarbonInterface, modules_count: int}>
     */
    public function backendRankings(?Module $module = null): Collection
    {
        $modules = $module !== null
            ? collect([$module])
            : Module::query()->where('status', ModuleStatus::Published)->get();

        $students = Student::query()->where('is_active', true)->orderBy('name')->get();
        $moduleIds = $modules->pluck('id');

        $submissions = $moduleIds->isEmpty()
            ? collect()
            : Submission::query()
                ->whereIn('module_id', $moduleIds)
                ->where('is_module_check', false)
                ->where('is_late', false)
                ->where('status', SubmissionStatus::Graded)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->groupBy('student_id');

        $rows = [];

        foreach ($students as $student) {
            /** @var Collection<int, Submission> $studentSubs */
            $studentSubs = $submissions->get($student->id, collect());
            $byModule = $studentSubs->groupBy('module_id');

            $totalScore = 0.0;
            $latestReachedAt = null;

            foreach ($modules as $mod) {
                $bestScore = 0.0;
                $bestReachedAt = null;

                foreach ($byModule->get($mod->id, collect()) as $sub) {
                    $score = $this->scoreCalculator->effectiveBackendScore($sub);

                    if ($score === null) {
                        continue;
                    }

                    // Strictly greater preserves the earliest created_at on equal scores
                    if ($bestReachedAt === null || $score > $bestScore) {
                        $bestScore = $score;
                        $bestReachedAt = $sub->created_at;
                    }
                }

                $totalScore += $bestScore;

                if ($bestReachedAt !== null && ($latestReachedAt === null || $bestReachedAt->gt($latestReachedAt))) {
                    $latestReachedAt = $bestReachedAt;
                }
            }

            $averageScore = $modules->isEmpty() ? 0.0 : ($totalScore / $modules->count());

            $rows[] = [
                'student' => $student,
                'score' => $averageScore,
                'reached_at' => $latestReachedAt,
                'modules_count' => $modules->count(),
            ];
        }

        usort($rows, function (array $a, array $b): int {
            if (abs($b['score'] - $a['score']) > 0.00001) {
                return $b['score'] <=> $a['score'];
            }

            if ($a['reached_at'] !== null && $b['reached_at'] !== null) {
                $cmp = $a['reached_at']->getTimestamp() <=> $b['reached_at']->getTimestamp();
                if ($cmp !== 0) {
                    return $cmp;
                }
            } elseif ($a['reached_at'] !== null) {
                return -1;
            } elseif ($b['reached_at'] !== null) {
                return 1;
            }

            return strcmp($a['student']->name, $b['student']->name);
        });

        return collect($rows)->values()->map(function (array $row, int $index): array {
            $row['rank'] = $index + 1;

            return $row;
        });
    }
}
