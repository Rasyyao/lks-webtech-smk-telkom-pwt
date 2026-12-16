<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Models\Module;
use App\Models\Submission;
use App\Models\User;
use App\Services\Students\AccessCodeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_lists_only_own_submissions_newest_first_with_waiting_for_coach_label(): void
    {
        $service = app(AccessCodeService::class);
        ['student' => $studentA, 'code' => $codeA] = $service->createStudent('Student A');
        ['student' => $studentB] = $service->createStudent('Student B');

        $module1 = Module::factory()->create(['title' => 'Module One']);
        $module2 = Module::factory()->create(['title' => 'Module Two']);

        $older = Submission::factory()->create([
            'student_id' => $studentA->id,
            'module_id' => $module1->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 84.50,
            'frontend_path' => 'submissions/fe.zip',
            'frontend_auto_score' => null,
            'frontend_override' => null,
            'created_at' => Carbon::create(2026, 12, 20, 9, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $newer = Submission::factory()->create([
            'student_id' => $studentA->id,
            'module_id' => $module2->id,
            'status' => SubmissionStatus::Queued,
            'backend_score' => null,
            'frontend_path' => null,
            'created_at' => Carbon::create(2026, 12, 20, 11, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $otherStudentSubmission = Submission::factory()->create([
            'student_id' => $studentB->id,
            'module_id' => $module1->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 99.00,
        ]);

        $moduleCheck = Submission::factory()->create([
            'student_id' => null,
            'module_id' => $module1->id,
            'is_module_check' => true,
        ]);

        $this->post('/access', ['access_code' => $codeA])->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSeeInOrder(["#{$newer->id}", "#{$older->id}"])
            ->assertSee('84.50')
            ->assertSee('Frontend: waiting for coach')
            ->assertSee(route('student.submissions.show', $older))
            ->assertDontSee("#{$otherStudentSubmission->id}")
            ->assertDontSee('99.00')
            ->assertDontSee("#{$moduleCheck->id}");
    }

    public function test_guests_cannot_access_admin_submissions_list(): void
    {
        $this->get('/admin/submissions')->assertRedirect('/admin/login');
    }

    public function test_admin_submissions_list_supports_student_module_status_and_wib_date_filters(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $service = app(AccessCodeService::class);
        ['student' => $studentA] = $service->createStudent('Alice');
        ['student' => $studentB] = $service->createStudent('Bob');

        $module1 = Module::factory()->create(['title' => 'Catalog API']);
        $module2 = Module::factory()->create(['title' => 'Auth Portal']);

        $sub1 = Submission::factory()->create([
            'student_id' => $studentA->id,
            'module_id' => $module1->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 90.00,
            'frontend_path' => 'submissions/fe1.zip',
            'created_at' => Carbon::create(2026, 12, 20, 23, 30, 0, 'Asia/Jakarta')->utc(),
        ]);

        $sub2 = Submission::factory()->create([
            'student_id' => $studentB->id,
            'module_id' => $module2->id,
            'status' => SubmissionStatus::SystemError,
            'created_at' => Carbon::create(2026, 12, 21, 0, 30, 0, 'Asia/Jakarta')->utc(),
        ]);

        $moduleCheck = Submission::factory()->create([
            'student_id' => null,
            'module_id' => $module1->id,
            'is_module_check' => true,
        ]);

        // Unfiltered shows both student submissions newest first, excludes module check
        $this->get('/admin/submissions')
            ->assertOk()
            ->assertSeeInOrder(["#{$sub2->id}", "#{$sub1->id}"])
            ->assertSee('Frontend: waiting for coach')
            ->assertDontSee("#{$moduleCheck->id}");

        // Filter by student
        $this->get("/admin/submissions?student_id={$studentA->id}")
            ->assertOk()
            ->assertSee("#{$sub1->id}")
            ->assertDontSee("#{$sub2->id}");

        // Filter by module
        $this->get("/admin/submissions?module_id={$module2->id}")
            ->assertOk()
            ->assertSee("#{$sub2->id}")
            ->assertDontSee("#{$sub1->id}");

        // Filter by status
        $this->get('/admin/submissions?status=system_error')
            ->assertOk()
            ->assertSee("#{$sub2->id}")
            ->assertDontSee("#{$sub1->id}");

        // Filter by WIB date (2026-12-20 WIB includes 23:30 WIB, excludes 2026-12-21 00:30 WIB)
        $this->get('/admin/submissions?date=2026-12-20')
            ->assertOk()
            ->assertSee("#{$sub1->id}")
            ->assertDontSee("#{$sub2->id}");
    }
}
