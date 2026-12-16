<?php

namespace App\Services\Grading;

use App\Enums\ConnectionStatus;
use App\Enums\ScreenshotViewport;
use App\Enums\StageStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TestItemPart;
use App\Models\ItemResult;
use App\Models\Screenshot;
use App\Models\StageResult;
use App\Models\Submission;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ResultImporter
{
    public function __construct(
        private readonly ScoreCalculator $scoreCalculator,
    ) {}

    /**
     * Import result.json data for a submission inside one transaction.
     * Preserves design_rating, is_late, and override fields on regrade.
     *
     * @param  array<string, mixed>  $resultData
     */
    public function import(Submission $submission, array $resultData): Submission
    {
        $statusValue = $resultData['status'] ?? null;

        if (! is_string($statusValue) || ! in_array($statusValue, ['graded', 'rejected', 'system_error'], true)) {
            throw new InvalidArgumentException('Invalid or missing status in result.json.');
        }

        if (! isset($resultData['stages']) || ! is_array($resultData['stages'])) {
            throw new InvalidArgumentException('Invalid or missing stages in result.json.');
        }

        if (! isset($resultData['items']) || ! is_array($resultData['items'])) {
            throw new InvalidArgumentException('Invalid or missing items in result.json.');
        }

        $status = SubmissionStatus::from($statusValue);

        return DB::transaction(function () use ($submission, $resultData, $status): Submission {
            $submission->stageResults()->delete();
            $submission->itemResults()->delete();
            $submission->screenshots()->delete();

            $backendBuildFailed = false;
            $frontendBuildFailed = false;
            $connectionStageStatus = null;

            foreach ($resultData['stages'] as $stageRow) {
                if (! is_array($stageRow) || ! isset($stageRow['name'], $stageRow['status'])) {
                    continue;
                }

                $stageStatus = StageStatus::tryFrom((string) $stageRow['status']) ?? StageStatus::Failed;

                if ($stageRow['name'] === 'backend_build' && $stageStatus === StageStatus::Failed) {
                    $backendBuildFailed = true;
                }
                if ($stageRow['name'] === 'frontend_build' && $stageStatus === StageStatus::Failed) {
                    $frontendBuildFailed = true;
                }
                if ($stageRow['name'] === 'connection_test') {
                    $connectionStageStatus = ConnectionStatus::tryFrom($stageStatus->value);
                }

                StageResult::query()->create([
                    'submission_id' => $submission->id,
                    'stage' => (string) $stageRow['name'],
                    'status' => $stageStatus,
                    'duration_ms' => isset($stageRow['duration_ms']) ? (int) $stageRow['duration_ms'] : null,
                    'log_path' => isset($stageRow['log']) ? (string) $stageRow['log'] : null,
                ]);
            }

            $module = $submission->module()->with('testItems')->firstOrFail();
            $itemsByCode = $module->testItems->keyBy(fn ($item) => strtoupper($item->code));
            $createdItemResults = collect();

            foreach ($resultData['items'] as $itemRow) {
                if (! is_array($itemRow) || ! isset($itemRow['code'], $itemRow['checks']) || ! is_array($itemRow['checks'])) {
                    continue;
                }

                $code = strtoupper((string) $itemRow['code']);
                $testItem = $itemsByCode->get($code);

                if ($testItem === null) {
                    continue;
                }

                $checks = [];
                $passedCount = 0;

                foreach ($itemRow['checks'] as $check) {
                    if (! is_array($check)) {
                        continue;
                    }

                    $passed = (bool) ($check['passed'] ?? false);
                    if ($passed) {
                        $passedCount++;
                    }

                    $checks[] = [
                        'name' => (string) ($check['name'] ?? 'Check'),
                        'passed' => $passed,
                        'message' => isset($check['message']) ? (string) $check['message'] : null,
                    ];
                }

                if ($submission->is_module_check && $status === SubmissionStatus::Graded) {
                    $expected = $testItem->part === TestItemPart::Frontend ? 1 : count($checks);
                    $testItem->forceFill(['expected_checks' => $expected])->save();
                }

                $createdItemResults->push(ItemResult::query()->create([
                    'submission_id' => $submission->id,
                    'test_item_id' => $testItem->id,
                    'passed_checks' => $passedCount,
                    'checks' => $checks,
                ]));
            }

            foreach (($resultData['screenshots'] ?? []) as $shot) {
                if (! is_array($shot) || ! isset($shot['page'], $shot['viewport'], $shot['file'])) {
                    continue;
                }

                $viewport = ScreenshotViewport::tryFrom((string) $shot['viewport']);
                if ($viewport === null) {
                    continue;
                }

                Screenshot::query()->create([
                    'submission_id' => $submission->id,
                    'page' => (string) $shot['page'],
                    'viewport' => $viewport,
                    'path' => (string) $shot['file'],
                ]);
            }

            $connectionStatus = isset($resultData['connection_status'])
                ? ConnectionStatus::tryFrom((string) $resultData['connection_status'])
                : $connectionStageStatus;

            // Never save a score for a system error or rejection
            $backendScore = null;
            $frontendAutoScore = null;

            if ($status === SubmissionStatus::Graded) {
                if ($submission->backend_path !== null) {
                    if ($backendBuildFailed) {
                        $backendScore = 0.00;
                    } else {
                        $backendItems = $module->testItems()->where('part', TestItemPart::Backend)->get();
                        $backendScore = round(
                            $this->scoreCalculator->calculatePartScore($backendItems, $createdItemResults),
                            2,
                        );
                    }
                }

                if ($submission->frontend_path !== null) {
                    if ($frontendBuildFailed) {
                        $frontendAutoScore = 0.00;
                    } else {
                        $frontendItems = $module->testItems()->where('part', TestItemPart::Frontend)->get();
                        if ($frontendItems->isNotEmpty()) {
                            $frontendAutoScore = round(
                                $this->scoreCalculator->calculatePartScore($frontendItems, $createdItemResults),
                                2,
                            );
                        }
                    }
                }
            }

            $submission->forceFill([
                'status' => $status,
                'current_stage' => 'finish',
                'status_message' => isset($resultData['status_message']) ? (string) $resultData['status_message'] : null,
                'backend_score' => $status === SubmissionStatus::Graded ? $backendScore : null,
                'frontend_auto_score' => $status === SubmissionStatus::Graded ? $frontendAutoScore : null,
                'connection_status' => $status === SubmissionStatus::Graded ? $connectionStatus : null,
                'finished_at' => now(),
            ])->save();

            // Module check unlocks publishing: backend 100, and if frontend present, frontend 100 + connection passed
            if ($submission->is_module_check && $status === SubmissionStatus::Graded) {
                $backendOk = $backendScore !== null && $backendScore >= 100.0;
                $hasFrontend = $submission->frontend_path !== null;
                $frontendOk = ! $hasFrontend || (
                    $frontendAutoScore !== null
                    && $frontendAutoScore >= 100.0
                    && $connectionStatus === ConnectionStatus::Passed
                );

                if ($backendOk && $frontendOk) {
                    $module->forceFill(['checked_version' => $module->version])->save();
                }
            }

            return $submission->refresh();
        });
    }
}
