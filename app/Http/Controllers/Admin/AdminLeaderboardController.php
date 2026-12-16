<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModuleStatus;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Services\Grading\LeaderboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AdminLeaderboardController extends Controller
{
    public function __construct(
        private readonly LeaderboardService $leaderboardService,
    ) {}

    public function index(Request $request): View
    {
        $moduleId = $request->query('module_id');
        $selectedModule = filled($moduleId)
            ? Module::query()->find((int) $moduleId)
            : null;

        return view('admin.leaderboard.index', [
            'rankings' => $this->leaderboardService->combinedRankings($selectedModule),
            'modules' => Module::query()->where('status', ModuleStatus::Published)->orderBy('title')->get(),
            'selectedModule' => $selectedModule,
            'displayTimezone' => (string) config('app.display_timezone', 'Asia/Jakarta'),
        ]);
    }
}
