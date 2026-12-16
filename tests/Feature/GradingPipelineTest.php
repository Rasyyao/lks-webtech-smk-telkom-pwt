<?php

namespace Tests\Feature;

use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TestItemPart;
use App\Jobs\GradeSubmission;
use App\Models\ItemResult;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\TestItem;
use App\Models\User;
use App\Services\Grading\ResultImporter;
use App\Services\Grading\ScoreCalculator;
use App\Services\Grading\SubmissionRunner;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GradingPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_score_calculator_covers_partial_missing_zero_weight_design_and_override(): void
    {
        $calc = app(ScoreCalculator::class);
        $module = Module::factory()->create(['backend_weight' => 50, 'frontend_weight' => 50]);

        $b1 = TestItem::factory()->create([
            'module_id' => $module->id,
            'part' => TestItemPart::Backend,
            'code' => 'B1',
            'weight' => 20,
            'expected_checks' => 2,
        ]);
        $b2 = TestItem::factory()->create([
            'module_id' => $module->id,
            'part' => TestItemPart::Backend,
            'code' => 'B2',
            'weight' => 30,
            'expected_checks' => 3,
        ]);
        $b3 = TestItem::factory()->create([
            'module_id' => $module->id,
            'part' => TestItemPart::Backend,
            'code' => 'B3',
            'weight' => 50,
            'expected_checks' => 2,
        ]);

        // Partial checks on B1 (1/2), full on B2 (3/3), missing B3 (0/2) -> (20*0.5 + 30*1 + 0)/100 = 40.0
        $results = collect([
            new ItemResult(['test_item_id' => $b1->id, 'passed_checks' => 1, 'checks' => []]),
            new ItemResult(['test_item_id' => $b2->id, 'passed_checks' => 3, 'checks' => []]),
        ]);

        $this->assertEqualsWithDelta(40.0, $calc->calculatePartScore(collect([$b1, $b2, $b3]), $results), 0.001);

        // Zero total weight returns 0.0
        $zeroItem = TestItem::factory()->create(['module_id' => $module->id, 'code' => 'C1', 'weight' => 0]);
        $this->assertSame(0.0, $calc->calculatePartScore(collect([$zeroItem]), collect()));

        // Worked example from GRADING.md: backend 84, auto frontend 72, design 4 -> frontend 73.2, module 78.6
        $sub = Submission::factory()->create([
            'module_id' => $module->id,
            'backend_score' => 84.00,
            'frontend_auto_score' => 72.00,
            'design_rating' => 4,
        ]);
        $this->assertEqualsWithDelta(73.2, $calc->effectiveFrontendScore($sub), 0.001);
        $this->assertEqualsWithDelta(78.6, $calc->calculateModuleScore($sub), 0.001);
        $this->assertFalse($calc->isFrontendProvisional($sub));

        // No design rating -> provisional, equals frontend_auto_score
        $subNoDesign = Submission::factory()->create([
            'module_id' => $module->id,
            'backend_score' => 84.00,
            'frontend_auto_score' => 72.00,
            'design_rating' => null,
        ]);
        $this->assertTrue($calc->isFrontendProvisional($subNoDesign));
        $this->assertEqualsWithDelta(72.0, $calc->effectiveFrontendScore($subNoDesign), 0.001);

        // Override replaces calculated part score
        $subNoDesign->forceFill([
            'backend_override' => 90.00,
            'frontend_override' => 80.00,
            'override_reason' => 'Manual review',
        ])->save();
        $this->assertEqualsWithDelta(90.0, $calc->effectiveBackendScore($subNoDesign), 0.001);
        $this->assertEqualsWithDelta(80.0, $calc->effectiveFrontendScore($subNoDesign), 0.001);
        $this->assertEqualsWithDelta(85.0, $calc->calculateModuleScore($subNoDesign), 0.001);
    }

    public function test_admin_can_import_postman_collection_set_weights_and_reject_bad_codes(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $module = Module::factory()->create(['version' => 1]);
        $sampleJson = file_get_contents(base_path('modules/sample-01/private/collection.json'));
        $file = UploadedFile::fake()->createWithContent('collection.json', (string) $sampleJson);

        $this->post("/admin/modules/{$module->id}/import-collection", [
            'collection' => $file,
        ])->assertRedirect();

        $this->assertSame(2, $module->fresh()->version);
        $this->assertCount(5, $module->testItems()->get());

        // Update weights and hints
        $itemsPayload = [];
        foreach ($module->testItems as $item) {
            $itemsPayload[$item->id] = ['weight' => 20, 'hint' => "Check {$item->code}"];
        }

        $this->put("/admin/modules/{$module->id}/test-items", ['items' => $itemsPayload])
            ->assertRedirect();

        $this->assertDatabaseHas('test_items', [
            'module_id' => $module->id,
            'code' => 'B1',
            'weight' => 20,
            'hint' => 'Check B1',
        ]);

        // Reject duplicate code
        $dupJson = json_encode([
            'item' => [
                ['name' => '[B1] First', 'request' => ['method' => 'GET', 'url' => 'http://x']],
                ['name' => '[B1] Duplicate', 'request' => ['method' => 'GET', 'url' => 'http://x']],
            ],
        ]);
        $this->post("/admin/modules/{$module->id}/import-collection", [
            'collection' => UploadedFile::fake()->createWithContent('dup.json', (string) $dupJson),
        ])->assertSessionHasErrors('collection');

        // Reject missing code
        $missingCodeJson = json_encode([
            'item' => [
                ['name' => 'Login without code', 'request' => ['method' => 'POST', 'url' => 'http://x']],
            ],
        ]);
        $this->post("/admin/modules/{$module->id}/import-collection", [
            'collection' => UploadedFile::fake()->createWithContent('bad.json', (string) $missingCodeJson),
        ])->assertSessionHasErrors('collection');
    }

    public function test_grade_submission_job_handles_success_regrade_crash_and_invalid_result(): void
    {
        $module = Module::factory()->create();
        $b1 = TestItem::factory()->create([
            'module_id' => $module->id,
            'part' => TestItemPart::Backend,
            'code' => 'B1',
            'weight' => 50,
            'expected_checks' => 2,
        ]);

        $submission = Submission::factory()->create([
            'module_id' => $module->id,
            'backend_path' => 'submissions/b.zip',
            'design_rating' => 5,
            'backend_override' => null,
            'frontend_override' => 75.00,
            'override_reason' => 'Manual FE',
            'is_late' => true,
        ]);

        $runner = Mockery::mock(SubmissionRunner::class);
        $runner->shouldReceive('run')->once()->andReturn([
            'submission_id' => $submission->id,
            'status' => 'graded',
            'stages' => [
                ['name' => 'backend_build', 'status' => 'passed', 'duration_ms' => 1000],
                ['name' => 'endpoint_test', 'status' => 'passed', 'duration_ms' => 500],
            ],
            'items' => [
                [
                    'code' => 'B1',
                    'checks' => [
                        ['name' => 'Status 200', 'passed' => true, 'message' => null],
                        ['name' => 'Returns token', 'passed' => true, 'message' => null],
                    ],
                ],
            ],
            'screenshots' => [],
        ]);

        (new GradeSubmission($submission->id))->handle($runner, app(ResultImporter::class));

        $submission->refresh();
        $this->assertSame(SubmissionStatus::Graded, $submission->status);
        $this->assertEqualsWithDelta(100.0, (float) $submission->backend_score, 0.001);
        // Preserves design_rating, override, and is_late on regrade
        $this->assertSame(5, $submission->design_rating);
        $this->assertEqualsWithDelta(75.0, (float) $submission->frontend_override, 0.001);
        $this->assertTrue($submission->is_late);

        // Crash -> failed() sets system_error and clears score
        $job = new GradeSubmission($submission->id);
        $job->failed(new RuntimeException('Timeout'));
        $submission->refresh();
        $this->assertSame(SubmissionStatus::SystemError, $submission->status);
        $this->assertNull($submission->backend_score);

        // Invalid result.json throws InvalidArgumentException
        $this->expectException(InvalidArgumentException::class);
        app(ResultImporter::class)->import($submission, ['status' => 'bogus']);
    }

    public function test_module_check_sets_expected_checks_and_unlocks_publish_only_at_100(): void
    {
        Storage::fake('local');
        Queue::fake();

        $admin = User::factory()->create();
        $this->actingAs($admin);

        Setting::current()->update([
            'final_deadline_at' => Carbon::create(2027, 1, 17, 23, 59, 0, 'Asia/Jakarta')->utc(),
        ]);

        $module = Module::factory()->create([
            'status' => ModuleStatus::Draft,
            'opens_at' => Carbon::create(2026, 12, 20, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 20, 17, 0, 0, 'Asia/Jakarta')->utc(),
            'version' => 1,
            'checked_version' => null,
        ]);

        $b1 = TestItem::factory()->create([
            'module_id' => $module->id,
            'part' => TestItemPart::Backend,
            'code' => 'B1',
            'weight' => 10,
            'expected_checks' => null,
        ]);

        ModuleFile::factory()->create(['module_id' => $module->id, 'type' => ModuleFileType::Dump, 'path' => 'm/dump.sql']);
        ModuleFile::factory()->create(['module_id' => $module->id, 'type' => ModuleFileType::Collection, 'path' => 'm/c.json']);
        ModuleFile::factory()->create(['module_id' => $module->id, 'type' => ModuleFileType::ReferenceBackend, 'path' => 'm/ref.zip']);

        // Cannot publish before module check passes
        $this->post("/admin/modules/{$module->id}/publish")
            ->assertSessionHasErrors('status');
        $this->assertSame(ModuleStatus::Draft, $module->fresh()->status);

        // Trigger module check -> dispatches GradeSubmission
        $this->post("/admin/modules/{$module->id}/check")->assertRedirect();
        Queue::assertPushed(GradeSubmission::class);

        $checkSub = Submission::query()->where('is_module_check', true)->firstOrFail();

        // Failing check (50%) does NOT unlock publish
        app(ResultImporter::class)->import($checkSub, [
            'status' => 'graded',
            'stages' => [['name' => 'backend_build', 'status' => 'passed', 'duration_ms' => 100]],
            'items' => [[
                'code' => 'B1',
                'checks' => [
                    ['name' => 'Status 200', 'passed' => true, 'message' => null],
                    ['name' => 'Returns token', 'passed' => false, 'message' => 'Missing'],
                ],
            ]],
        ]);
        $this->assertNull($module->fresh()->checked_version);
        $this->assertSame(2, $b1->fresh()->expected_checks);

        // Passing check (100%) unlocks publish
        app(ResultImporter::class)->import($checkSub, [
            'status' => 'graded',
            'stages' => [['name' => 'backend_build', 'status' => 'passed', 'duration_ms' => 100]],
            'items' => [[
                'code' => 'B1',
                'checks' => [
                    ['name' => 'Status 200', 'passed' => true, 'message' => null],
                    ['name' => 'Returns token', 'passed' => true, 'message' => null],
                ],
            ]],
        ]);
        $this->assertSame(1, $module->fresh()->checked_version);

        $this->post("/admin/modules/{$module->id}/publish")->assertRedirect();
        $this->assertSame(ModuleStatus::Published, $module->fresh()->status);
    }
}
