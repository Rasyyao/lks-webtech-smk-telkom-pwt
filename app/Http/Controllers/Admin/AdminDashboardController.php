<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TimelineItemCategory;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Submission;
use App\Models\TimelineItem;
use App\Services\Grading\LeaderboardService;
use App\Services\Grading\ScoreCalculator;
use App\Services\Grading\WorkerStatusService;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(
        WorkerStatusService $workerStatusService,
        LeaderboardService $leaderboardService,
        ScoreCalculator $scoreCalculator,
    ): View {
        $nowUtc = now()->utc();
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $setting = Setting::current();
        $workerStatus = $workerStatusService->status($nowUtc);

        $eventRemainingSeconds = $setting->event_at !== null
            ? max(0, (int) $nowUtc->diffInSeconds($setting->event_at->copy()->utc(), false))
            : 0;
        $daysUntilEvent = intdiv($eventRemainingSeconds, 86400);

        $recentSubmissions = Submission::query()
            ->where('is_module_check', false)
            ->with(['student', 'module'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(function (Submission $submission) use ($scoreCalculator): array {
                return [
                    'submission' => $submission,
                    'backend_score' => $scoreCalculator->effectiveBackendScore($submission),
                    'frontend_score' => $scoreCalculator->effectiveFrontendScore($submission),
                    'module_score' => $scoreCalculator->calculateModuleScore($submission),
                ];
            });

        $pendingDesignCount = Submission::query()
            ->where('is_module_check', false)
            ->whereNotNull('frontend_path')
            ->whereNull('design_rating')
            ->whereNull('frontend_override')
            ->count();

        $systemErrorCount = Submission::query()
            ->where('is_module_check', false)
            ->where('status', SubmissionStatus::SystemError)
            ->count();

        $gradedSubmissionsCount = Submission::query()
            ->where('is_module_check', false)
            ->where('status', SubmissionStatus::Graded)
            ->count();

        $ongoingModule = Module::query()->ongoing($nowUtc)->with('files')->first();
        $upcomingModules = Module::query()->upcoming($nowUtc)->with('files')->limit(3)->get();
        $allModules = Module::query()
            ->orderByDesc('opens_at')
            ->orderByDesc('id')
            ->get(['id', 'title', 'status']);
        $uncheckedDraftCount = Module::query()
            ->where('status', ModuleStatus::Draft)
            ->where(function ($q): void {
                $q->whereNull('checked_version')->orWhereColumn('checked_version', '!=', 'version');
            })
            ->count();

        $todayWibDate = $nowUtc->copy()->timezone($displayTimezone)->toDateString();
        $upcomingTimelineItems = TimelineItem::query()
            ->with('module:id,title')
            ->whereDate('scheduled_date', '>=', $todayWibDate)
            ->orderBy('scheduled_date')
            ->orderBy('due_time')
            ->orderBy('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'activeStudentsCount' => Student::query()->where('is_active', true)->count(),
            'totalStudentsCount' => Student::query()->count(),
            'publishedModulesCount' => Module::query()->where('status', ModuleStatus::Published)->count(),
            'draftModulesCount' => Module::query()->where('status', ModuleStatus::Draft)->count(),
            'totalModulesCount' => Module::query()->count(),
            'uncheckedDraftCount' => $uncheckedDraftCount,
            'submissionsCount' => Submission::query()->where('is_module_check', false)->count(),
            'gradedSubmissionsCount' => $gradedSubmissionsCount,
            'pendingDesignCount' => $pendingDesignCount,
            'systemErrorCount' => $systemErrorCount,
            'recentSubmissions' => $recentSubmissions,
            'rankings' => $leaderboardService->combinedRankings()->take(5),
            'ongoingModule' => $ongoingModule,
            'upcomingModules' => $upcomingModules,
            'allModules' => $allModules,
            'publicFileTypes' => ModuleFileType::publicCases(),
            'privateFileTypes' => ModuleFileType::privateCases(),
            'upcomingTimelineItems' => $upcomingTimelineItems,
            'timelineCategories' => TimelineItemCategory::cases(),
            'todayWibDate' => $todayWibDate,
            'setting' => $setting,
            'daysUntilEvent' => $daysUntilEvent,
            'eventRemainingSeconds' => $eventRemainingSeconds,
            'eventAtFormatted' => $setting->event_at?->copy()->timezone($displayTimezone)->format('j F Y, H:i').' WIB',
            'finalDeadlineFormatted' => $setting->final_deadline_at !== null
                ? $setting->final_deadline_at->copy()->timezone($displayTimezone)->format('j F Y, H:i').' WIB'
                : null,
            'workerStatus' => $workerStatus,
            'workerLastSeenFormatted' => $workerStatus['last_seen_at'] !== null
                ? $workerStatus['last_seen_at']->copy()->timezone($displayTimezone)->format('d M Y, H:i:s').' WIB'
                : 'Not reported yet',
            'displayTimezone' => $displayTimezone,
        ]);
    }
}
