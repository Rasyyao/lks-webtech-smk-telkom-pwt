<?php

namespace Database\Seeders;

use App\Enums\ModuleStatus;
use App\Enums\TestItemPart;
use App\Models\Module;
use App\Models\Setting;
use App\Models\Student;
use App\Models\TestItem;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database for local development.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'coach@lks.local'],
            [
                'name' => 'LKS Coach',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        Setting::current();

        $students = [
            ['name' => 'Student One', 'code' => 'LOCAL001'],
            ['name' => 'Student Two', 'code' => 'LOCAL002'],
            ['name' => 'Student Three', 'code' => 'LOCAL003'],
        ];

        foreach ($students as $student) {
            Student::query()->firstOrCreate(
                ['access_code_hash' => Student::hashAccessCode($student['code'])],
                [
                    'name' => $student['name'],
                    'code_version' => 1,
                    'is_active' => true,
                ],
            );
        }

        $module = Module::query()->firstOrCreate(
            ['slug' => 'sample-module'],
            [
                'title' => 'Sample Module',
                'description' => 'Local development sample module.',
                'status' => ModuleStatus::Draft,
                'backend_weight' => 50,
                'frontend_weight' => 50,
                'version' => 1,
            ],
        );

        $sampleItems = [
            ['code' => 'B1', 'name' => 'Login with valid account', 'part' => TestItemPart::Backend, 'weight' => 20, 'sort_order' => 1],
            ['code' => 'B2', 'name' => 'List items', 'part' => TestItemPart::Backend, 'weight' => 20, 'sort_order' => 2],
            ['code' => 'F1', 'name' => 'Render home page', 'part' => TestItemPart::Frontend, 'weight' => 20, 'sort_order' => 3],
            ['code' => 'C1', 'name' => 'Connect frontend to backend', 'part' => TestItemPart::Connection, 'weight' => 0, 'sort_order' => 4],
        ];

        foreach ($sampleItems as $item) {
            TestItem::query()->firstOrCreate(
                [
                    'module_id' => $module->id,
                    'code' => $item['code'],
                ],
                [
                    'part' => $item['part'],
                    'name' => $item['name'],
                    'weight' => $item['weight'],
                    'sort_order' => $item['sort_order'],
                ],
            );
        }
    }
}
