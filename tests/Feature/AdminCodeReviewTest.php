<?php

namespace Tests\Feature;

use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Livewire\AdminCodeReview;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\Submission;
use App\Models\SubmissionCodeComment;
use App\Models\User;
use App\Services\Students\AccessCodeService;
use App\Services\Submissions\SubmissionCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class AdminCodeReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_students_cannot_open_code_review_or_download_zip(): void
    {
        Storage::fake('local');

        ['student' => $student, 'code' => $code] = app(AccessCodeService::class)->createStudent('Alvi');
        $module = Module::factory()->create(['status' => ModuleStatus::Published]);
        $zipPath = $this->createZipOnLocalDisk('submissions/s1-backend.zip', [
            'routes/api.php' => "<?php\nRoute::get('/books', fn () => []);",
        ]);

        $submission = Submission::factory()->create([
            'student_id' => $student->id,
            'module_id' => $module->id,
            'backend_path' => $zipPath,
            'status' => SubmissionStatus::Graded,
        ]);

        $this->get("/admin/submissions/{$submission->id}/code")->assertRedirect('/admin/login');
        $this->get("/admin/submissions/{$submission->id}/download/backend")->assertRedirect('/admin/login');

        $this->post('/access', ['access_code' => $code])->assertRedirect();

        $this->get("/admin/submissions/{$submission->id}/code")->assertRedirect('/admin/login');
        $this->get("/admin/submissions/{$submission->id}/download/backend")->assertRedirect('/admin/login');
    }

    public function test_coach_can_browse_zip_tree_read_escaped_code_add_line_notes_and_download_zip(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['name' => 'Coach Rasya']);
        ['student' => $alvi] = app(AccessCodeService::class)->createStudent('Alvi');
        $module = Module::factory()->create(['title' => 'Library API', 'status' => ModuleStatus::Published]);

        $zipPath = $this->createZipOnLocalDisk('submissions/alvi-backend.zip', [
            'routes/api.php' => "<?php\nuse Illuminate\\Support\\Facades\\Route;\nRoute::get('/books', [BookController::class, 'index']);",
            'app/Http/Controllers/BookController.php' => "<?php\nclass BookController {\n    public function index() { return '<script>alert(1)</script>'; }\n}",
            'vendor/autoload.php' => '<?php // ignored vendor',
            '__MACOSX/routes/._api.php' => 'junk',
            '.DS_Store' => 'junk',
        ]);

        $submission = Submission::factory()->create([
            'student_id' => $alvi->id,
            'module_id' => $module->id,
            'backend_path' => $zipPath,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 90.00,
        ]);

        $this->actingAs($admin);

        // Path traversal must return null from service
        $service = app(SubmissionCodeService::class);
        $this->assertNull($service->readFile($submission, 'backend', '../.env'));
        $this->assertNull($service->readFile($submission, 'backend', 'vendor/autoload.php'));

        $this->get("/admin/submissions/{$submission->id}/code")
            ->assertOk()
            ->assertSee('Code Review: Alvi')
            ->assertSee('routes/api.php');

        // Download original ZIP works
        $this->get("/admin/submissions/{$submission->id}/download/backend")
            ->assertOk()
            ->assertDownload("submission-{$submission->id}-backend.zip");

        // Livewire browse, file select, HTML escaping, and inline coach note CRUD
        Livewire::test(AdminCodeReview::class, ['submission' => $submission])
            ->assertSet('selectedPath', 'routes/api.php')
            ->assertSee("Route::get('/books'")
            ->assertDontSee('vendor/autoload.php')
            ->call('selectFile', 'app/Http/Controllers/BookController.php')
            ->assertSee('class BookController')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->call('openCommentBox', 3)
            ->set('commentBody', 'Return a JSON response instead of raw HTML.')
            ->call('saveComment')
            ->assertSee('Return a JSON response instead of raw HTML.');

        $comment = SubmissionCodeComment::query()->first();
        $this->assertNotNull($comment);
        $this->assertSame(3, $comment->line_number);
        $this->assertSame('app/Http/Controllers/BookController.php', $comment->file_path);

        Livewire::test(AdminCodeReview::class, ['submission' => $submission])
            ->call('selectFile', 'app/Http/Controllers/BookController.php')
            ->call('deleteComment', $comment->id)
            ->assertDontSee('Return a JSON response instead of raw HTML.');

        $this->assertDatabaseMissing('submission_code_comments', ['id' => $comment->id]);
    }

    public function test_coach_can_diff_attempts_and_compare_all_students_side_by_side_on_same_file(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        $accessService = app(AccessCodeService::class);
        ['student' => $alvi] = $accessService->createStudent('Alvi');
        ['student' => $neo] = $accessService->createStudent('Neo');
        ['student' => $zayyan] = $accessService->createStudent('Zayyan');

        $module = Module::factory()->create(['title' => 'Book Lending', 'status' => ModuleStatus::Published]);

        $alviAttempt1 = Submission::factory()->create([
            'student_id' => $alvi->id,
            'module_id' => $module->id,
            'backend_path' => $this->createZipOnLocalDisk('submissions/alvi-1.zip', [
                'routes/api.php' => "<?php\nRoute::get('/books', [BookController::class, 'index']);",
                'app/Models/OldModel.php' => '<?php class OldModel {}',
            ]),
            'status' => SubmissionStatus::Graded,
            'backend_score' => 70.00,
        ]);

        $alviAttempt2 = Submission::factory()->create([
            'student_id' => $alvi->id,
            'module_id' => $module->id,
            'backend_path' => $this->createZipOnLocalDisk('submissions/alvi-2.zip', [
                'routes/api.php' => "<?php\nRoute::get('/books', [BookController::class, 'index']);\nRoute::post('/borrows', [BorrowController::class, 'store']);",
                'app/Http/Controllers/BorrowController.php' => '<?php class BorrowController {}',
            ]),
            'status' => SubmissionStatus::Graded,
            'backend_score' => 95.00,
        ]);

        Submission::factory()->create([
            'student_id' => $neo->id,
            'module_id' => $module->id,
            'backend_path' => $this->createZipOnLocalDisk('submissions/neo-1.zip', [
                'routes/api.php' => "<?php\nRoute::apiResource('books', NeoBookController::class);",
            ]),
            'status' => SubmissionStatus::Graded,
            'backend_score' => 88.00,
        ]);

        Submission::factory()->create([
            'student_id' => $zayyan->id,
            'module_id' => $module->id,
            'backend_path' => $this->createZipOnLocalDisk('submissions/zayyan-1.zip', [
                'routes/api.php' => "<?php\nRoute::middleware('auth:sanctum')->get('/books', [ZayyanController::class, 'list']);",
            ]),
            'status' => SubmissionStatus::Graded,
            'backend_score' => 92.00,
        ]);

        $this->actingAs($admin);

        // Git Diff Mode: compares Alvi Attempt 2 against Attempt 1 automatically
        Livewire::test(AdminCodeReview::class, ['submission' => $alviAttempt2])
            ->call('setMode', 'diff')
            ->assertSet('compareTarget', (string) $alviAttempt1->id)
            ->assertSee('routes/api.php')
            ->assertSee('app/Http/Controllers/BorrowController.php')
            ->assertSee('app/Models/OldModel.php')
            ->call('selectFile', 'routes/api.php')
            ->assertSee("Route::post('/borrows'");

        // Compare Students Mode: Alvi, Neo, and Zayyan side-by-side on routes/api.php
        Livewire::test(AdminCodeReview::class, ['submission' => $alviAttempt2])
            ->call('compareStudentsOnCurrentFile')
            ->assertSet('mode', 'students')
            ->assertSet('selectedPath', 'routes/api.php')
            ->assertSee('Alvi')
            ->assertSee('Neo')
            ->assertSee('Zayyan')
            ->assertSee('BorrowController')
            ->assertSee('NeoBookController')
            ->assertSee('ZayyanController')
            ->call('selectFile', 'app/Http/Controllers/BorrowController.php')
            ->assertSee('File not found');
    }

    public function test_coach_can_browse_reference_code_unwrap_finder_zip_and_diff_reference_against_students(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        ['student' => $alvi] = app(AccessCodeService::class)->createStudent('Alvi');
        $module = Module::factory()->create(['title' => 'E-Course API', 'status' => ModuleStatus::Published]);

        // macOS Finder wrapped reference ZIP (reference-backend/ + __MACOSX/)
        $refZipPath = $this->createZipOnLocalDisk("modules/{$module->id}/reference-backend.zip", [
            'reference-backend/composer.json' => '{"name":"ref/backend"}',
            'reference-backend/routes/api.php' => "<?php\nRoute::get('/courses', [RefCourseController::class, 'index']);",
            '__MACOSX/reference-backend/._composer.json' => 'mac-junk',
        ]);

        ModuleFile::factory()->create([
            'module_id' => $module->id,
            'type' => ModuleFileType::ReferenceBackend,
            'path' => $refZipPath,
            'original_name' => 'reference-backend.zip',
        ]);

        $alviSub = Submission::factory()->create([
            'student_id' => $alvi->id,
            'module_id' => $module->id,
            'backend_path' => $this->createZipOnLocalDisk('submissions/alvi-course.zip', [
                'composer.json' => '{"name":"alvi/backend"}',
                'routes/api.php' => "<?php\nRoute::get('/courses', [AlviCourseController::class, 'index']);",
            ]),
            'status' => SubmissionStatus::Graded,
            'backend_score' => 88.00,
        ]);

        $this->actingAs($admin);

        // Reference code page opens cleanly and unwraps reference-backend/routes/api.php -> routes/api.php
        $this->get(route('admin.modules.reference-code', $module))
            ->assertOk()
            ->assertSee('Reference Code: E-Course API');

        Livewire::test(AdminCodeReview::class, ['module' => $module])
            ->assertSet('selectedPath', 'routes/api.php')
            ->assertSee('RefCourseController')
            ->call('setMode', 'diff')
            ->assertSet('compareTarget', (string) $alviSub->id)
            ->assertSee('AlviCourseController')
            ->call('compareStudentsOnCurrentFile')
            ->assertSee('Reference Backend')
            ->assertSee('RefCourseController')
            ->assertSee('AlviCourseController');
    }

    /**
     * @param  array<string, string>  $files
     */
    private function createZipOnLocalDisk(string $relativePath, array $files): string
    {
        Storage::disk('local')->makeDirectory(dirname($relativePath));
        $fullPath = Storage::disk('local')->path($relativePath);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);

        foreach ($files as $entryName => $contents) {
            $zip->addFromString($entryName, $contents);
        }

        $zip->close();

        return $relativePath;
    }
}
