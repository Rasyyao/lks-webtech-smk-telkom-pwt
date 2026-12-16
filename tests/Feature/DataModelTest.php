<?php

namespace Tests\Feature;

use App\Enums\ConnectionStatus;
use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Enums\ScreenshotViewport;
use App\Enums\StageStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TestItemPart;
use App\Models\ItemResult;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\Screenshot;
use App\Models\Setting;
use App\Models\StageResult;
use App\Models\Student;
use App\Models\Submission;
use App\Models\TestItem;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_tables_and_columns_from_data_model_exist(): void
    {
        $expectedTables = [
            'students' => ['id', 'name', 'access_code_hash', 'code_version', 'is_active', 'created_at', 'updated_at'],
            'settings' => ['id', 'event_name', 'event_at', 'final_deadline_at', 'announcement', 'announcement_at', 'worker_last_seen_at', 'created_at', 'updated_at'],
            'modules' => ['id', 'title', 'slug', 'description', 'status', 'opens_at', 'closes_at', 'backend_weight', 'frontend_weight', 'config', 'version', 'checked_version', 'created_at', 'updated_at'],
            'module_files' => ['id', 'module_id', 'type', 'path', 'original_name', 'created_at', 'updated_at'],
            'test_items' => ['id', 'module_id', 'part', 'code', 'name', 'hint', 'weight', 'expected_checks', 'sort_order', 'created_at', 'updated_at'],
            'submissions' => ['id', 'student_id', 'module_id', 'module_version', 'is_module_check', 'is_late', 'backend_path', 'frontend_path', 'status', 'current_stage', 'status_message', 'backend_score', 'frontend_auto_score', 'design_rating', 'connection_status', 'backend_override', 'frontend_override', 'override_reason', 'started_at', 'finished_at', 'created_at', 'updated_at'],
            'stage_results' => ['id', 'submission_id', 'stage', 'status', 'duration_ms', 'log_path', 'created_at', 'updated_at'],
            'item_results' => ['id', 'submission_id', 'test_item_id', 'passed_checks', 'checks', 'created_at', 'updated_at'],
            'screenshots' => ['id', 'submission_id', 'page', 'viewport', 'path', 'created_at', 'updated_at'],
        ];

        foreach ($expectedTables as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
            $this->assertTrue(Schema::hasColumns($table, $columns), "Missing expected columns on table: {$table}");
        }
    }

    public function test_database_seeder_is_idempotent_and_creates_local_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['email' => 'coach@lks.local']);
        $this->assertDatabaseCount('settings', 1);
        $this->assertDatabaseCount('students', 3);
        $this->assertDatabaseCount('modules', 1);
        $this->assertDatabaseCount('test_items', 4);

        $setting = Setting::current();
        $this->assertSame('LKS Banyumas', $setting->event_name);
        $this->assertSame('2027-01-17 17:00:00', $setting->event_at->utc()->format('Y-m-d H:i:s'));

        $student = Student::query()->where('access_code_hash', Student::hashAccessCode('LOCAL001'))->first();
        $this->assertNotNull($student);
        $this->assertArrayNotHasKey('access_code_hash', $student->toArray());
    }

    public function test_model_relationships_and_casts_work(): void
    {
        $student = Student::factory()->create();
        $module = Module::factory()->create([
            'status' => ModuleStatus::Published,
            'config' => ['pages' => ['/', '/products']],
        ]);
        $file = ModuleFile::factory()->create([
            'module_id' => $module->id,
            'type' => ModuleFileType::Soal,
        ]);
        $item = TestItem::factory()->create([
            'module_id' => $module->id,
            'part' => TestItemPart::Backend,
            'code' => 'B1',
        ]);
        $submission = Submission::factory()->create([
            'student_id' => $student->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'connection_status' => ConnectionStatus::Passed,
        ]);
        $stageResult = StageResult::factory()->create([
            'submission_id' => $submission->id,
            'stage' => 'backend_build',
            'status' => StageStatus::Passed,
        ]);
        $itemResult = ItemResult::factory()->create([
            'submission_id' => $submission->id,
            'test_item_id' => $item->id,
        ]);
        $screenshot = Screenshot::factory()->create([
            'submission_id' => $submission->id,
            'viewport' => ScreenshotViewport::Mobile,
        ]);

        $this->assertTrue($student->submissions->contains($submission));
        $this->assertTrue($module->files->contains($file));
        $this->assertTrue($module->testItems->contains($item));
        $this->assertTrue($module->submissions->contains($submission));
        $this->assertTrue($file->module->is($module));
        $this->assertTrue($file->type->isPublic());
        $this->assertTrue($item->module->is($module));
        $this->assertTrue($item->itemResults->contains($itemResult));
        $this->assertTrue($submission->student->is($student));
        $this->assertTrue($submission->module->is($module));
        $this->assertTrue($submission->stageResults->contains($stageResult));
        $this->assertTrue($submission->itemResults->contains($itemResult));
        $this->assertTrue($submission->screenshots->contains($screenshot));
        $this->assertTrue($stageResult->submission->is($submission));
        $this->assertTrue($itemResult->submission->is($submission));
        $this->assertTrue($itemResult->testItem->is($item));
        $this->assertTrue($screenshot->submission->is($submission));
        $this->assertSame(['pages' => ['/', '/products']], $module->fresh()->config);
        $this->assertSame(ModuleStatus::Published, $module->fresh()->status);
        $this->assertSame(SubmissionStatus::Graded, $submission->fresh()->status);
        $this->assertSame(ConnectionStatus::Passed, $submission->fresh()->connection_status);
        $this->assertSame(ScreenshotViewport::Mobile, $screenshot->fresh()->viewport);
    }

    public function test_module_check_submission_allows_null_student_id(): void
    {
        $module = Module::factory()->create();

        $submission = Submission::factory()->create([
            'student_id' => null,
            'module_id' => $module->id,
            'is_module_check' => true,
        ]);

        $this->assertNull($submission->student_id);
        $this->assertNull($submission->student);
        $this->assertTrue($submission->is_module_check);
    }

    public function test_student_access_code_hash_must_be_unique(): void
    {
        $hash = Student::hashAccessCode('SAME0001');
        Student::factory()->create(['access_code_hash' => $hash]);

        $this->expectException(QueryException::class);

        Student::factory()->create(['access_code_hash' => $hash]);
    }

    public function test_module_slug_must_be_unique(): void
    {
        Module::factory()->create(['slug' => 'product-catalog']);

        $this->expectException(QueryException::class);

        Module::factory()->create(['slug' => 'product-catalog']);
    }

    public function test_test_item_code_must_be_unique_per_module(): void
    {
        $module = Module::factory()->create();
        TestItem::factory()->create(['module_id' => $module->id, 'code' => 'B1']);

        $this->expectException(QueryException::class);

        TestItem::factory()->create(['module_id' => $module->id, 'code' => 'B1']);
    }

    public function test_stage_result_stage_must_be_unique_per_submission(): void
    {
        $submission = Submission::factory()->create();
        StageResult::factory()->create(['submission_id' => $submission->id, 'stage' => 'backend_build']);

        $this->expectException(QueryException::class);

        StageResult::factory()->create(['submission_id' => $submission->id, 'stage' => 'backend_build']);
    }

    public function test_item_result_test_item_must_be_unique_per_submission(): void
    {
        $module = Module::factory()->create();
        $submission = Submission::factory()->create(['module_id' => $module->id]);
        $item = TestItem::factory()->create(['module_id' => $module->id, 'code' => 'B1']);

        ItemResult::factory()->create(['submission_id' => $submission->id, 'test_item_id' => $item->id]);

        $this->expectException(QueryException::class);

        ItemResult::factory()->create(['submission_id' => $submission->id, 'test_item_id' => $item->id]);
    }
}
