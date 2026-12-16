<?php

namespace Tests\Feature;

use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TestItemPart;
use App\Models\ItemResult;
use App\Models\Module;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\TestItem;
use App\Models\User;
use App\Services\Grading\LeaderboardService;
use App\Services\Grading\ScoreCalculator;
use App\Services\Students\AccessCodeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoachToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_design_rating_applies_85_15_formula_matching_worked_example(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $module = Module::factory()->create(['backend_weight' => 50, 'frontend_weight' => 50]);
        $submission = Submission::factory()->create([
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 84.00,
            'frontend_auto_score' => 72.00,
            'design_rating' => null,
        ]);

        $this->post("/admin/submissions/{$submission->id}/design-rating", [
            'design_rating' => 4,
        ])->assertRedirect("/admin/submissions/{$submission->id}");

        $submission->refresh();
        $this->assertSame(4, $submission->design_rating);
        $this->assertEqualsWithDelta(73.2, app(ScoreCalculator::class)->effectiveFrontendScore($submission), 0.001);
        $this->assertEqualsWithDelta(78.6, app(ScoreCalculator::class)->calculateModuleScore($submission), 0.001);
    }

    public function test_combined_leaderboard_combines_best_backend_and_best_frontend_from_different_submissions(): void
    {
        $service = app(AccessCodeService::class);
        ['student' => $alice] = $service->createStudent('Alice');
        ['student' => $bob] = $service->createStudent('Bob');

        $module = Module::factory()->create([
            'status' => ModuleStatus::Published,
            'backend_weight' => 50,
            'frontend_weight' => 50,
        ]);

        // Alice submission 1: strong backend (90), weak frontend (40)
        Submission::factory()->create([
            'student_id' => $alice->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 90.00,
            'frontend_auto_score' => 40.00,
            'is_late' => false,
        ]);
        // Alice submission 2: weak backend (50), strong frontend (80) -> combined best = 0.5*90 + 0.5*80 = 85.0
        Submission::factory()->create([
            'student_id' => $alice->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 50.00,
            'frontend_auto_score' => 80.00,
            'is_late' => false,
        ]);

        // Bob single submission: 70 / 70 -> combined = 70.0
        Submission::factory()->create([
            'student_id' => $bob->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 70.00,
            'frontend_auto_score' => 70.00,
            'is_late' => false,
        ]);

        $rankings = app(LeaderboardService::class)->combinedRankings($module);

        $this->assertSame(['Alice', 'Bob'], $rankings->pluck('student.name')->all());
        $this->assertEqualsWithDelta(85.0, $rankings[0]['score'], 0.001);
        $this->assertEqualsWithDelta(70.0, $rankings[1]['score'], 0.001);
    }

    public function test_progress_page_student_dashboard_and_csv_pdf_reports_match_and_isolate_one_student_pdf(): void
    {
        $service = app(AccessCodeService::class);
        ['student' => $alice, 'code' => $aliceCode] = $service->createStudent('Alice');
        ['student' => $bob] = $service->createStudent('Bob');

        $module1 = Module::factory()->create(['title' => 'Catalog', 'status' => ModuleStatus::Published, 'backend_weight' => 50, 'frontend_weight' => 50]);
        $module2 = Module::factory()->create(['title' => 'Orders', 'status' => ModuleStatus::Published, 'backend_weight' => 50, 'frontend_weight' => 50]);

        $b1 = TestItem::factory()->create(['module_id' => $module1->id, 'part' => TestItemPart::Backend, 'code' => 'B1', 'name' => 'Create product']);

        $aliceSub = Submission::factory()->create([
            'student_id' => $alice->id,
            'module_id' => $module1->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 80.00,
            'frontend_auto_score' => 60.00,
        ]);
        ItemResult::factory()->create([
            'submission_id' => $aliceSub->id,
            'test_item_id' => $b1->id,
            'passed_checks' => 0,
            'checks' => [['name' => 'Status 201', 'passed' => false, 'message' => 'Got 500']],
        ]);

        Submission::factory()->create([
            'student_id' => $bob->id,
            'module_id' => $module1->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 95.00,
            'frontend_auto_score' => 95.00,
        ]);

        // Student dashboard shows Alice's best score (70.00 for Catalog, 0.00 for Orders) and most-failed B1
        $this->post('/access', ['access_code' => $aliceCode]);
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Best Score per Module')
            ->assertSee('70.00')
            ->assertSee('[B1]')
            ->assertSee('Create product');

        // Admin progress page matches
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->get("/admin/progress?student_id={$alice->id}")
            ->assertOk()
            ->assertSee('70.00')
            ->assertSee('Missed')
            ->assertSee('[B1]');

        // CSV report matches progress scores
        $csvResponse = $this->get("/admin/reports/csv?student_id={$alice->id}");
        $csvResponse->assertOk();
        $this->assertStringContainsString('Alice,Catalog,1,80.00,60.00,70.00,No', (string) $csvResponse->getContent());
        $this->assertStringNotContainsString('Bob', (string) $csvResponse->getContent());

        // One-student PDF contains Alice + coach note, NEVER Bob or Leaderboard
        $onePdf = $this->get("/admin/reports/pdf?student_id={$alice->id}&coach_note=Great+progress");
        $onePdf->assertOk();
        $pdfContent = (string) $onePdf->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfContent);
        $this->assertStringContainsString('Alice', $pdfContent);
        $this->assertStringContainsString('Great progress', $pdfContent);
        $this->assertStringNotContainsString('Bob', $pdfContent);
        $this->assertStringNotContainsString('Leaderboard Ranking', $pdfContent);

        // All-students PDF includes both students AND Leaderboard Ranking
        $allPdf = $this->get('/admin/reports/pdf');
        $allPdf->assertOk();
        $allContent = (string) $allPdf->getContent();
        $this->assertStringContainsString('Leaderboard Ranking', $allContent);
        $this->assertStringContainsString('Alice', $allContent);
        $this->assertStringContainsString('Bob', $allContent);
    }

    public function test_home_page_announcement_appears_at_scheduled_time_and_not_before(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Setting::current()->update([
            'final_deadline_at' => Carbon::create(2027, 1, 17, 21, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $this->put('/admin/event-settings', [
            'event_name' => 'LKS Banyumas',
            'event_at' => '2027-01-18T00:00',
            'final_deadline_at' => '2027-01-17T21:00',
            'announcement' => 'Final representative announced: see coach.',
            'announcement_at' => '2027-01-17T22:00',
        ])->assertRedirect('/admin/event-settings');

        // 1 minute before announcement_at -> NOT shown
        Carbon::setTestNow(Carbon::create(2027, 1, 17, 21, 59, 0, 'Asia/Jakarta')->utc());
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Final representative announced: see coach.');

        // At announcement_at -> shown
        Carbon::setTestNow(Carbon::create(2027, 1, 17, 22, 0, 0, 'Asia/Jakarta')->utc());
        $this->get('/')
            ->assertOk()
            ->assertSee('Final representative announced: see coach.');
    }
}
