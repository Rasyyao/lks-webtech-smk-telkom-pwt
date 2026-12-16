<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\Student;
use App\Models\Submission;
use App\Models\User;
use App\Services\Students\AccessCodeService;
use App\Services\Students\StudentSessionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class StudentAccessCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        RateLimiter::clear('student-access:127.0.0.1');

        parent::tearDown();
    }

    public function test_guests_can_browse_home_but_are_redirected_from_protected_student_pages(): void
    {
        $submission = Submission::factory()->create();

        $this->get('/')->assertOk();
        $this->get('/dashboard')->assertRedirect('/access');
        $this->get("/submissions/{$submission->id}")->assertRedirect('/access');
    }

    public function test_valid_access_code_remembers_for_30_days_and_redirects_to_intended_url(): void
    {
        $service = app(AccessCodeService::class);
        ['student' => $student, 'code' => $code] = $service->createStudent('Budi Santoso');

        // Hit /dashboard first so intended URL is stored
        $this->get('/dashboard')->assertRedirect('/access');

        $response = $this->post('/access', [
            'access_code' => strtolower($code),
        ]);

        $response
            ->assertRedirect('/dashboard')
            ->assertCookie(StudentSessionService::COOKIE_NAME);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Not you?');
    }

    public function test_remembered_cookie_restores_session_and_not_you_clears_it(): void
    {
        $service = app(AccessCodeService::class);
        ['student' => $student, 'code' => $code] = $service->createStudent('Ani Wijaya');

        $payload = json_encode([
            'id' => $student->id,
            'version' => $student->code_version,
        ], JSON_THROW_ON_ERROR);

        // Fresh session, cookie only -> restores access
        $this->withCookie(StudentSessionService::COOKIE_NAME, $payload)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Ani Wijaya');

        // "Not you?" clears session and expires cookie
        $this->post('/access/logout')
            ->assertRedirect('/')
            ->assertCookieExpired(StudentSessionService::COOKIE_NAME);

        $this->withCookie(StudentSessionService::COOKIE_NAME, '')
            ->get('/dashboard')
            ->assertRedirect('/access');
    }

    public function test_blocks_after_five_wrong_attempts_in_one_minute(): void
    {
        $service = app(AccessCodeService::class);
        ['code' => $validCode] = $service->createStudent('Citra Dewi');

        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'UTC'));

        for ($i = 0; $i < 5; $i++) {
            $this->post('/access', ['access_code' => 'WRONG999'])
                ->assertSessionHasErrors('access_code');
        }

        // 6th attempt is blocked even with a valid code
        $this->post('/access', ['access_code' => $validCode])
            ->assertSessionHasErrors('access_code');

        $this->get('/dashboard')->assertRedirect('/access');

        // After 61 seconds, valid code succeeds again
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 1, 1, 'UTC'));

        $this->post('/access', ['access_code' => $validCode])
            ->assertRedirect('/dashboard');
    }

    public function test_inactive_student_code_is_rejected(): void
    {
        $service = app(AccessCodeService::class);
        ['code' => $code] = $service->createStudent('Inactive Student', isActive: false);

        $this->post('/access', ['access_code' => $code])
            ->assertSessionHasErrors('access_code');

        $this->get('/dashboard')->assertRedirect('/access');
    }

    public function test_replacing_access_code_immediately_ends_old_sessions_and_cookies(): void
    {
        $service = app(AccessCodeService::class);
        ['student' => $student, 'code' => $oldCode] = $service->createStudent('Dedi Kurniawan');

        $this->post('/access', ['access_code' => $oldCode])
            ->assertRedirect('/dashboard');

        $this->get('/dashboard')->assertOk();

        // Admin replaces the code -> code_version bumps 1 -> 2
        $newCode = $service->replaceCode($student);

        // Old session is immediately rejected
        $this->get('/dashboard')->assertRedirect('/access');

        // Old cookie payload with version 1 is also rejected
        $oldCookie = json_encode(['id' => $student->id, 'version' => 1], JSON_THROW_ON_ERROR);
        $this->withCookie(StudentSessionService::COOKIE_NAME, $oldCookie)
            ->get('/dashboard')
            ->assertRedirect('/access');

        // Old code no longer works
        $this->post('/access', ['access_code' => $oldCode])
            ->assertSessionHasErrors('access_code');

        // New code works
        $this->post('/access', ['access_code' => $newCode])
            ->assertRedirect('/dashboard');
    }

    public function test_student_cannot_open_another_students_submission_or_module_check(): void
    {
        $service = app(AccessCodeService::class);
        ['student' => $studentA, 'code' => $codeA] = $service->createStudent('Student A');
        ['student' => $studentB] = $service->createStudent('Student B');

        $module = Module::factory()->create(['title' => 'Product Catalog']);

        $submissionA = Submission::factory()->create([
            'student_id' => $studentA->id,
            'module_id' => $module->id,
        ]);

        $submissionB = Submission::factory()->create([
            'student_id' => $studentB->id,
            'module_id' => $module->id,
        ]);

        $moduleCheck = Submission::factory()->create([
            'student_id' => null,
            'module_id' => $module->id,
            'is_module_check' => true,
        ]);

        // Sign in as Student A
        $this->post('/access', ['access_code' => $codeA])
            ->assertRedirect('/dashboard');

        // Can view own submission
        $this->get("/submissions/{$submissionA->id}")
            ->assertOk()
            ->assertSee("Submission #{$submissionA->id}");

        // Cannot view Student B's submission by changing the URL
        $this->get("/submissions/{$submissionB->id}")
            ->assertForbidden();

        // Cannot view internal module check submission
        $this->get("/submissions/{$moduleCheck->id}")
            ->assertForbidden();

        // Admin can view any submission
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->get("/submissions/{$submissionB->id}")->assertOk();
        $this->get("/submissions/{$moduleCheck->id}")->assertOk();
    }
}
