<?php

namespace Tests\Feature;

use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\Setting;
use App\Models\User;
use App\Services\Students\AccessCodeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_guests_cannot_access_admin_module_pages(): void
    {
        $module = Module::factory()->create();

        $this->get('/admin/modules')->assertRedirect('/admin/login');
        $this->get('/admin/modules/create')->assertRedirect('/admin/login');
        $this->get("/admin/modules/{$module->id}/edit")->assertRedirect('/admin/login');
    }

    public function test_admin_can_create_and_edit_module_with_schedule_and_weights(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // 18 Dec 2026 08:00 WIB -> 01:00 UTC; 18 Dec 2026 17:00 WIB -> 10:00 UTC
        $this->post('/admin/modules', [
            'title' => 'Product Catalog',
            'slug' => 'product-catalog',
            'description' => 'Build a product catalog API and Vue frontend.',
            'status' => ModuleStatus::Draft->value,
            'opens_at' => '2026-12-18T08:00',
            'closes_at' => '2026-12-18T17:00',
            'backend_weight' => 50,
            'frontend_weight' => 50,
        ])->assertRedirect();

        $module = Module::query()->where('slug', 'product-catalog')->first();
        $this->assertNotNull($module);
        $this->assertSame(ModuleStatus::Draft, $module->status);
        $this->assertSame('2026-12-18 01:00:00', $module->opens_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-18 10:00:00', $module->closes_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(50, $module->backend_weight);
        $this->assertSame(50, $module->frontend_weight);

        $this->put("/admin/modules/{$module->id}", [
            'title' => 'Product Catalog v2',
            'slug' => 'product-catalog',
            'description' => 'Updated description.',
            'status' => ModuleStatus::Draft->value,
            'opens_at' => '2026-12-18T08:00',
            'closes_at' => '2026-12-18T17:00',
            'backend_weight' => 60,
            'frontend_weight' => 40,
        ])->assertRedirect("/admin/modules/{$module->id}/edit");

        $module->refresh();
        $this->assertSame('Product Catalog v2', $module->title);
        $this->assertSame(60, $module->backend_weight);
        $this->assertSame(40, $module->frontend_weight);
    }

    public function test_module_validation_rejects_invalid_weights_and_schedule(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // Final deadline: 17 Jan 2027 23:59 WIB = 17 Jan 2027 16:59 UTC
        Setting::current()->update([
            'final_deadline_at' => Carbon::create(2027, 1, 17, 23, 59, 0, 'Asia/Jakarta')->utc(),
        ]);

        // Weights do not total 100
        $this->post('/admin/modules', [
            'title' => 'Bad Weights',
            'slug' => 'bad-weights',
            'status' => ModuleStatus::Draft->value,
            'backend_weight' => 60,
            'frontend_weight' => 60,
        ])->assertSessionHasErrors(['frontend_weight']);

        // closes_at <= opens_at
        $this->post('/admin/modules', [
            'title' => 'Bad Schedule',
            'slug' => 'bad-schedule',
            'status' => ModuleStatus::Draft->value,
            'opens_at' => '2026-12-20T12:00',
            'closes_at' => '2026-12-20T10:00',
            'backend_weight' => 50,
            'frontend_weight' => 50,
        ])->assertSessionHasErrors(['closes_at']);

        // closes_at after final_deadline_at
        $this->post('/admin/modules', [
            'title' => 'After Deadline',
            'slug' => 'after-deadline',
            'status' => ModuleStatus::Draft->value,
            'opens_at' => '2027-01-17T08:00',
            'closes_at' => '2027-01-18T01:00',
            'backend_weight' => 50,
            'frontend_weight' => 50,
        ])->assertSessionHasErrors(['closes_at']);
    }

    public function test_admin_can_upload_soal_media_and_dump_files_to_private_disk(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        $this->actingAs($admin);

        $module = Module::factory()->create(['version' => 1]);

        $this->post("/admin/modules/{$module->id}/files", [
            'type' => ModuleFileType::Soal->value,
            'file' => UploadedFile::fake()->create('soal.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $this->assertSame(1, $module->fresh()->version);

        $this->post("/admin/modules/{$module->id}/files", [
            'type' => ModuleFileType::Media->value,
            'file' => UploadedFile::fake()->create('assets.zip', 200, 'application/zip'),
        ])->assertRedirect();

        $this->assertSame(1, $module->fresh()->version);

        $this->post("/admin/modules/{$module->id}/files", [
            'type' => ModuleFileType::Dump->value,
            'file' => UploadedFile::fake()->create('schema.sql', 50, 'text/plain'),
        ])->assertRedirect();

        $this->assertSame(2, $module->fresh()->version);

        $dumpFile = ModuleFile::query()
            ->where('module_id', $module->id)
            ->where('type', ModuleFileType::Dump)
            ->first();

        $this->assertNotNull($dumpFile);
        $this->assertSame('schema.sql', $dumpFile->original_name);
        Storage::disk('local')->assertExists($dumpFile->path);

        $this->delete("/admin/modules/{$module->id}/files/{$dumpFile->id}")
            ->assertRedirect();

        Storage::disk('local')->assertMissing($dumpFile->path);
        $this->assertSame(3, $module->fresh()->version);
    }

    public function test_admin_can_publish_by_hand_and_archive_module(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Setting::current()->update([
            'final_deadline_at' => Carbon::create(2027, 1, 17, 23, 59, 0, 'Asia/Jakarta')->utc(),
        ]);

        // Cannot publish without schedule
        $unscheduled = Module::factory()->create([
            'status' => ModuleStatus::Draft,
            'opens_at' => null,
            'closes_at' => null,
        ]);

        $this->post("/admin/modules/{$unscheduled->id}/publish")
            ->assertSessionHasErrors('opens_at');

        $this->assertSame(ModuleStatus::Draft, $unscheduled->fresh()->status);

        // Can publish with valid schedule and passed module check
        $scheduled = Module::factory()->create([
            'status' => ModuleStatus::Draft,
            'opens_at' => Carbon::create(2026, 12, 18, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 18, 17, 0, 0, 'Asia/Jakarta')->utc(),
            'version' => 1,
            'checked_version' => 1,
        ]);

        $this->post("/admin/modules/{$scheduled->id}/publish")
            ->assertRedirect();

        $this->assertSame(ModuleStatus::Published, $scheduled->fresh()->status);

        // Can archive
        $this->post("/admin/modules/{$scheduled->id}/archive")
            ->assertRedirect();

        $this->assertSame(ModuleStatus::Archived, $scheduled->fresh()->status);
    }

    public function test_module_scheduled_for_tomorrow_appears_automatically_tomorrow(): void
    {
        // Today is 17 Dec 2026 23:59 WIB (16:59 UTC)
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 23, 59, 0, 'Asia/Jakarta')->utc());

        $module = Module::factory()->create([
            'status' => ModuleStatus::Published,
            'opens_at' => Carbon::create(2026, 12, 18, 0, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 18, 23, 59, 0, 'Asia/Jakarta')->utc(),
        ]);

        // Before midnight WIB: not open yet, appears in upcoming
        $this->assertFalse($module->isOpen());
        $this->assertFalse($module->isOngoing());
        $this->assertCount(0, Module::query()->ongoing()->get());
        $this->assertTrue(Module::query()->upcoming()->first()->is($module));

        // At midnight WIB (18 Dec 2026 00:00 WIB = 17 Dec 2026 17:00 UTC): opens automatically
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 0, 0, 0, 'Asia/Jakarta')->utc());

        $this->assertTrue($module->isOpen());
        $this->assertTrue($module->isOngoing());
        $this->assertTrue(Module::query()->ongoing()->first()->is($module));

        // After closes_at: no longer ongoing, still open for past-module checks
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 0, 0, 0, 'Asia/Jakarta')->utc());

        $this->assertTrue($module->isOpen());
        $this->assertFalse($module->isOngoing());
        $this->assertCount(0, Module::query()->ongoing()->get());
    }

    public function test_admin_can_create_module_with_soal_media_zip_and_dump_in_one_step(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->post('/admin/modules', [
            'title' => 'E-Commerce Storefront',
            'slug' => 'ecommerce-storefront',
            'description' => 'Fullstack storefront module.',
            'status' => ModuleStatus::Draft->value,
            'opens_at' => '2026-12-20T08:00',
            'closes_at' => '2026-12-20T17:00',
            'backend_weight' => 50,
            'frontend_weight' => 50,
            'soal_file' => UploadedFile::fake()->create('soal-storefront.pdf', 120, 'application/pdf'),
            'media_file' => UploadedFile::fake()->create('module-media.zip', 400, 'application/zip'),
            'dump_file' => UploadedFile::fake()->create('db.dump', 80, 'text/plain'),
        ])->assertRedirect();

        $module = Module::query()->where('slug', 'ecommerce-storefront')->with('files')->first();
        $this->assertNotNull($module);
        $this->assertCount(3, $module->files);

        $byType = $module->files->keyBy(fn (ModuleFile $f): string => $f->type->value);
        $this->assertSame('soal-storefront.pdf', $byType['soal']->original_name);
        $this->assertSame('module-media.zip', $byType['media']->original_name);
        $this->assertSame('db.dump', $byType['dump']->original_name);

        foreach ($module->files as $file) {
            Storage::disk('local')->assertExists($file->path);
            $this->get(route('admin.modules.files.download', [$module, $file]))
                ->assertOk()
                ->assertDownload($file->original_name);
        }
    }

    public function test_coach_can_quick_upload_from_dashboard_and_student_dashboard_shows_ongoing_materials(): void
    {
        Storage::fake('local');
        $now = Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta')->utc();
        Carbon::setTestNow($now);

        $admin = User::factory()->create();
        $module = Module::factory()->create([
            'title' => 'Clinic Booking',
            'status' => ModuleStatus::Published,
            'opens_at' => $now->copy()->subHour(),
            'closes_at' => $now->copy()->addHours(4),
            'version' => 1,
        ]);

        // Guest cannot quick-upload
        $this->post('/admin/modules/quick-upload', [
            'module_id' => $module->id,
            'type' => ModuleFileType::Dump->value,
            'file' => UploadedFile::fake()->create('db.dump', 40, 'text/plain'),
        ])->assertRedirect('/admin/login');

        // Coach quick-uploads db.dump, soal pdf, media zip, and a private collection
        $this->actingAs($admin);

        $this->post('/admin/modules/quick-upload', [
            'module_id' => $module->id,
            'type' => ModuleFileType::Dump->value,
            'file' => UploadedFile::fake()->create('db.dump', 40, 'text/plain'),
        ])->assertRedirect();

        $this->assertSame(2, $module->fresh()->version);

        $this->post('/admin/modules/quick-upload', [
            'module_id' => $module->id,
            'type' => ModuleFileType::Soal->value,
            'file' => UploadedFile::fake()->create('clinic-soal.pdf', 150, 'application/pdf'),
        ])->assertRedirect();

        $this->post('/admin/modules/quick-upload', [
            'module_id' => $module->id,
            'type' => ModuleFileType::Media->value,
            'file' => UploadedFile::fake()->create('clinic-media.zip', 200, 'application/zip'),
        ])->assertRedirect();

        $this->post('/admin/modules/quick-upload', [
            'module_id' => $module->id,
            'type' => ModuleFileType::Collection->value,
            'file' => UploadedFile::fake()->create('private-grading.json', 20, 'application/json'),
        ])->assertRedirect();

        // Coach Dashboard displays quick upload form and attached public files
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Quick Upload Module Material')
            ->assertSee('db.dump')
            ->assertSee('clinic-soal.pdf')
            ->assertSee('clinic-media.zip');

        // Student Dashboard displays public materials for the ongoing module and hides private grading files
        auth()->logout();
        ['code' => $code] = app(AccessCodeService::class)->createStudent('Dina');
        $this->post('/access', ['access_code' => $code])->assertRedirect();

        $studentDash = $this->get('/dashboard');
        $studentDash->assertOk()
            ->assertSee('Clinic Booking')
            ->assertSee('db.dump')
            ->assertSee('clinic-soal.pdf')
            ->assertSee('clinic-media.zip')
            ->assertDontSee('private-grading.json');

        $mediaFile = $module->files()->where('type', ModuleFileType::Media)->firstOrFail();
        $privateFile = $module->files()->where('type', ModuleFileType::Collection)->firstOrFail();

        $this->get(route('modules.files.download', [$module, $mediaFile]))
            ->assertOk()
            ->assertDownload('clinic-media.zip');

        $this->get(route('modules.files.download', [$module, $privateFile]))
            ->assertNotFound();
    }

    public function test_importing_collection_with_publish_for_students_creates_sanitized_public_postman_json(): void
    {
        Storage::fake('local');
        $now = Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta')->utc();
        Carbon::setTestNow($now);

        $admin = User::factory()->create();
        $module = Module::factory()->create([
            'title' => 'Book Lending API',
            'status' => ModuleStatus::Published,
            'opens_at' => $now->copy()->subHour(),
            'closes_at' => $now->copy()->addHours(4),
        ]);

        $collectionJson = json_encode([
            'info' => [
                'name' => 'Book Lending',
                'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            ],
            'variable' => [
                ['key' => 'base_url', 'value' => 'http://127.0.0.1:8000/api'],
            ],
            'item' => [
                [
                    'name' => 'Auth',
                    'item' => [
                        [
                            'name' => '[B1] A1a - Login success',
                            'event' => [
                                [
                                    'listen' => 'test',
                                    'script' => ['exec' => ['pm.test("Status is 200", () => pm.response.to.have.status(200));']],
                                ],
                            ],
                            'request' => [
                                'method' => 'POST',
                                'url' => '{{base_url}}/login',
                                'body' => ['mode' => 'raw', 'raw' => '{"email":"member@mail.com","password":"password"}'],
                            ],
                        ],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->actingAs($admin)
            ->post("/admin/modules/{$module->id}/import-collection", [
                'collection' => UploadedFile::fake()->createWithContent('book-lending.postman.json', $collectionJson),
                'publish_for_students' => '1',
            ])
            ->assertRedirect();

        $privateCollection = $module->files()->where('type', ModuleFileType::Collection)->firstOrFail();
        $publicCollection = $module->files()->where('type', ModuleFileType::PublicCollection)->firstOrFail();

        $publicContents = (string) Storage::disk('local')->get($publicCollection->path);
        $this->assertStringContainsString('{{base_url}}/login', $publicContents);
        $this->assertStringContainsString('member@mail.com', $publicContents);
        $this->assertStringNotContainsString('pm.test', $publicContents);

        // Public visitor can download the student Postman JSON, but private grading collection stays 404
        auth()->logout();

        $this->get('/')
            ->assertOk()
            ->assertSee($publicCollection->original_name)
            ->assertSee('Import Postman JSON')
            ->assertDontSee($privateCollection->original_name);

        $this->get(route('modules.files.download', [$module, $publicCollection]))
            ->assertOk()
            ->assertDownload($publicCollection->original_name);

        $this->get(route('modules.files.download', [$module, $privateCollection]))
            ->assertNotFound();
    }
}
