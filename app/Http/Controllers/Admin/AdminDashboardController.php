<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModuleStatus;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Submission;
use App\Services\Grading\WorkerStatusService;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(WorkerStatusService $workerStatusService): View
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $setting = Setting::current();
        $workerStatus = $workerStatusService->status();

        return view('admin.dashboard', [
            'activeStudentsCount' => Student::query()->where('is_active', true)->count(),
            'totalStudentsCount' => Student::query()->count(),
            'publishedModulesCount' => Module::query()->where('status', ModuleStatus::Published)->count(),
            'totalModulesCount' => Module::query()->count(),
            'submissionsCount' => Submission::query()->where('is_module_check', false)->count(),
            'ongoingModule' => Module::query()->ongoing()->first(),
            'setting' => $setting,
            'eventAtFormatted' => $setting->event_at?->copy()->timezone($displayTimezone)->format('j F Y, H:i').' WIB',
            'finalDeadlineFormatted' => $setting->final_deadline_at !== null
                ? $setting->final_deadline_at->copy()->timezone($displayTimezone)->format('j F Y, H:i').' WIB'
                : null,
            'workerStatus' => $workerStatus,
            'workerLastSeenFormatted' => $workerStatus['last_seen_at'] !== null
                ? $workerStatus['last_seen_at']->copy()->timezone($displayTimezone)->format('d M Y H:i:s').' WIB'
                : 'Never',
        ]);
    }
}
