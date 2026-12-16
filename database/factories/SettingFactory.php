<?php

namespace Database\Factories;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_name' => 'LKS Banyumas',
            'event_at' => '2027-01-17 17:00:00',
            'final_deadline_at' => null,
            'announcement' => null,
            'announcement_at' => null,
            'worker_last_seen_at' => null,
        ];
    }
}
