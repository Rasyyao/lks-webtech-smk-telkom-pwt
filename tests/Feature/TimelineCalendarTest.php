<?php

namespace Tests\Feature;

use App\Enums\ModuleStatus;
use App\Enums\TimelineItemCategory;
use App\Livewire\HomePage;
use App\Models\Module;
use App\Models\TimelineItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TimelineCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_guests_cannot_manage_timeline_items(): void
    {
        $item = TimelineItem::factory()->create();

        $this->get('/admin/timeline')->assertRedirect('/admin/login');
        $this->post('/admin/timeline', [
            'scheduled_date' => '2026-12-20',
            'title' => 'Unauthorized item',
            'category' => TimelineItemCategory::Assignment->value,
        ])->assertRedirect('/admin/login');
        $this->delete("/admin/timeline/{$item->id}")->assertRedirect('/admin/login');
    }

    public function test_coach_can_add_toggle_and_delete_calendar_assignments_from_dashboard_and_timeline_page(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 9, 0, 0, 'Asia/Jakarta')->utc());

        $admin = User::factory()->create();
        $this->actingAs($admin);

        // Dashboard renders the quick-add calendar form
        $this->get('/admin')
            ->assertOk()
            ->assertSee('Training Timeline &amp; Calendar Assignments', false);

        // Create a published assignment
        $this->post('/admin/timeline', [
            'scheduled_date' => '2026-12-20',
            'due_time' => '17:00',
            'title' => 'Day 1: Auth API & Validation',
            'category' => TimelineItemCategory::Assignment->value,
            'description' => 'Finish login, register, and product CRUD endpoints.',
            'is_published' => '1',
        ])->assertRedirect();

        $item = TimelineItem::query()->where('title', 'Day 1: Auth API & Validation')->first();
        $this->assertNotNull($item);
        $this->assertSame('2026-12-20', $item->scheduled_date->toDateString());
        $this->assertTrue($item->is_published);

        // Timeline admin page shows the item
        $this->get('/admin/timeline')
            ->assertOk()
            ->assertSee('Day 1: Auth API & Validation')
            ->assertSee('17:00 WIB');

        // Hide item
        $this->put("/admin/timeline/{$item->id}", [
            'scheduled_date' => '2026-12-20',
            'due_time' => '17:00',
            'title' => 'Day 1: Auth API & Validation',
            'category' => TimelineItemCategory::Assignment->value,
            'description' => 'Finish login, register, and product CRUD endpoints.',
            'is_published' => '0',
        ])->assertRedirect();

        $this->assertFalse($item->fresh()->is_published);

        // Delete item
        $this->delete("/admin/timeline/{$item->id}")->assertRedirect();
        $this->assertDatabaseMissing('timeline_items', ['id' => $item->id]);
    }

    public function test_public_portal_calendar_navigates_months_selects_days_and_hides_unpublished_and_unopened_modules(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 10, 0, 0, 'Asia/Jakarta')->utc());

        $secretFutureModule = Module::factory()->create([
            'title' => 'Secret Unopened Module',
            'status' => ModuleStatus::Published,
            'opens_at' => Carbon::create(2026, 12, 25, 8, 0, 0, 'Asia/Jakarta')->utc(),
            'closes_at' => Carbon::create(2026, 12, 25, 17, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        TimelineItem::factory()->create([
            'scheduled_date' => '2026-12-17',
            'title' => 'Kickoff Briefing',
            'category' => TimelineItemCategory::Milestone,
            'description' => 'Review LKS rules and grading workflow.',
            'due_time' => '10:00',
            'is_published' => true,
        ]);

        TimelineItem::factory()->create([
            'scheduled_date' => '2026-12-22',
            'title' => 'Vue Storefront Assignment',
            'category' => TimelineItemCategory::Assignment,
            'description' => 'Build catalog and cart views with data-testid attributes.',
            'due_time' => '16:30',
            'module_id' => $secretFutureModule->id,
            'is_published' => true,
        ]);

        TimelineItem::factory()->create([
            'scheduled_date' => '2026-12-22',
            'title' => 'Hidden Coach Draft Note',
            'category' => TimelineItemCategory::Checkpoint,
            'is_published' => false,
        ]);

        TimelineItem::factory()->create([
            'scheduled_date' => '2027-01-10',
            'title' => 'Full Simulation Tryout',
            'category' => TimelineItemCategory::Checkpoint,
            'description' => 'Timed 6-hour mock competition.',
            'due_time' => '15:00',
            'is_published' => true,
        ]);

        Livewire::test(HomePage::class)
            ->assertSee('December 2026')
            ->assertSee('Kickoff Briefing')
            ->assertSee('Review LKS rules and grading workflow.')
            ->assertDontSee('Hidden Coach Draft Note')
            ->assertDontSee('Secret Unopened Module')
            ->call('selectDate', '2026-12-22')
            ->assertSee('Tuesday, 22 December 2026')
            ->assertSee('Vue Storefront Assignment')
            ->assertSee('Build catalog and cart views with data-testid attributes.')
            ->assertSee('Target 16:30 WIB')
            ->assertDontSee('Hidden Coach Draft Note')
            ->assertDontSee('Secret Unopened Module')
            ->call('nextMonth')
            ->assertSee('January 2027')
            ->assertSee('Full Simulation Tryout')
            ->assertSee('Timed 6-hour mock competition.')
            ->call('goToToday')
            ->assertSee('December 2026')
            ->assertSee('Kickoff Briefing');
    }
}
