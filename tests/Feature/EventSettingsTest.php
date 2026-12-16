<?php

namespace Tests\Feature;

use App\Enums\ModuleStatus;
use App\Filament\Pages\EventSettings;
use App\Filament\Resources\Modules\Pages\CreateModule;
use App\Filament\Resources\Modules\Pages\ListModules;
use App\Models\Module;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EventSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_event_settings_page(): void
    {
        $this->get('/admin/event-settings')->assertRedirect('/admin/login');
    }

    public function test_admin_can_view_defaults_and_update_event_dates(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $this->get('/admin/event-settings')->assertOk();

        $default = Setting::current();
        $this->assertSame('LKS Banyumas', $default->event_name);
        $this->assertSame('2027-01-17 17:00:00', $default->event_at->utc()->format('Y-m-d H:i:s'));

        // Save in WIB: Event 18 Jan 2027 08:00 WIB -> 01:00 UTC; Final deadline 17 Jan 2027 21:00 WIB -> 14:00 UTC
        Livewire::test(EventSettings::class)
            ->fillForm([
                'event_name' => 'LKS Banyumas 2027',
                'event_at' => '2027-01-18 08:00:00',
                'final_deadline_at' => '2027-01-17 21:00:00',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Event settings saved');

        $updated = Setting::current()->fresh();
        $this->assertSame('LKS Banyumas 2027', $updated->event_name);
        $this->assertSame('2027-01-18 01:00:00', $updated->event_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-17 14:00:00', $updated->final_deadline_at->utc()->format('Y-m-d H:i:s'));
    }

    public function test_final_deadline_cannot_be_after_event_date(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(EventSettings::class)
            ->fillForm([
                'event_name' => 'LKS Banyumas',
                'event_at' => '2027-01-18 00:00:00',
                'final_deadline_at' => '2027-01-18 12:00:00',
            ])
            ->call('save')
            ->assertHasFormErrors(['final_deadline_at']);
    }

    public function test_final_deadline_cannot_be_earlier_than_existing_module_closing_time(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Module::factory()->create([
            'title' => 'Module 1',
            'opens_at' => Carbon::create(2027, 1, 10, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2027, 1, 17, 20, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        Livewire::test(EventSettings::class)
            ->fillForm([
                'event_name' => 'LKS Banyumas',
                'event_at' => '2027-01-18 00:00:00',
                'final_deadline_at' => '2027-01-17 18:00:00',
            ])
            ->call('save')
            ->assertHasFormErrors(['final_deadline_at']);
    }

    public function test_module_cannot_be_published_until_final_deadline_is_set(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $module = Module::factory()->create([
            'status' => ModuleStatus::Draft,
            'opens_at' => Carbon::create(2026, 12, 20, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 20, 17, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        Livewire::test(ListModules::class)
            ->callTableAction('publish', $module);

        $this->assertSame(ModuleStatus::Draft, $module->fresh()->status);

        Livewire::test(CreateModule::class)
            ->fillForm([
                'title' => 'Direct Publish Blocked',
                'slug' => 'direct-publish-blocked',
                'status' => ModuleStatus::Published->value,
                'opens_at' => '2026-12-20 08:00:00',
                'closes_at' => '2026-12-20 17:00:00',
                'backend_weight' => 50,
                'frontend_weight' => 50,
            ])
            ->call('create')
            ->assertHasFormErrors(['status']);
    }
}
