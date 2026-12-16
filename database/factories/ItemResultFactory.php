<?php

namespace Database\Factories;

use App\Models\ItemResult;
use App\Models\Submission;
use App\Models\TestItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemResult>
 */
class ItemResultFactory extends Factory
{
    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'test_item_id' => TestItem::factory(),
            'passed_checks' => 1,
            'checks' => [
                [
                    'name' => 'Status is 200',
                    'passed' => true,
                    'message' => null,
                ],
            ],
        ];
    }
}
