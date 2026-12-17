<?php

namespace Tests\Feature;

use App\Enums\ConnectionStatus;
use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Enums\StageStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TestItemPart;
use App\Jobs\GradeSubmission;
use App\Livewire\AdminWorkerMonitor;
use App\Models\ItemResult;
use App\Models\Module;
use App\Models\Setting;
use App\Models\StageResult;
use App\Models\Submission;
use App\Models\TestItem;
use App\Models\User;
use App\Support\TerminalLogFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminWorkerMonitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_open_worker_monitor(): void
    {
        $this->get('/admin/worker')->assertRedirect('/admin/login');
    }

    public function test_coach_can_track_module_checks_view_terminal_logs_and_cancel_or_requeue_runs(): void
    {
        Storage::fake('local');
        Queue::fake();

        $admin = User::factory()->create();
        $module = Module::factory()->create(['title' => 'Book Lending', 'status' => ModuleStatus::Draft]);

        $moduleCheck = Submission::factory()->create([
            'student_id' => null,
            'module_id' => $module->id,
            'module_version' => 1,
            'is_module_check' => true,
            'status' => SubmissionStatus::Queued,
            'current_stage' => null,
        ]);

        Storage::disk('local')->put(
            "logs/{$moduleCheck->id}/terminal.log",
            "[11:15:02 WIB] === Grading run #{$moduleCheck->id} started ===\n[11:15:03 WIB] Running composer install",
        );

        $this->actingAs($admin);

        $this->get('/admin/worker')
            ->assertOk()
            ->assertSee('Worker &amp; Grading Monitor', false)
            ->assertSee('Offline')
            ->assertSee('php artisan queue:work --tries=1 --timeout=1320');

        Livewire::test(AdminWorkerMonitor::class, ['initialRunId' => $moduleCheck->id])
            ->assertSee('Module Check')
            ->assertSee('Book Lending')
            ->assertSee('Running composer install')
            ->call('cancelQueuedRun', $moduleCheck->id);

        $this->assertSame(SubmissionStatus::Rejected, $moduleCheck->fresh()->status);

        Livewire::test(AdminWorkerMonitor::class, ['initialRunId' => $moduleCheck->id])
            ->call('requeueRun', $moduleCheck->id);

        $this->assertSame(SubmissionStatus::Queued, $moduleCheck->fresh()->status);
        Queue::assertPushed(GradeSubmission::class, fn (GradeSubmission $job): bool => $job->submissionId === $moduleCheck->id);
    }

    public function test_worker_monitor_displays_scores_endpoint_results_formatted_terminal_and_publish_readiness(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        Setting::query()->create([
            'event_name' => 'LKS Banyumas',
            'event_starts_at' => now()->addDays(20),
            'final_deadline_at' => now()->addDays(15),
        ]);

        $module = Module::factory()->create([
            'title' => 'E-Course API',
            'status' => ModuleStatus::Draft,
            'version' => 2,
            'checked_version' => 2,
            'backend_weight' => 100,
            'frontend_weight' => 0,
            'opens_at' => now()->addHour(),
            'closes_at' => now()->addDays(5),
        ]);

        $itemB1 = TestItem::factory()->create([
            'module_id' => $module->id,
            'part' => TestItemPart::Backend,
            'code' => 'B1',
            'name' => 'Login returns bearer token',
            'weight' => 10,
            'expected_checks' => 2,
            'sort_order' => 1,
        ]);

        $itemB2 = TestItem::factory()->create([
            'module_id' => $module->id,
            'part' => TestItemPart::Backend,
            'code' => 'B2',
            'name' => 'List published courses',
            'weight' => 10,
            'expected_checks' => 1,
            'sort_order' => 2,
        ]);

        $moduleCheck = Submission::factory()->create([
            'student_id' => null,
            'module_id' => $module->id,
            'module_version' => 2,
            'is_module_check' => true,
            'backend_path' => 'modules/1/ref-be.zip',
            'frontend_path' => null,
            'status' => SubmissionStatus::Graded,
            'current_stage' => 'finish',
            'backend_score' => 100.00,
            'connection_status' => ConnectionStatus::Skipped,
        ]);

        StageResult::query()->create([
            'submission_id' => $moduleCheck->id,
            'stage' => 'endpoint_test',
            'status' => StageStatus::Passed,
            'duration_ms' => 2592,
            'log_path' => "logs/{$moduleCheck->id}/endpoint_test.log",
        ]);

        Storage::disk('local')->put(
            "logs/{$moduleCheck->id}/endpoint_test.log",
            "Executed 2 Postman v2.1 requests against http://127.0.0.1:8100/api\nSummary: 2/2 items passed, 0 failed",
        );

        Storage::disk('local')->put(
            "logs/{$moduleCheck->id}/terminal.log",
            "[11:55:46 WIB] === Grading run #{$moduleCheck->id} started ===\n[11:55:52 WIB] {\"event\":\"stage\",\"name\":\"endpoint_test\",\"status\":\"passed\",\"duration_ms\":2592}",
        );

        ItemResult::query()->create([
            'submission_id' => $moduleCheck->id,
            'test_item_id' => $itemB1->id,
            'passed_checks' => 2,
            'checks' => [
                ['name' => 'Status 200', 'passed' => true, 'message' => null],
                ['name' => 'Token present', 'passed' => true, 'message' => null],
            ],
        ]);

        ItemResult::query()->create([
            'submission_id' => $moduleCheck->id,
            'test_item_id' => $itemB2->id,
            'passed_checks' => 1,
            'checks' => [
                ['name' => 'Returns courses array', 'passed' => true, 'message' => null],
            ],
        ]);

        $this->actingAs($admin);

        // Default tab for graded runs with items is 'results'
        Livewire::test(AdminWorkerMonitor::class, ['initialRunId' => $moduleCheck->id])
            ->assertSet('activeTab', 'results')
            ->assertSee('100.00')
            ->assertSee('2/2 items')
            ->assertSee('Login returns bearer token')
            ->assertSee('List published courses')
            ->assertSee('Ready to publish')
            ->assertSee('Publish module now')
            ->set('checkSearch', 'bearer')
            ->assertSee('Login returns bearer token')
            ->assertDontSee('List published courses')
            ->call('setTab', 'terminal')
            ->assertSee('endpoint_test')
            ->assertSee('2,592 ms')
            ->call('setTab', 'stage_logs')
            ->assertSee('Summary: 2/2 items passed, 0 failed');

        // Verify TerminalLogFormatter parses stage JSON events cleanly
        $parsed = TerminalLogFormatter::parse(
            '[11:55:52 WIB] {"event":"stage","name":"endpoint_test","status":"passed","duration_ms":2592}',
        );
        $this->assertCount(1, $parsed);
        $this->assertSame('stage', $parsed[0]['type']);
        $this->assertSame('endpoint_test', $parsed[0]['stage']);
        $this->assertSame(2592, $parsed[0]['duration_ms']);
    }

    public function test_publish_readiness_surfaces_missing_playwright_and_schedule_blockers(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        $module = Module::factory()->create([
            'title' => 'E-Course Fullstack',
            'status' => ModuleStatus::Draft,
            'version' => 1,
            'checked_version' => null,
            'opens_at' => null,
            'closes_at' => null,
        ]);

        $module->files()->create([
            'type' => ModuleFileType::ReferenceFrontend,
            'path' => 'modules/1/ref-fe.zip',
            'original_name' => 'reference-frontend.zip',
        ]);

        $check = Submission::factory()->create([
            'student_id' => null,
            'module_id' => $module->id,
            'module_version' => 1,
            'is_module_check' => true,
            'backend_path' => 'modules/1/ref-be.zip',
            'frontend_path' => 'modules/1/ref-fe.zip',
            'status' => SubmissionStatus::Graded,
            'backend_score' => 100.00,
            'frontend_auto_score' => null,
            'connection_status' => ConnectionStatus::Skipped,
        ]);

        StageResult::query()->create([
            'submission_id' => $check->id,
            'stage' => 'connection_test',
            'status' => StageStatus::Skipped,
            'duration_ms' => 500,
            'log_path' => "logs/{$check->id}/connection_test.log",
        ]);

        Storage::disk('local')->put(
            "logs/{$check->id}/connection_test.log",
            'Playwright not installed locally; connection test skipped.',
        );

        $this->actingAs($admin);

        $this->get("/admin/modules/{$module->id}/edit")
            ->assertOk()
            ->assertSee('Publish Readiness (v1)')
            ->assertSee('Playwright is not installed in grader/')
            ->assertSee('Set both Opens at and Closes at in Edit Module');
    }
}
