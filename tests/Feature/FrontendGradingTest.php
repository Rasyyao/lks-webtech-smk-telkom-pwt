<?php

namespace Tests\Feature;

use App\Enums\ConnectionStatus;
use App\Enums\ScreenshotViewport;
use App\Enums\SubmissionStatus;
use App\Enums\TestItemPart;
use App\Jobs\GradeSubmission;
use App\Models\Module;
use App\Models\Screenshot;
use App\Models\Submission;
use App\Models\TestItem;
use App\Models\User;
use App\Services\Grading\ResultImporter;
use App\Services\Students\AccessCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FrontendGradingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_import_playwright_spec_with_f_and_c_codes_and_reject_bad_specs(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $module = Module::factory()->create(['version' => 1]);
        $sampleSpec = file_get_contents(base_path('modules/sample-01/private/module.spec.ts'));

        $this->post("/admin/modules/{$module->id}/import-spec", [
            'spec' => UploadedFile::fake()->createWithContent('module.spec.ts', (string) $sampleSpec),
        ])->assertRedirect();

        $this->assertSame(2, $module->fresh()->version);
        $this->assertDatabaseHas('test_items', ['module_id' => $module->id, 'code' => 'F1', 'part' => TestItemPart::Frontend->value]);
        $this->assertDatabaseHas('test_items', ['module_id' => $module->id, 'code' => 'F2', 'part' => TestItemPart::Frontend->value]);
        $this->assertDatabaseHas('test_items', ['module_id' => $module->id, 'code' => 'F3', 'part' => TestItemPart::Frontend->value]);
        $this->assertDatabaseHas('test_items', ['module_id' => $module->id, 'code' => 'C1', 'part' => TestItemPart::Connection->value, 'weight' => 0]);

        // Duplicate code rejected
        $dupSpec = "test('[F1] One', async () => {});\ntest('[F1] Two', async () => {});";
        $this->post("/admin/modules/{$module->id}/import-spec", [
            'spec' => UploadedFile::fake()->createWithContent('dup.spec.ts', $dupSpec),
        ])->assertSessionHasErrors('spec');

        // Missing code rejected
        $badSpec = "test('No code here', async () => {});";
        $this->post("/admin/modules/{$module->id}/import-spec", [
            'spec' => UploadedFile::fake()->createWithContent('bad.spec.ts', $badSpec),
        ])->assertSessionHasErrors('spec');
    }

    public function test_full_module_check_requires_100_on_both_parts_and_passed_connection(): void
    {
        $module = Module::factory()->create(['version' => 1, 'checked_version' => null]);
        TestItem::factory()->create(['module_id' => $module->id, 'part' => TestItemPart::Backend, 'code' => 'B1', 'weight' => 10, 'expected_checks' => 1]);
        TestItem::factory()->create(['module_id' => $module->id, 'part' => TestItemPart::Frontend, 'code' => 'F1', 'weight' => 10, 'expected_checks' => 1]);

        $checkSub = Submission::factory()->create([
            'student_id' => null,
            'module_id' => $module->id,
            'is_module_check' => true,
            'backend_path' => 'm/ref-be.zip',
            'frontend_path' => 'm/ref-fe.zip',
        ]);

        // Backend 100, Frontend 100, Connection FAILED -> does NOT unlock publish
        app(ResultImporter::class)->import($checkSub, [
            'status' => 'graded',
            'connection_status' => 'failed',
            'stages' => [
                ['name' => 'backend_build', 'status' => 'passed', 'duration_ms' => 100],
                ['name' => 'frontend_build', 'status' => 'passed', 'duration_ms' => 100],
            ],
            'items' => [
                ['code' => 'B1', 'checks' => [['name' => 'ok', 'passed' => true, 'message' => null]]],
                ['code' => 'F1', 'checks' => [['name' => 'ok', 'passed' => true, 'message' => null]]],
            ],
        ]);
        $this->assertNull($module->fresh()->checked_version);

        // Connection PASSED -> unlocks publish
        app(ResultImporter::class)->import($checkSub, [
            'status' => 'graded',
            'connection_status' => 'passed',
            'stages' => [
                ['name' => 'backend_build', 'status' => 'passed', 'duration_ms' => 100],
                ['name' => 'frontend_build', 'status' => 'passed', 'duration_ms' => 100],
            ],
            'items' => [
                ['code' => 'B1', 'checks' => [['name' => 'ok', 'passed' => true, 'message' => null]]],
                ['code' => 'F1', 'checks' => [['name' => 'ok', 'passed' => true, 'message' => null]]],
            ],
        ]);
        $this->assertSame(1, $module->fresh()->checked_version);
    }

    public function test_frontend_checks_screenshots_provisional_label_and_stored_regrade(): void
    {
        Storage::fake('local');
        Queue::fake();

        ['student' => $studentA, 'code' => $codeA] = app(AccessCodeService::class)->createStudent('Alice');
        ['student' => $studentB] = app(AccessCodeService::class)->createStudent('Bob');

        $submission = Submission::factory()->create([
            'student_id' => $studentA->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 80.00,
            'frontend_path' => 'submissions/fe.zip',
            'frontend_auto_score' => 75.00,
            'design_rating' => null,
            'connection_status' => ConnectionStatus::Failed,
        ]);

        Storage::disk('local')->put('screenshots/1/login-desktop.png', 'fake-png');
        $shot = Screenshot::factory()->create([
            'submission_id' => $submission->id,
            'page' => '/login',
            'viewport' => ScreenshotViewport::Desktop,
            'path' => 'screenshots/1/login-desktop.png',
        ]);

        $this->post('/access', ['access_code' => $codeA]);

        $this->get("/submissions/{$submission->id}")
            ->assertOk()
            ->assertSee('Provisional (design not rated yet)')
            ->assertSee('failed')
            ->assertSee('/login');

        // Owner can download screenshot; another student gets 403
        $this->get(route('student.submissions.screenshot', [$submission, $shot]))->assertOk();

        $otherSub = Submission::factory()->create([
            'student_id' => $studentB->id,
            'frontend_path' => 'submissions/fe-b.zip',
            'frontend_auto_score' => null,
        ]);
        $otherShot = Screenshot::factory()->create([
            'submission_id' => $otherSub->id,
            'path' => 'screenshots/1/login-desktop.png',
        ]);
        $this->get(route('student.submissions.screenshot', [$otherSub, $otherShot]))->assertForbidden();

        // Admin can bulk-regrade stored ungraded frontends
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->post('/admin/submissions/regrade-frontends')->assertRedirect();
        Queue::assertPushed(GradeSubmission::class, 1);
    }
}
