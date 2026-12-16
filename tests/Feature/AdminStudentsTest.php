<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Services\Students\AccessCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStudentsTest extends TestCase
{
    use RefreshDatabase;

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

        $this->post('/admin/login', [
            'email' => 'coach@lks.local',
            'password' => 'secret-password',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')->assertOk()->assertSee('Coach Dashboard');
        $this->get('/admin/students')->assertOk()->assertSee('Students');
    }

    public function test_admin_can_create_student_and_only_hash_is_stored(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $response = $this->post('/admin/students', [
            'name' => 'Budi Santoso',
            'is_active' => '1',
        ]);

        $response->assertRedirect('/admin/students');

        $student = Student::query()->where('name', 'Budi Santoso')->first();
        $this->assertNotNull($student);
        $this->assertSame(1, $student->code_version);
        $this->assertTrue($student->is_active);

        $generated = session('generated_code');
        $this->assertIsArray($generated);
        $plainCode = (string) ($generated['code'] ?? '');
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/', $plainCode);

        $this->assertNotSame($plainCode, $student->access_code_hash);
        $this->assertSame(Student::hashAccessCode($plainCode), $student->access_code_hash);

        // One-time display on the immediate redirect, never shown on subsequent reloads
        $this->get('/admin/students')
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee($plainCode)
            ->assertDontSee($student->access_code_hash);

        $this->get('/admin/students')
            ->assertOk()
            ->assertDontSee($plainCode)
            ->assertDontSee($student->access_code_hash);
    }

    public function test_admin_can_edit_and_deactivate_student(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $student = Student::factory()->create([
            'name' => 'Ani Wijaya',
            'is_active' => true,
        ]);

        $this->put("/admin/students/{$student->id}", [
            'name' => 'Ani Wijaya Updated',
            'is_active' => '0',
        ])->assertRedirect('/admin/students');

        $student->refresh();
        $this->assertSame('Ani Wijaya Updated', $student->name);
        $this->assertFalse($student->is_active);

        $this->post("/admin/students/{$student->id}/toggle-active")
            ->assertRedirect();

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

        $this->post("/admin/students/{$student->id}/replace-code")
            ->assertRedirect();

        $student->refresh();
        $this->assertSame(2, $student->code_version);
        $this->assertNotSame($originalHash, $student->access_code_hash);

        $newCode = (string) (session('generated_code.code') ?? '');
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/', $newCode);
        $this->assertSame(Student::hashAccessCode($newCode), $student->access_code_hash);
    }

    public function test_access_code_service_generates_8_char_unambiguous_codes(): void
    {
        $service = app(AccessCodeService::class);
        $code = $service->generateCode();

        $this->assertSame(8, strlen($code));
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/', $code);
    }
}
