<?php

namespace Tests\Feature;

use App\Filament\Resources\Students\Pages\CreateStudent;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Models\Student;
use App\Models\User;
use App\Services\Students\AccessCodeService;
use Filament\Auth\Pages\Login;
use Filament\Notifications\Collection;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminStudentsTest extends TestCase
{
    use RefreshDatabase;

    private function pullFilamentNotifications(): Collection
    {
        app(NotificationMailbox::class)->flush();

        $component = new Notifications;
        $component->mount();
        $component->pullNotifications();

        return $component->notifications;
    }

    public function test_guests_cannot_access_admin_pages(): void
    {
        $student = Student::factory()->create();

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/students')->assertRedirect('/admin/login');
        $this->get('/admin/students/create')->assertRedirect('/admin/login');
        $this->get("/admin/students/{$student->id}/edit")->assertRedirect('/admin/login');
    }

    public function test_admin_can_sign_in_and_access_students_page(): void
    {
        $admin = User::factory()->create([
            'email' => 'coach@lks.local',
            'password' => 'secret-password',
        ]);

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'coach@lks.local',
                'password' => 'secret-password',
            ])
            ->call('authenticate')
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')->assertOk();
        $this->get('/admin/students')->assertOk();
    }

    public function test_admin_can_create_student_and_only_hash_is_stored(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateStudent::class)
            ->fillForm([
                'name' => 'Budi Santoso',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $student = Student::query()->where('name', 'Budi Santoso')->first();
        $this->assertNotNull($student);
        $this->assertSame(1, $student->code_version);
        $this->assertTrue($student->is_active);

        $notification = $this->pullFilamentNotifications()->first();
        $this->assertInstanceOf(Notification::class, $notification);
        $this->assertSame('Student created', $notification->getTitle());

        $body = (string) $notification->getBody();
        $this->assertMatchesRegularExpression('/:\s([A-Z2-9]{8})\s/', $body);
        preg_match('/:\s([A-Z2-9]{8})\s/', $body, $matches);
        $plainCode = $matches[1];

        $this->assertNotSame($plainCode, $student->access_code_hash);
        $this->assertSame(Student::hashAccessCode($plainCode), $student->access_code_hash);

        $this->get('/admin/students')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee($student->access_code_hash)
            ->assertDontSee($plainCode);
    }

    public function test_admin_can_edit_and_deactivate_student(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $student = Student::factory()->create([
            'name' => 'Ani Wijaya',
            'is_active' => true,
        ]);

        Livewire::test(EditStudent::class, ['record' => $student->getRouteKey()])
            ->fillForm([
                'name' => 'Ani Wijaya Updated',
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $student->refresh();
        $this->assertSame('Ani Wijaya Updated', $student->name);
        $this->assertFalse($student->is_active);

        Livewire::test(ListStudents::class)
            ->callTableAction('toggleActive', $student);

        $this->assertTrue($student->fresh()->is_active);
    }

    public function test_admin_can_replace_access_code_and_bump_code_version(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $originalHash = Student::hashAccessCode('INIT0001');
        $student = Student::factory()->create([
            'name' => 'Citra Dewi',
            'access_code_hash' => $originalHash,
            'code_version' => 1,
        ]);

        Livewire::test(EditStudent::class, ['record' => $student->getRouteKey()])
            ->callAction('replaceAccessCode');

        $student->refresh();
        $this->assertSame(2, $student->code_version);
        $this->assertNotSame($originalHash, $student->access_code_hash);

        $notification = $this->pullFilamentNotifications()->last();
        $this->assertInstanceOf(Notification::class, $notification);
        $this->assertSame('Access code replaced', $notification->getTitle());

        $body = (string) $notification->getBody();
        $this->assertMatchesRegularExpression('/:\s([A-Z2-9]{8})\s/', $body);
        preg_match('/:\s([A-Z2-9]{8})\s/', $body, $matches);
        $newCode = $matches[1];

        $this->assertSame(Student::hashAccessCode($newCode), $student->access_code_hash);

        $secondHash = $student->access_code_hash;

        Livewire::test(ListStudents::class)
            ->callTableAction('replaceAccessCode', $student);

        $student->refresh();
        $this->assertSame(3, $student->code_version);
        $this->assertNotSame($secondHash, $student->access_code_hash);
    }

    public function test_access_code_service_generates_8_char_unambiguous_codes(): void
    {
        $service = app(AccessCodeService::class);
        $code = $service->generateCode();

        $this->assertSame(8, strlen($code));
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/', $code);
    }
}
