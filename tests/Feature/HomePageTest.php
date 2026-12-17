<?php

namespace Tests\Feature;

use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Enums\SubmissionStatus;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\Setting;
use App\Models\Submission;
use App\Services\Students\AccessCodeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_visitor_sees_event_countdown_and_final_deadline_using_server_time(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 1, 16, 0, 0, 0, 'Asia/Jakarta')->utc());

        Setting::current()->update([
            'event_name' => 'LKS Banyumas',
            'event_at' => Carbon::create(2027, 1, 18, 0, 0, 0, 'Asia/Jakarta')->utc(),
            'final_deadline_at' => Carbon::create(2027, 1, 17, 21, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        // 2 days = 172800 seconds
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('LKS Banyumas')
            ->assertSee('data-remaining-seconds="172800"', false)
            ->assertSee('17 January 2027, 21:00 WIB')
            ->assertDontSee('Date.now()');

        // Updating event_at in Setting immediately changes the countdown on the home page
        Setting::current()->update([
            'event_at' => Carbon::create(2027, 1, 19, 0, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        // 3 days = 259200 seconds
        $this->get('/')
            ->assertOk()
            ->assertSee('data-remaining-seconds="259200"', false);
    }

    public function test_event_countdown_shows_started_message_after_event_time(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 1, 18, 8, 0, 0, 'Asia/Jakarta')->utc());

        Setting::current()->update([
            'event_name' => 'LKS Banyumas',
            'event_at' => Carbon::create(2027, 1, 18, 0, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('LKS Banyumas has started')
            ->assertSee('data-remaining-seconds="0"', false);
    }

    public function test_visitor_sees_ongoing_module_and_can_download_public_files_without_login(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta')->utc());

        $module = Module::factory()->create([
            'title' => 'Product Catalog',
            'description' => 'Build the product catalog app.',
            'status' => ModuleStatus::Published,
            'opens_at' => Carbon::create(2026, 12, 20, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 20, 17, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $publicTypes = [
            [ModuleFileType::Soal, 'soal.pdf'],
            [ModuleFileType::Media, 'media.zip'],
            [ModuleFileType::Dump, 'dump.sql'],
            [ModuleFileType::PublicCollection, 'public.postman.json'],
        ];

        $privateTypes = [
            [ModuleFileType::Collection, 'secret-tests.postman.json'],
            [ModuleFileType::PlaywrightSpec, 'secret.spec.ts'],
            [ModuleFileType::ReferenceBackend, 'ref-backend.zip'],
            [ModuleFileType::ReferenceFrontend, 'ref-frontend.zip'],
        ];

        $publicFiles = [];
        foreach ($publicTypes as [$type, $name]) {
            $path = "modules/{$module->id}/{$name}";
            Storage::disk('local')->put($path, "content-of-{$name}");
            $publicFiles[$name] = ModuleFile::factory()->create([
                'module_id' => $module->id,
                'type' => $type,
                'path' => $path,
                'original_name' => $name,
            ]);
        }

        $privateFiles = [];
        foreach ($privateTypes as [$type, $name]) {
            $path = "modules/{$module->id}/{$name}";
            Storage::disk('local')->put($path, "secret-{$name}");
            $privateFiles[$name] = ModuleFile::factory()->create([
                'module_id' => $module->id,
                'type' => $type,
                'path' => $path,
                'original_name' => $name,
            ]);
        }

        $home = $this->get('/');
        $home
            ->assertOk()
            ->assertSee('Product Catalog')
            ->assertSee('Build the product catalog app.')
            ->assertSee('20 December 2026, 17:00 WIB');

        foreach ($publicFiles as $name => $file) {
            $home->assertSee($name);
            $this->get(route('modules.files.download', ['module' => $module, 'file' => $file]))
                ->assertOk()
                ->assertDownload($name);
        }

        foreach ($privateFiles as $name => $file) {
            $home->assertDontSee($name);
            $this->get(route('modules.files.download', ['module' => $module, 'file' => $file]))
                ->assertNotFound();
        }
    }

    public function test_unopened_module_shows_only_next_opening_time_without_title_and_files_return_404(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 20, 0, 0, 'Asia/Jakarta')->utc());

        $futureModule = Module::factory()->create([
            'title' => 'Top Secret Tomorrow Module',
            'description' => 'Should not be visible before opening.',
            'status' => ModuleStatus::Published,
            'opens_at' => Carbon::create(2026, 12, 20, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 20, 17, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $futurePath = "modules/{$futureModule->id}/soal.pdf";
        Storage::disk('local')->put($futurePath, 'future-soal');
        $futureSoal = ModuleFile::factory()->create([
            'module_id' => $futureModule->id,
            'type' => ModuleFileType::Soal,
            'path' => $futurePath,
            'original_name' => 'soal.pdf',
        ]);

        $draftModule = Module::factory()->create([
            'title' => 'Draft Module',
            'status' => ModuleStatus::Draft,
            'opens_at' => Carbon::create(2026, 12, 19, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 20, 17, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $draftPath = "modules/{$draftModule->id}/draft-soal.pdf";
        Storage::disk('local')->put($draftPath, 'draft-soal');
        $draftSoal = ModuleFile::factory()->create([
            'module_id' => $draftModule->id,
            'type' => ModuleFileType::Soal,
            'path' => $draftPath,
            'original_name' => 'draft-soal.pdf',
        ]);

        $archivedModule = Module::factory()->create([
            'title' => 'Archived Module',
            'status' => ModuleStatus::Archived,
            'opens_at' => Carbon::create(2026, 12, 19, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 20, 17, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $archivedPath = "modules/{$archivedModule->id}/archived-soal.pdf";
        Storage::disk('local')->put($archivedPath, 'archived-soal');
        $archivedSoal = ModuleFile::factory()->create([
            'module_id' => $archivedModule->id,
            'type' => ModuleFileType::Soal,
            'path' => $archivedPath,
            'original_name' => 'archived-soal.pdf',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('No module is open right now.')
            ->assertSee('20 December 2026, 08:00 WIB')
            ->assertDontSee('Top Secret Tomorrow Module')
            ->assertDontSee('Should not be visible before opening.')
            ->assertDontSee('Draft Module')
            ->assertDontSee('Archived Module');

        $this->get(route('modules.files.download', ['module' => $futureModule, 'file' => $futureSoal]))
            ->assertNotFound();

        $this->get(route('modules.files.download', ['module' => $draftModule, 'file' => $draftSoal]))
            ->assertNotFound();

        $this->get(route('modules.files.download', ['module' => $archivedModule, 'file' => $archivedSoal]))
            ->assertNotFound();
    }

    public function test_cross_module_file_id_returns_404(): void
    {
        Storage::fake('local');
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta')->utc());

        $moduleA = Module::factory()->create([
            'status' => ModuleStatus::Published,
            'opens_at' => Carbon::create(2026, 12, 20, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 20, 17, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $moduleB = Module::factory()->create([
            'status' => ModuleStatus::Published,
            'opens_at' => Carbon::create(2026, 12, 20, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 20, 17, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $path = "modules/{$moduleB->id}/soal.pdf";
        Storage::disk('local')->put($path, 'b-soal');
        $fileOfB = ModuleFile::factory()->create([
            'module_id' => $moduleB->id,
            'type' => ModuleFileType::Soal,
            'path' => $path,
            'original_name' => 'soal.pdf',
        ]);

        $this->get(route('modules.files.download', ['module' => $moduleA, 'file' => $fileOfB]))
            ->assertNotFound();
    }

    public function test_home_page_shows_active_participants_daily_submission_status_without_scores(): void
    {
        // 20 Dec 2026 14:30 WIB = 07:30 UTC
        $nowWib = Carbon::create(2026, 12, 20, 14, 30, 0, 'Asia/Jakarta');
        Carbon::setTestNow($nowWib->copy()->utc());

        $accessService = app(AccessCodeService::class);
        ['student' => $submittedStudent] = $accessService->createStudent('Alya Putri');
        ['student' => $pendingStudent] = $accessService->createStudent('Bagas Pratama');
        ['student' => $inactiveStudent] = $accessService->createStudent('Citra Nonaktif');
        $inactiveStudent->update(['is_active' => false]);

        $module = Module::factory()->create([
            'title' => 'Daily Practice',
            'status' => ModuleStatus::Published,
            'opens_at' => $nowWib->copy()->subHours(4)->utc(),
            'closes_at' => $nowWib->copy()->addHours(4)->utc(),
        ]);

        // Alya submitted today at 13:15 WIB with score 93.50 (score must NOT appear on home page)
        Submission::factory()->create([
            'student_id' => $submittedStudent->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 93.50,
            'is_module_check' => false,
            'created_at' => Carbon::create(2026, 12, 20, 13, 15, 0, 'Asia/Jakarta')->utc(),
        ]);

        // Bagas submitted yesterday at 23:50 WIB -> counts as Not yet today
        Submission::factory()->create([
            'student_id' => $pendingStudent->id,
            'module_id' => $module->id,
            'status' => SubmissionStatus::Graded,
            'backend_score' => 88.25,
            'is_module_check' => false,
            'created_at' => Carbon::create(2026, 12, 19, 23, 50, 0, 'Asia/Jakarta')->utc(),
        ]);

        $response = $this->get('/');
        $response
            ->assertOk()
            ->assertSee('Participants Today')
            ->assertSee('1 of 2 submitted')
            ->assertSee('Alya Putri')
            ->assertSee('Submitted at 13:15 WIB')
            ->assertSee('Bagas Pratama')
            ->assertSee('Not yet')
            ->assertDontSee('Citra Nonaktif')
            ->assertDontSee('93.50')
            ->assertDontSee('88.25')
            ->assertSee('swal-flash-data');
    }
}
