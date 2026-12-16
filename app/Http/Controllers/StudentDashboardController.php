<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Submission;
use App\Services\Students\StudentSessionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    public function __construct(
        private readonly StudentSessionService $studentSession,
    ) {}

    public function index(Request $request): View
    {
        /** @var Student $student */
        $student = $request->attributes->get('student');

        $submissions = $student->submissions()
            ->where('is_module_check', false)
            ->with('module')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('student.dashboard', [
            'student' => $student,
            'submissions' => $submissions,
            'displayTimezone' => (string) config('app.display_timezone', 'Asia/Jakarta'),
        ]);
    }

    public function showSubmission(Request $request, Submission $submission): View|RedirectResponse
    {
        if ($request->user() === null && $this->studentSession->current($request) === null) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('student.access');
        }

        abort_unless($this->studentSession->canViewSubmission($request, $submission), 403);

        return view('student.submission', [
            'submission' => $submission->load('module'),
            'student' => $this->studentSession->current($request),
        ]);
    }
}
