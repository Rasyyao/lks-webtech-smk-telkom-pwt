<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\Reports\StudentProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AdminProgressController extends Controller
{
    public function __construct(
        private readonly StudentProgressService $progressService,
    ) {}

    public function index(Request $request): View
    {
        $students = Student::query()->orderBy('name')->get();
        $selectedId = $request->query('student_id');
        $selectedStudent = filled($selectedId)
            ? $students->firstWhere('id', (int) $selectedId)
            : $students->first();

        $progress = $selectedStudent !== null
            ? $this->progressService->forStudent($selectedStudent)
            : null;

        return view('admin.progress.index', [
            'students' => $students,
            'selectedStudent' => $selectedStudent,
            'progress' => $progress,
        ]);
    }
}
