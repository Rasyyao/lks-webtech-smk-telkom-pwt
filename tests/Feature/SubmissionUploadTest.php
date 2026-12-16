<?php

namespace Tests\Feature;

use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Models\Module;
use App\Models\Student;
use App\Models\Submission;
use App\Services\Students\AccessCodeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class SubmissionUploadTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        foreach ($this->tempFiles as $file) {
            if (file_exists($file)) {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function makeZip(array $entries, string $name = 'upload.zip', ?string $symlinkEntry = null): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'lks_zip_');
        $zipPath = $path.'.zip';
        @unlink($path);
        $this->tempFiles[] = $zipPath;

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE));

        foreach ($entries as $entryName => $content) {
            $zip->addFromString($entryName, $content);
        }

        if ($symlinkEntry !== null) {
            $zip->addFromString($symlinkEntry, '/etc/passwd');
            $index = $zip->locateName($symlinkEntry);
            $zip->setExternalAttributesIndex($index, ZipArchive::OPSYS_UNIX, 0120777 << 16);
        }

        $zip->close();

        return new UploadedFile($zipPath, $name, 'application/zip', null, true);
    }

    private function signInStudent(string $name = 'Budi Santoso'): Student
    {
        ['student' => $student, 'code' => $code] = app(AccessCodeService::class)->createStudent($name);

        $this->post('/access', ['access_code' => $code])->assertRedirect('/dashboard');

        return $student;
    }

    private function createOpenModule(): Module
    {
        return Module::factory()->create([
            'status' => ModuleStatus::Published,
            'opens_at' => Carbon::create(2026, 12, 20, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 20, 17, 0, 0, 'Asia/Jakarta')->utc(),
            'version' => 2,
        ]);
    }

    public function test_guest_without_access_code_is_redirected_to_access(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta')->utc());
        $module = $this->createOpenModule();

        $this->post("/modules/{$module->id}/submissions")
            ->assertRedirect('/access');
    }

    public function test_student_can_submit_valid_backend_and_frontend_zips_as_queued(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta')->utc());

        $student = $this->signInStudent();
        $module = $this->createOpenModule();

        $backendZip = $this->makeZip([
            'composer.json' => '{}',
            'composer.lock' => '{}',
            'artisan' => '#!/usr/bin/env php',
        ], 'backend.zip');

        $frontendZip = $this->makeZip([
            'package.json' => '{}',
            'package-lock.json' => '{}',
        ], 'frontend.zip');

        $response = $this->post("/modules/{$module->id}/submissions", [
            'backend_zip' => $backendZip,
            'frontend_zip' => $frontendZip,
        ]);

        $submission = Submission::query()->first();
        $this->assertNotNull($submission);
        $response->assertRedirect(route('student.submissions.show', $submission));

        $this->assertSame($student->id, $submission->student_id);
        $this->assertSame($module->id, $submission->module_id);
        $this->assertSame(2, $submission->module_version);
        $this->assertSame(SubmissionStatus::Queued, $submission->status);
        $this->assertFalse($submission->is_late);
        $this->assertNotNull($submission->backend_path);
        $this->assertNotNull($submission->frontend_path);
        Storage::disk('local')->assertExists($submission->backend_path);
        Storage::disk('local')->assertExists($submission->frontend_path);
    }

    public function test_rejects_unsafe_zip_paths_and_symlinks(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta')->utc());

        $this->signInStudent();
        $module = $this->createOpenModule();

        // Path traversal (..)
        $traversalZip = $this->makeZip([
            'composer.json' => '{}',
            'composer.lock' => '{}',
            'artisan' => '#!/usr/bin/env php',
            '../evil.php' => '<?php',
        ]);

        $this->post("/modules/{$module->id}/submissions", ['backend_zip' => $traversalZip])
            ->assertSessionHasErrors('backend_zip');

        // Absolute path
        $absoluteZip = $this->makeZip([
            'composer.json' => '{}',
            'composer.lock' => '{}',
            'artisan' => '#!/usr/bin/env php',
            '/etc/evil' => 'nope',
        ]);

        $this->post("/modules/{$module->id}/submissions", ['backend_zip' => $absoluteZip])
            ->assertSessionHasErrors('backend_zip');

        // Symlink
        $symlinkZip = $this->makeZip([
            'composer.json' => '{}',
            'composer.lock' => '{}',
            'artisan' => '#!/usr/bin/env php',
        ], symlinkEntry: 'link.txt');

        $this->post("/modules/{$module->id}/submissions", ['backend_zip' => $symlinkZip])
            ->assertSessionHasErrors('backend_zip');

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_rejects_missing_lock_files_vendor_node_modules_and_env(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta')->utc());

        $this->signInStudent();
        $module = $this->createOpenModule();

        // Missing composer.lock
        $missingLock = $this->makeZip([
            'composer.json' => '{}',
            'artisan' => '#!/usr/bin/env php',
        ]);
        $this->post("/modules/{$module->id}/submissions", ['backend_zip' => $missingLock])
            ->assertSessionHasErrors('backend_zip');

        // Included vendor/
        $withVendor = $this->makeZip([
            'composer.json' => '{}',
            'composer.lock' => '{}',
            'artisan' => '#!/usr/bin/env php',
            'vendor/autoload.php' => '<?php',
        ]);
        $this->post("/modules/{$module->id}/submissions", ['backend_zip' => $withVendor])
            ->assertSessionHasErrors('backend_zip');

        // Included .env
        $withEnv = $this->makeZip([
            'composer.json' => '{}',
            'composer.lock' => '{}',
            'artisan' => '#!/usr/bin/env php',
            '.env' => 'APP_KEY=secret',
        ]);
        $this->post("/modules/{$module->id}/submissions", ['backend_zip' => $withEnv])
            ->assertSessionHasErrors('backend_zip');

        // Frontend missing package-lock.json
        $feMissingLock = $this->makeZip([
            'package.json' => '{}',
        ]);
        $this->post("/modules/{$module->id}/submissions", ['frontend_zip' => $feMissingLock])
            ->assertSessionHasErrors('frontend_zip');

        // Frontend with node_modules/
        $feWithNodeModules = $this->makeZip([
            'package.json' => '{}',
            'package-lock.json' => '{}',
            'node_modules/vue/index.js' => '',
        ]);
        $this->post("/modules/{$module->id}/submissions", ['frontend_zip' => $feWithNodeModules])
            ->assertSessionHasErrors('frontend_zip');

        $this->assertDatabaseCount('submissions', 0);
    }

    public function test_allows_only_one_queued_or_running_submission_per_student(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta')->utc());

        $student = $this->signInStudent();
        $module = $this->createOpenModule();

        $existing = Submission::factory()->create([
            'student_id' => $student->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Queued,
        ]);

        $backendZip = $this->makeZip([
            'composer.json' => '{}',
            'composer.lock' => '{}',
            'artisan' => '#!/usr/bin/env php',
        ]);

        $this->post("/modules/{$module->id}/submissions", ['backend_zip' => $backendZip])
            ->assertSessionHasErrors('backend_zip');

        $this->assertDatabaseCount('submissions', 1);

        // Once graded, student can submit again
        $existing->update(['status' => SubmissionStatus::Graded]);

        $backendZip2 = $this->makeZip([
            'composer.json' => '{}',
            'composer.lock' => '{}',
            'artisan' => '#!/usr/bin/env php',
        ]);

        $this->post("/modules/{$module->id}/submissions", ['backend_zip' => $backendZip2])
            ->assertRedirect();

        $this->assertDatabaseCount('submissions', 2);
    }

    public function test_submission_after_closing_time_is_marked_late_and_unopened_module_returns_404(): void
    {
        Storage::fake('local');
        $this->signInStudent();

        // After closes_at -> accepted as late
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 18, 0, 0, 'Asia/Jakarta')->utc());
        $openModule = $this->createOpenModule();

        $backendZip = $this->makeZip([
            'composer.json' => '{}',
            'composer.lock' => '{}',
            'artisan' => '#!/usr/bin/env php',
        ]);

        $this->post("/modules/{$openModule->id}/submissions", ['backend_zip' => $backendZip])
            ->assertRedirect();

        $submission = Submission::query()->first();
        $this->assertNotNull($submission);
        $this->assertTrue($submission->is_late);

        // Unopened future module -> 404
        $futureModule = Module::factory()->create([
            'status' => ModuleStatus::Published,
            'opens_at' => Carbon::create(2026, 12, 25, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 25, 17, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $submission->update(['status' => SubmissionStatus::Graded]);

        $backendZip2 = $this->makeZip([
            'composer.json' => '{}',
            'composer.lock' => '{}',
            'artisan' => '#!/usr/bin/env php',
        ]);

        $this->post("/modules/{$futureModule->id}/submissions", ['backend_zip' => $backendZip2])
            ->assertNotFound();
    }
}
