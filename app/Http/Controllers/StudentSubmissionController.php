<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Student;
use App\Services\Submissions\SubmissionService;
use App\Support\UploadDiagnostics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentSubmissionController extends Controller
{
    public function __construct(
        private readonly SubmissionService $submissionService,
    ) {}

    public function store(Request $request, Module $module): RedirectResponse
    {
        UploadDiagnostics::assertUploadsSucceeded($request, [
            'backend_zip' => 'Backend ZIP',
            'frontend_zip' => 'Frontend ZIP',
        ]);

        $request->validate([
            'backend_zip' => ['nullable', 'file', 'mimes:zip', 'max:51200'],
            'frontend_zip' => ['nullable', 'file', 'mimes:zip', 'max:51200'],
        ]);

        /** @var Student $student */
        $student = $request->attributes->get('student');

        $submission = $this->submissionService->submit(
            student: $student,
            module: $module,
            backendZip: $request->file('backend_zip'),
            frontendZip: $request->file('frontend_zip'),
        );

        return redirect()
            ->route('student.submissions.show', $submission)
            ->with('status', "Submission #{$submission->id} queued for grading.");
    }
}
