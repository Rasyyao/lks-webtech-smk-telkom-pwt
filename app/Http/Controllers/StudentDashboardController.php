<?php

namespace App\Http\Controllers;

use App\Enums\ModuleFileType;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\Screenshot;
use App\Models\Student;
use App\Models\Submission;
use App\Services\Reports\StudentProgressService;
use App\Services\Students\StudentSessionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentDashboardController extends Controller
{
    public function __construct(
        private readonly StudentSessionService $studentSession,
        private readonly StudentProgressService $progressService,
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

        $ongoingModule = Module::query()
            ->ongoing(now()->utc())
            ->with('files')
            ->first();

        $ongoingPublicFiles = $ongoingModule !== null
            ? $ongoingModule->files
                ->filter(fn (ModuleFile $file): bool => $file->type->isPublic())
                ->sortBy(fn (ModuleFile $file): int => $file->type === ModuleFileType::Soal ? 0 : 1)
                ->values()
            : collect();

        return view('student.dashboard', [
            'student' => $student,
            'submissions' => $submissions,
            'progress' => $this->progressService->forStudent($student),
            'ongoingModule' => $ongoingModule,
            'ongoingPublicFiles' => $ongoingPublicFiles,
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

    public function showScreenshot(Request $request, Submission $submission, Screenshot $screenshot): StreamedResponse
    {
        abort_if($screenshot->submission_id !== $submission->id, 404);
        abort_unless($this->studentSession->canViewSubmission($request, $submission), 403);
        abort_if(! Storage::disk('local')->exists($screenshot->path), 404);

        return Storage::disk('local')->response($screenshot->path);
    }
}
