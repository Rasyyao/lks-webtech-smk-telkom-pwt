<?php

namespace Database\Factories;

use App\Enums\TimelineItemCategory;
use App\Models\TimelineItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimelineItem>
 */
class TimelineItemFactory extends Factory
{
    protected $model = TimelineItem::class;

    public function definition(): array
    {
        return [
            'scheduled_date' => now('Asia/Jakarta')->toDateString(),
            'title' => $this->faker->sentence(4),
            'category' => TimelineItemCategory::Assignment,
            'description' => $this->faker->sentence(12),
            'due_time' => '17:00',
            'module_id' => null,
            'is_published' => true,
        ];
    }
}
