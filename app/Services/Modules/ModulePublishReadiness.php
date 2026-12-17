<?php

namespace App\Services\Modules;

use App\Enums\ConnectionStatus;
use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Enums\StageStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TestItemPart;
use App\Models\Module;
use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Support\Facades\Storage;

class ModulePublishReadiness
{
    /**
     * Evaluate every requirement needed to publish a module and explain any blockers clearly.
     *
     * @return array<string, mixed>
     */
    public function evaluate(Module $module, ?Submission $latestCheck = null): array
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        $module->loadMissing(['files', 'testItems']);

        if ($latestCheck === null) {
            $latestCheck = $module->submissions()
                ->where('is_module_check', true)
                ->with(['stageResults', 'itemResults.testItem'])
                ->orderByDesc('id')
                ->first();
        } else {
            $latestCheck->loadMissing(['stageResults', 'itemResults.testItem']);
        }

        $isCurrentVersionCheck = $latestCheck !== null
            && (int) $latestCheck->module_version === (int) $module->version
            && $latestCheck->status === SubmissionStatus::Graded;

        $hasReferenceFrontend = $module->files->contains(
            fn ($file) => $file->type === ModuleFileType::ReferenceFrontend,
        );
        $hasPlaywrightSpec = $module->files->contains(
            fn ($file) => $file->type === ModuleFileType::PlaywrightSpec,
        );
        $frontendTestCount = $module->testItems
            ->where('part', TestItemPart::Frontend)
            ->count();

        $playwrightMissing = $this->detectMissingPlaywright($latestCheck);

        // 1. Backend check
        $backendItemsTotal = $module->testItems->where('part', TestItemPart::Backend)->count();
        $backendItemResults = $latestCheck?->itemResults
            ->filter(fn ($ir) => $ir->testItem?->part === TestItemPart::Backend)
            ?? collect();
        $backendItemsPassed = $backendItemResults
            ->filter(fn ($ir) => ! empty($ir->checks) && collect($ir->checks)->every(fn ($c) => ! empty($c['passed'])))
            ->count();

        $backendScore = $isCurrentVersionCheck ? $latestCheck->backend_score : null;
        $backendPassed = $isCurrentVersionCheck && $backendScore !== null && (float) $backendScore >= 100.0;

        if ($backendPassed) {
            $backendDetail = sprintf(
                '%.2f / 100 (%d/%d endpoints passed on v%d)',
                (float) $backendScore,
                $backendItemsPassed,
                max($backendItemsTotal, $backendItemResults->count()),
                $module->version,
            );
        } elseif ($latestCheck === null) {
            $backendDetail = 'No module check has been run yet.';
        } elseif ((int) $latestCheck->module_version !== (int) $module->version) {
            $backendDetail = "Latest check (#{$latestCheck->id}) ran on v{$latestCheck->module_version}. Re-run check for v{$module->version}.";
        } elseif ($latestCheck->status !== SubmissionStatus::Graded) {
            $backendDetail = 'Latest check status: '.str_replace('_', ' ', $latestCheck->status->value).'.';
        } else {
            $backendDetail = sprintf(
                '%.2f / 100 (%d/%d endpoints passed). Must score 100.00 to unlock publish.',
                (float) ($backendScore ?? 0),
                $backendItemsPassed,
                max($backendItemsTotal, $backendItemResults->count()),
            );
        }

        // 2. Frontend & connection check
        $frontendRequired = $hasReferenceFrontend || ($latestCheck !== null && $latestCheck->frontend_path !== null);
        $frontendScore = $isCurrentVersionCheck ? $latestCheck->frontend_auto_score : null;
        $connectionStatus = $isCurrentVersionCheck ? $latestCheck->connection_status : null;

        if (! $frontendRequired) {
            $frontendPassed = true;
            $frontendDetail = 'No reference frontend uploaded (backend-only module check).';
        } elseif ($isCurrentVersionCheck && $frontendScore !== null && (float) $frontendScore >= 100.0 && $connectionStatus === ConnectionStatus::Passed) {
            $frontendPassed = true;
            $frontendDetail = sprintf('%.2f / 100 and connection test passed on v%d.', (float) $frontendScore, $module->version);
        } else {
            $frontendPassed = false;
            if ($playwrightMissing) {
                $frontendDetail = 'Frontend built cleanly, but page_test and connection_test were skipped because Playwright is not installed in grader/.';
            } elseif (! $hasPlaywrightSpec || $frontendTestCount === 0) {
                $frontendDetail = 'Reference frontend is uploaded, but no Playwright spec (.spec.ts) with [F#] and [C#] @connection tests is imported.';
            } elseif (! $isCurrentVersionCheck) {
                $frontendDetail = "Run module check on v{$module->version} with reference frontend and Playwright spec.";
            } else {
                $feText = $frontendScore !== null ? sprintf('%.2f / 100', (float) $frontendScore) : 'not scored';
                $connText = $connectionStatus !== null ? $connectionStatus->value : 'skipped';
                $frontendDetail = "Frontend score: {$feText}, Connection: {$connText}. Both must pass (100.00 + passed).";
            }
        }

        // 3. Weights
        $backendWeight = (int) $module->backend_weight;
        $frontendWeight = (int) $module->frontend_weight;
        $weightsPassed = ($backendWeight + $frontendWeight) === 100;
        $weightsDetail = "Backend {$backendWeight}% + Frontend {$frontendWeight}% = ".($backendWeight + $frontendWeight).'%.';

        // 4. Schedule
        $opensAt = $module->opens_at;
        $closesAt = $module->closes_at;
        $schedulePassed = $opensAt !== null && $closesAt !== null && $closesAt->gt($opensAt);
        if ($schedulePassed) {
            $scheduleDetail = sprintf(
                '%s to %s WIB',
                $opensAt->copy()->timezone($displayTimezone)->format('d M Y, H:i'),
                $closesAt->copy()->timezone($displayTimezone)->format('d M Y, H:i'),
            );
        } elseif ($opensAt === null || $closesAt === null) {
            $scheduleDetail = 'Set both Opens at and Closes at in Edit Module.';
        } else {
            $scheduleDetail = 'Closes at must be later than Opens at.';
        }

        // 5. Event final deadline
        $finalDeadline = Setting::query()->first()?->final_deadline_at;
        if ($finalDeadline === null) {
            $deadlinePassed = false;
            $deadlineDetail = 'No final deadline set yet. Configure it in Event Settings.';
        } elseif ($closesAt !== null && $closesAt->gt($finalDeadline)) {
            $deadlinePassed = false;
            $deadlineDetail = sprintf(
                'Module closes after the event final deadline (%s WIB).',
                $finalDeadline->copy()->timezone($displayTimezone)->format('d M Y, H:i'),
            );
        } else {
            $deadlinePassed = true;
            $deadlineDetail = sprintf(
                'Final deadline: %s WIB.',
                $finalDeadline->copy()->timezone($displayTimezone)->format('d M Y, H:i'),
            );
        }

        // 6. Module checked_version lock (set atomically by ResultImporter when backend & frontend checks pass)
        $versionUnlocked = $module->checked_version !== null && (int) $module->checked_version === (int) $module->version;

        $checks = [
            [
                'key' => 'backend_check',
                'label' => 'Backend reference check (100/100)',
                'passed' => $backendPassed,
                'detail' => $backendDetail,
            ],
            [
                'key' => 'frontend_check',
                'label' => 'Frontend & connection check',
                'passed' => $frontendPassed,
                'detail' => $frontendDetail,
            ],
            [
                'key' => 'weights',
                'label' => 'Module weights total 100%',
                'passed' => $weightsPassed,
                'detail' => $weightsDetail,
            ],
            [
                'key' => 'schedule',
                'label' => 'Open and close schedule',
                'passed' => $schedulePassed,
                'detail' => $scheduleDetail,
            ],
            [
                'key' => 'final_deadline',
                'label' => 'Event final deadline',
                'passed' => $deadlinePassed,
                'detail' => $deadlineDetail,
            ],
        ];

        $blockers = [];
        foreach ($checks as $check) {
            if (! $check['passed']) {
                $blockers[] = "{$check['label']}: {$check['detail']}";
            }
        }

        if ($blockers === [] && ! $versionUnlocked) {
            $blockers[] = "Module check version lock (v{$module->version}) is not marked passed yet. Re-run the module check.";
        }

        $allRequirementsMet = $versionUnlocked && $weightsPassed && $schedulePassed && $deadlinePassed;

        return [
            'can_publish' => $allRequirementsMet && $module->status === ModuleStatus::Draft,
            'all_requirements_met' => $allRequirementsMet,
            'is_published' => $module->status === ModuleStatus::Published,
            'is_archived' => $module->status === ModuleStatus::Archived,
            'version' => (int) $module->version,
            'checked_version' => $module->checked_version !== null ? (int) $module->checked_version : null,
            'playwright_missing' => $playwrightMissing,
            'checks' => $checks,
            'blockers' => $blockers,
        ];
    }

    private function detectMissingPlaywright(?Submission $check): bool
    {
        if ($check === null) {
            return false;
        }

        foreach ($check->stageResults as $stage) {
            if (! in_array($stage->stage, ['page_test', 'connection_test'], true)) {
                continue;
            }

            if ($stage->status !== StageStatus::Skipped) {
                continue;
            }

            if (filled($stage->log_path) && Storage::disk('local')->exists($stage->log_path)) {
                $content = (string) Storage::disk('local')->get($stage->log_path);
                if (str_contains(strtolower($content), 'playwright')) {
                    return true;
                }
            }
        }

        return false;
    }
}
