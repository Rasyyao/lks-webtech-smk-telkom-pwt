<?php

namespace Tests\Feature;

use App\Enums\ModuleFileType;
use App\Enums\ModuleStatus;
use App\Filament\Resources\Modules\Pages\CreateModule;
use App\Filament\Resources\Modules\Pages\EditModule;
use App\Filament\Resources\Modules\Pages\ListModules;
use App\Filament\Resources\Modules\RelationManagers\FilesRelationManager;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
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
        Livewire::test(CreateModule::class)
            ->fillForm([
                'title' => 'Product Catalog',
                'slug' => 'product-catalog',
                'description' => 'Build a product catalog API and Vue frontend.',
                'status' => ModuleStatus::Draft->value,
                'opens_at' => '2026-12-18 08:00:00',
                'closes_at' => '2026-12-18 17:00:00',
                'backend_weight' => 50,
                'frontend_weight' => 50,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $module = Module::query()->where('slug', 'product-catalog')->first();
        $this->assertNotNull($module);
        $this->assertSame(ModuleStatus::Draft, $module->status);
        $this->assertSame('2026-12-18 01:00:00', $module->opens_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-18 10:00:00', $module->closes_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(50, $module->backend_weight);
        $this->assertSame(50, $module->frontend_weight);

        Livewire::test(EditModule::class, ['record' => $module->getRouteKey()])
            ->fillForm([
                'title' => 'Product Catalog v2',
                'backend_weight' => 60,
                'frontend_weight' => 40,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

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
        Livewire::test(CreateModule::class)
            ->fillForm([
                'title' => 'Bad Weights',
                'slug' => 'bad-weights',
                'status' => ModuleStatus::Draft->value,
                'backend_weight' => 60,
                'frontend_weight' => 60,
            ])
            ->call('create')
            ->assertHasFormErrors(['frontend_weight']);

        // closes_at <= opens_at
        Livewire::test(CreateModule::class)
            ->fillForm([
                'title' => 'Bad Schedule',
                'slug' => 'bad-schedule',
                'status' => ModuleStatus::Draft->value,
                'opens_at' => '2026-12-20 12:00:00',
                'closes_at' => '2026-12-20 10:00:00',
                'backend_weight' => 50,
                'frontend_weight' => 50,
            ])
            ->call('create')
            ->assertHasFormErrors(['closes_at']);

        // closes_at after final_deadline_at
        Livewire::test(CreateModule::class)
            ->fillForm([
                'title' => 'After Deadline',
                'slug' => 'after-deadline',
                'status' => ModuleStatus::Draft->value,
                'opens_at' => '2027-01-17 08:00:00',
                'closes_at' => '2027-01-18 01:00:00',
                'backend_weight' => 50,
                'frontend_weight' => 50,
            ])
            ->call('create')
            ->assertHasFormErrors(['closes_at']);
    }

    public function test_admin_can_upload_soal_media_and_dump_files_to_private_disk(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create();
        $this->actingAs($admin);

        $module = Module::factory()->create(['version' => 1]);

        Livewire::test(FilesRelationManager::class, [
            'ownerRecord' => $module,
            'pageClass' => EditModule::class,
        ])
            ->callTableAction('create', data: [
                'type' => ModuleFileType::Soal->value,
                'path' => UploadedFile::fake()->create('soal.pdf', 100, 'application/pdf'),
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(1, $module->fresh()->version);

        Livewire::test(FilesRelationManager::class, [
            'ownerRecord' => $module,
            'pageClass' => EditModule::class,
        ])
            ->callTableAction('create', data: [
                'type' => ModuleFileType::Media->value,
                'path' => UploadedFile::fake()->create('assets.zip', 200, 'application/zip'),
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(1, $module->fresh()->version);

        Livewire::test(FilesRelationManager::class, [
            'ownerRecord' => $module,
            'pageClass' => EditModule::class,
        ])
            ->callTableAction('create', data: [
                'type' => ModuleFileType::Dump->value,
                'path' => UploadedFile::fake()->create('schema.sql', 50, 'text/plain'),
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(2, $module->fresh()->version);

        $dumpFile = ModuleFile::query()
            ->where('module_id', $module->id)
            ->where('type', ModuleFileType::Dump)
            ->first();

        $this->assertNotNull($dumpFile);
        $this->assertSame('schema.sql', $dumpFile->original_name);
        Storage::disk('local')->assertExists($dumpFile->path);

        Livewire::test(FilesRelationManager::class, [
            'ownerRecord' => $module,
            'pageClass' => EditModule::class,
        ])
            ->callTableAction('delete', $dumpFile);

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

        Livewire::test(ListModules::class)
            ->callTableAction('publish', $unscheduled);

        $this->assertSame(ModuleStatus::Draft, $unscheduled->fresh()->status);

        // Can publish with valid schedule
        $scheduled = Module::factory()->create([
            'status' => ModuleStatus::Draft,
            'opens_at' => Carbon::create(2026, 12, 18, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 18, 17, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        Livewire::test(ListModules::class)
            ->callTableAction('publish', $scheduled);

        $this->assertSame(ModuleStatus::Published, $scheduled->fresh()->status);

        // Can archive
        Livewire::test(EditModule::class, ['record' => $scheduled->getRouteKey()])
            ->callAction('archive');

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
}
