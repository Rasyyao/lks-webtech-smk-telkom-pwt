<?php

namespace App\Services\Grading;

use App\Enums\TestItemPart;
use App\Models\ItemResult;
use App\Models\Module;
use App\Models\Submission;
use App\Models\TestItem;
use Illuminate\Support\Collection;

class ScoreCalculator
{
    /**
     * Calculate a part score (0-100) from TestItems and ItemResults.
     *
     * @param  Collection<int, TestItem>  $testItems
     * @param  Collection<int, ItemResult>  $itemResults
     */
    public function calculatePartScore(Collection $testItems, Collection $itemResults): float
    {
        $totalWeight = 0.0;

        foreach ($testItems as $item) {
            $totalWeight += (float) $item->weight;
        }

        if ($totalWeight <= 0.0) {
            return 0.0;
        }

        $resultsByItemId = $itemResults->keyBy('test_item_id');
        $weightedSum = 0.0;

        foreach ($testItems as $item) {
            $weight = (float) $item->weight;

            if ($weight <= 0.0) {
                continue;
            }

            /** @var ItemResult|null $result */
            $result = $resultsByItemId->get($item->id);

            if ($result === null) {
                continue;
            }

            $expected = $item->expected_checks;

            if ($expected === null || $expected <= 0) {
                $expected = $item->part === TestItemPart::Frontend
                    ? 1
                    : max(1, count($result->checks ?? []));
            }

            $passed = min($expected, max(0, (int) $result->passed_checks));
            $weightedSum += $weight * ($passed / $expected);
        }

        return 100.0 * ($weightedSum / $totalWeight);
    }

    public function effectiveBackendScore(Submission $submission): ?float
    {
        if ($submission->backend_override !== null) {
            return (float) $submission->backend_override;
        }

        if ($submission->backend_score === null) {
            return null;
        }

        return (float) $submission->backend_score;
    }

    public function effectiveFrontendScore(Submission $submission): ?float
    {
        if ($submission->frontend_override !== null) {
            return (float) $submission->frontend_override;
        }

        if ($submission->frontend_auto_score === null) {
            return null;
        }

        $autoScore = (float) $submission->frontend_auto_score;

        if ($submission->design_rating === null) {
            return $autoScore;
        }

        return (0.85 * $autoScore) + (0.15 * (20.0 * (int) $submission->design_rating));
    }

    public function isFrontendProvisional(Submission $submission): bool
    {
        return $submission->frontend_override === null
            && $submission->frontend_auto_score !== null
            && $submission->design_rating === null;
    }

    public function calculateModuleScore(Submission $submission, ?Module $module = null): ?float
    {
        $module ??= $submission->module;
        $backend = $this->effectiveBackendScore($submission);
        $frontend = $this->effectiveFrontendScore($submission);

        if ($backend === null && $frontend === null) {
            return null;
        }

        $backendWeight = ((float) $module->backend_weight) / 100.0;
        $frontendWeight = ((float) $module->frontend_weight) / 100.0;

        return ($backendWeight * ($backend ?? 0.0)) + ($frontendWeight * ($frontend ?? 0.0));
    }
}
