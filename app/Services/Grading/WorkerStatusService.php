<?php

namespace App\Services\Grading;

use App\Enums\SubmissionStatus;
use App\Models\Setting;
use App\Models\Submission;
use Carbon\CarbonInterface;

class WorkerStatusService
{
    public function recordHeartbeat(?CarbonInterface $now = null): void
    {
        $timestamp = ($now ?? now())->copy()->utc();
        $minInterval = (int) config('grader.worker_heartbeat_seconds', 15);
        $setting = Setting::current();

        if (
            $setting->worker_last_seen_at !== null
            && $setting->worker_last_seen_at->copy()->utc()->diffInSeconds($timestamp, false) < $minInterval
        ) {
            return;
        }

        $setting->forceFill(['worker_last_seen_at' => $timestamp])->save();
    }

    /**
     * @return array{online: bool, last_seen_at: ?CarbonInterface, waiting_count: int, running_count: int}
     */
    public function status(?CarbonInterface $now = null): array
    {
        $timestamp = ($now ?? now())->copy()->utc();
        $threshold = (int) config('grader.worker_online_threshold_seconds', 60);

        $setting = Setting::current();
        $lastSeen = $setting->worker_last_seen_at?->copy()->utc();

        $waitingCount = Submission::query()->where('status', SubmissionStatus::Queued)->count();
        $runningCount = Submission::query()->where('status', SubmissionStatus::Running)->count();

        $seenRecently = $lastSeen !== null && $lastSeen->diffInSeconds($timestamp, false) < $threshold;
        $online = $runningCount > 0 || $seenRecently;

        return [
            'online' => $online,
            'last_seen_at' => $lastSeen,
            'waiting_count' => $waitingCount,
            'running_count' => $runningCount,
        ];
    }
}
