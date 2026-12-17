<?php

namespace Tests\Feature;

use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Models\Module;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use App\Services\Students\AccessCodeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_coach_dashboard_shows_recent_submissions_standings_schedule_and_attention_counts(): void
    {
        $now = Carbon::create(2026, 12, 20, 4, 0, 0, 'UTC'); // 11:00 WIB
        Carbon::setTestNow($now);

        Setting::current()->update([
            'event_name' => 'LKS Banyumas',
            'event_at' => Carbon::create(2027, 1, 17, 14, 0, 0, 'UTC'),
            'final_deadline_at' => Carbon::create(2027, 1, 17, 14, 0, 0, 'UTC'),
            'worker_last_seen_at' => $now,
        ]);

        $accessService = app(AccessCodeService::class);
        ['student' => $siti] = $accessService->createStudent('Siti Rahma');
        ['student' => $budi] = $accessService->createStudent('Budi Santoso');

        $ongoing = Module::factory()->create([
            'title' => 'Inventory REST API',
            'status' => ModuleStatus::Published,
            'opens_at' => $now->copy()->subHours(2),
            'closes_at' => $now->copy()->addHours(4),
        ]);

        $upcoming = Module::factory()->create([
            'title' => 'Checkout Storefront',
            'status' => ModuleStatus::Published,
            'opens_at' => $now->copy()->addDay(),
            'closes_at' => $now->copy()->addDays(2),
        ]);

        $gradedSubmission = Submission::factory()->create([
            'student_id' => $siti->id,
            'module_id' => $ongoing->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 92.00,
            'frontend_path' => 'submissions/fe.zip',
            'frontend_auto_score' => 80.00,
            'design_rating' => null,
            'is_late' => false,
            'created_at' => $now->copy()->subMinutes(15),
        ]);

        Submission::factory()->create([
            'student_id' => $budi->id,
            'module_id' => $ongoing->id,
            'status' => SubmissionStatus::SystemError,
            'is_late' => false,
            'created_at' => $now->copy()->subMinutes(5),
        ]);

        $admin = User::factory()->create();
        $this->actingAs($admin);

        $response = $this->get('/admin');
        $response->assertOk()
            ->assertSee('Coach Dashboard')
            ->assertSee('Inventory REST API')
            ->assertSee('Checkout Storefront')
            ->assertSee('Siti Rahma')
            ->assertSee('Budi Santoso')
            ->assertSee(route('admin.submissions.show', $gradedSubmission))
            ->assertSee('1 unrated frontends, 1 system errors')
            ->assertSee('92.0')
            ->assertSee('Online');

        $this->assertStringNotContainsString('—', $response->getContent());
        $this->assertStringNotContainsString('&mdash;', $response->getContent());
    }

    public function test_all_redesigned_pages_render_without_em_dashes(): void
    {
        $now = Carbon::create(2026, 12, 20, 4, 0, 0, 'UTC');
        Carbon::setTestNow($now);

        ['student' => $student, 'code' => $code] = app(AccessCodeService::class)->createStudent('Rani');
        $module = Module::factory()->create([
            'title' => 'Catalog Module',
            'status' => ModuleStatus::Published,
            'opens_at' => $now->copy()->subHour(),
            'closes_at' => $now->copy()->addHours(5),
        ]);
        $submission = Submission::factory()->create([
            'student_id' => $student->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 85.00,
        ]);

        $publicAndStudentRoutes = [
            '/',
            '/access',
            '/admin/login',
        ];

        foreach ($publicAndStudentRoutes as $uri) {
            $html = $this->get($uri)->assertOk()->getContent();
            $this->assertStringNotContainsString('—', $html, "Em dash found on {$uri}");
            $this->assertStringNotContainsString('&mdash;', $html, "&mdash; found on {$uri}");
        }

        $this->post('/access', ['access_code' => $code])->assertRedirect();
        foreach (['/dashboard', '/submissions/'.$submission->id] as $uri) {
            $html = $this->get($uri)->assertOk()->getContent();
            $this->assertStringNotContainsString('—', $html, "Em dash found on {$uri}");
            $this->assertStringNotContainsString('&mdash;', $html, "&mdash; found on {$uri}");
        }

        $admin = User::factory()->create();
        $this->actingAs($admin);

        $adminRoutes = [
            '/admin',
            '/admin/students',
            '/admin/students/create',
            '/admin/students/'.$student->id.'/edit',
            '/admin/modules',
            '/admin/modules/create',
            '/admin/modules/'.$module->id.'/edit',
            '/admin/submissions',
            '/admin/submissions/'.$submission->id,
            '/admin/submissions/'.$submission->id.'/code',
            '/admin/leaderboard',
            '/admin/progress',
            '/admin/reports',
            '/admin/event-settings',
            '/admin/timeline',
            '/admin/worker',
        ];

        foreach ($adminRoutes as $uri) {
            $html = $this->get($uri)->assertOk()->getContent();
            $this->assertStringNotContainsString('—', $html, "Em dash found on {$uri}");
            $this->assertStringNotContainsString('&mdash;', $html, "&mdash; found on {$uri}");
        }
    }
}
