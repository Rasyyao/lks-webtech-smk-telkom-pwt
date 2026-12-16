<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\Students\AccessCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminStudentController extends Controller
{
    public function __construct(
        private readonly AccessCodeService $accessCodeService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Student::class);

        $status = $request->query('status');
        $students = Student::query()
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')
            ->get();

        return view('admin.students.index', [
            'students' => $students,
            'statusFilter' => $status,
            'displayTimezone' => (string) config('app.display_timezone', 'Asia/Jakarta'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Student::class);

        return view('admin.students.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Student::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $result = $this->accessCodeService->createStudent(
            name: $validated['name'],
            isActive: $request->boolean('is_active', true),
        );

        return redirect()
            ->route('admin.students.index')
            ->with('status', "Student {$result['student']->name} created.")
            ->with('generated_code', [
                'student_name' => $result['student']->name,
                'code' => $result['code'],
            ]);
    }

    public function edit(Student $student): View
    {
        $this->authorize('update', $student);

        return view('admin.students.edit', [
            'student' => $student,
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $this->authorize('update', $student);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $student->update([
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.students.index')
            ->with('status', "Student {$student->name} updated.");
    }

    public function replaceCode(Student $student): RedirectResponse
    {
        $this->authorize('update', $student);

        $newCode = $this->accessCodeService->replaceCode($student);

        return back()
            ->with('status', "Access code replaced for {$student->name}.")
            ->with('generated_code', [
                'student_name' => $student->name,
                'code' => $newCode,
            ]);
    }

    public function toggleActive(Student $student): RedirectResponse
    {
        $this->authorize('update', $student);

        $student->update(['is_active' => ! $student->is_active]);

        return back()->with('status', $student->is_active
            ? "Student {$student->name} activated."
            : "Student {$student->name} deactivated.");
    }
}
