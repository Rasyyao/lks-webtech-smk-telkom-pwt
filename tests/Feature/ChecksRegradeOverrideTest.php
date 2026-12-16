<?php

namespace Tests\Feature;

use App\Enums\StageStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TestItemPart;
use App\Jobs\GradeSubmission;
use App\Models\ItemResult;
use App\Models\Module;
use App\Models\StageResult;
use App\Models\Submission;
use App\Models\TestItem;
use App\Models\User;
use App\Services\Students\AccessCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChecksRegradeOverrideTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_checks_page_shows_stages_checks_hints_build_log_and_opens_failed_items(): void
    {
        Storage::fake('local');
        ['student' => $student, 'code' => $code] = app(AccessCodeService::class)->createStudent('Budi');

        $module = Module::factory()->create(['title' => 'Product Catalog']);
        $b1 = TestItem::factory()->create([
            'module_id' => $module->id,
            'part' => TestItemPart::Backend,
            'code' => 'B1',
            'name' => 'Login with valid account',
            'sort_order' => 1,
        ]);
        $b2 = TestItem::factory()->create([
            'module_id' => $module->id,
            'part' => TestItemPart::Backend,
            'code' => 'B2',
            'name' => 'Create product',
            'hint' => 'Check your API Resource fields',
            'sort_order' => 2,
        ]);

        Storage::disk('local')->put('logs/1/backend_build.log', 'Composer installed successfully');

        $submission = Submission::factory()->create([
            'student_id' => $student->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 50.00,
        ]);

        StageResult::factory()->create([
            'submission_id' => $submission->id,
            'stage' => 'backend_build',
            'status' => StageStatus::Passed,
            'duration_ms' => 1500,
            'log_path' => 'logs/1/backend_build.log',
        ]);

        ItemResult::factory()->create([
            'submission_id' => $submission->id,
            'test_item_id' => $b1->id,
            'passed_checks' => 1,
            'checks' => [
                ['name' => 'Status is 200', 'passed' => true, 'message' => null],
            ],
        ]);

        ItemResult::factory()->create([
            'submission_id' => $submission->id,
            'test_item_id' => $b2->id,
            'passed_checks' => 0,
            'checks' => [
                ['name' => 'Returns product name', 'passed' => false, 'message' => 'Expected: "Keyboard". Received: undefined'],
            ],
        ]);

        $this->post('/access', ['access_code' => $code])->assertRedirect('/dashboard');

        $this->get("/submissions/{$submission->id}")
            ->assertOk()
            ->assertSee('Backend build')
            ->assertSee('[B1]')
            ->assertSee('[B2]')
            ->assertSee('Expected: &quot;Keyboard&quot;. Received: undefined', false)
            ->assertSee('Check your API Resource fields')
            ->assertSee('Composer installed successfully')
            ->assertSee('<details open', false);
    }

    public function test_queued_submission_enables_live_polling(): void
    {
        ['student' => $student, 'code' => $code] = app(AccessCodeService::class)->createStudent('Ani');
        $submission = Submission::factory()->create([
            'student_id' => $student->id,
            'status' => SubmissionStatus::Running,
        ]);

        $this->post('/access', ['access_code' => $code]);

        $this->get("/submissions/{$submission->id}")
            ->assertOk()
            ->assertSee('wire:poll.5s', false);
    }

    public function test_admin_can_regrade_keeping_design_rating_and_override(): void
    {
        Queue::fake();
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $submission = Submission::factory()->create([
            'status' => SubmissionStatus::Graded,
            'backend_score' => 80.00,
            'design_rating' => 4,
            'frontend_override' => 85.00,
            'override_reason' => 'Manual FE grade',
            'is_late' => true,
        ]);

        $this->post("/admin/submissions/{$submission->id}/regrade")
            ->assertRedirect("/admin/submissions/{$submission->id}");

        Queue::assertPushed(GradeSubmission::class);

        $submission->refresh();
        $this->assertSame(SubmissionStatus::Queued, $submission->status);
        $this->assertSame(4, $submission->design_rating);
        $this->assertEqualsWithDelta(85.0, (float) $submission->frontend_override, 0.001);
        $this->assertSame('Manual FE grade', $submission->override_reason);
        $this->assertTrue($submission->is_late);
    }

    public function test_admin_score_override_requires_reason_and_updates_score_immediately(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $module = Module::factory()->create(['backend_weight' => 50, 'frontend_weight' => 50]);
        $submission = Submission::factory()->create([
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 80.00,
            'frontend_path' => 'submissions/fe.zip',
        ]);

        // Missing reason -> validation error
        $this->post("/admin/submissions/{$submission->id}/override", [
            'frontend_override' => 90,
            'override_reason' => '',
        ])->assertSessionHasErrors('override_reason');

        // With reason -> saves and updates displayed score immediately (0.5*80 + 0.5*90 = 85.00)
        $this->post("/admin/submissions/{$submission->id}/override", [
            'frontend_override' => 90,
            'override_reason' => 'Manually verified Vue frontend',
        ])->assertRedirect("/admin/submissions/{$submission->id}");

        $this->get("/admin/submissions/{$submission->id}")
            ->assertOk()
            ->assertSee('85.00')
            ->assertSee('90.00')
            ->assertSee('80.00');
    }
}
