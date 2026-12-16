<?php

namespace Tests\Feature;

use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Models\Module;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use App\Services\Grading\LeaderboardService;
use App\Services\Grading\WorkerStatusService;
use App\Services\Students\AccessCodeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaderboardAndWorkerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_students_and_guests_cannot_open_leaderboard(): void
    {
        $this->get('/admin/leaderboard')->assertRedirect('/admin/login');

        ['code' => $code] = app(AccessCodeService::class)->createStudent('Budi');
        $this->post('/access', ['access_code' => $code])->assertRedirect();

        $this->get('/admin/leaderboard')->assertRedirect('/admin/login');
    }

    public function test_backend_leaderboard_ranks_best_score_ignores_late_and_system_error_and_breaks_ties_by_earliest(): void
    {
        $service = app(AccessCodeService::class);
        ['student' => $alice] = $service->createStudent('Alice');
        ['student' => $bob] = $service->createStudent('Bob');
        ['student' => $charlie] = $service->createStudent('Charlie');

        $module = Module::factory()->create(['status' => ModuleStatus::Published, 'title' => 'Module 1']);

        // Alice reaches 90 at 10:00
        Submission::factory()->create([
            'student_id' => $alice->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 90.00,
            'is_late' => false,
            'created_at' => Carbon::create(2026, 12, 20, 10, 0, 0, 'UTC'),
        ]);

        // Bob reaches 90 earlier at 09:00 -> wins tie-breaker over Alice
        Submission::factory()->create([
            'student_id' => $bob->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 90.00,
            'is_late' => false,
            'created_at' => Carbon::create(2026, 12, 20, 9, 0, 0, 'UTC'),
        ]);

        // Charlie has a 100 late submission and a system_error -> both ignored, effective score 0
        Submission::factory()->create([
            'student_id' => $charlie->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 100.00,
            'is_late' => true,
            'created_at' => Carbon::create(2026, 12, 20, 8, 0, 0, 'UTC'),
        ]);
        Submission::factory()->create([
            'student_id' => $charlie->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::SystemError,
            'backend_score' => null,
            'is_late' => false,
            'created_at' => Carbon::create(2026, 12, 20, 8, 30, 0, 'UTC'),
        ]);

        $rankings = app(LeaderboardService::class)->backendRankings($module);

        $this->assertSame(['Bob', 'Alice', 'Charlie'], $rankings->pluck('student.name')->all());
        $this->assertEqualsWithDelta(90.0, $rankings[0]['score'], 0.001);
        $this->assertEqualsWithDelta(90.0, $rankings[1]['score'], 0.001);
        $this->assertEqualsWithDelta(0.0, $rankings[2]['score'], 0.001);

        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->get('/admin/leaderboard')
            ->assertOk()
            ->assertSeeInOrder(['Bob', 'Alice', 'Charlie']);
    }

    public function test_worker_status_shows_online_within_one_minute_and_offline_after(): void
    {
        $workerService = app(WorkerStatusService::class);
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $now = Carbon::create(2026, 12, 20, 10, 0, 0, 'UTC');
        Carbon::setTestNow($now);

        // No heartbeat yet -> Offline
        $this->assertFalse($workerService->status()['online']);
        $this->get('/admin')->assertOk()->assertSee('Offline');

        // Heartbeat recorded -> Online
        $workerService->recordHeartbeat();
        $this->assertTrue($workerService->status()['online']);
        $this->get('/admin')->assertOk()->assertSee('Online');

        // Queue 2 waiting submissions
        Submission::factory()->count(2)->create(['status' => SubmissionStatus::Queued]);
        $this->assertSame(2, $workerService->status()['waiting_count']);

        // 61 seconds later with no new heartbeat -> Offline
        Carbon::setTestNow($now->copy()->addSeconds(61));
        $this->assertFalse($workerService->status()['online']);
        $this->get('/admin')->assertOk()->assertSee('Offline');

        // If a submission is actively running, worker shows Online even if heartbeat is > 60s old
        Setting::current()->update(['worker_last_seen_at' => $now]);
        Submission::factory()->create(['status' => SubmissionStatus::Running]);
        $this->assertTrue($workerService->status()['online']);
    }
}
