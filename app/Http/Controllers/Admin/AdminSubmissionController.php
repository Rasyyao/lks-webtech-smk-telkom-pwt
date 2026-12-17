<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Controller;
use App\Jobs\GradeSubmission;
use App\Models\Module;
use App\Models\Student;
use App\Models\Submission;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        $studentId = $request->query('student_id');
        $moduleId = $request->query('module_id');
        $status = $request->query('status');
        $date = $request->query('date');

        $query = Submission::query()
            ->where('is_module_check', false)
            ->with(['student', 'module'])
            ->when(filled($studentId), fn ($q) => $q->where('student_id', (int) $studentId))
            ->when(filled($moduleId), fn ($q) => $q->where('module_id', (int) $moduleId))
            ->when(filled($status), fn ($q) => $q->where('status', $status));

        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $startUtc = Carbon::createFromFormat('Y-m-d', $date, $displayTimezone)->startOfDay()->utc();
            $endUtc = Carbon::createFromFormat('Y-m-d', $date, $displayTimezone)->endOfDay()->utc();
            $query->whereBetween('created_at', [$startUtc, $endUtc]);
        }

        $submissions = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.submissions.index', [
            'submissions' => $submissions,
            'students' => Student::query()->orderBy('name')->get(),
            'modules' => Module::query()->orderBy('title')->get(),
            'statuses' => SubmissionStatus::cases(),
            'filters' => [
                'student_id' => $studentId,
                'module_id' => $moduleId,
                'status' => $status,
                'date' => $date,
            ],
            'displayTimezone' => $displayTimezone,
        ]);
    }

    public function show(Submission $submission): View
    {
        return view('admin.submissions.show', [
            'submission' => $submission->load(['student', 'module']),
        ]);
    }

    public function code(Submission $submission): View
    {
        return view('admin.submissions.code', [
            'submission' => $submission->load(['student', 'module']),
        ]);
    }

    public function downloadZip(Submission $submission, string $part): StreamedResponse
    {
        abort_unless(in_array($part, ['backend', 'frontend'], true), 404);

        $path = $part === 'frontend' ? $submission->frontend_path : $submission->backend_path;
        abort_if(! is_string($path) || $path === '' || ! Storage::disk('local')->exists($path), 404);

        $filename = "submission-{$submission->id}-{$part}.zip";

        return Storage::disk('local')->download($path, $filename);
    }

    public function regrade(Submission $submission): RedirectResponse
    {
        // Keep design_rating, is_late, and override fields per DATA_MODEL.md
        $submission->forceFill([
            'status' => SubmissionStatus::Queued,
            'current_stage' => null,
            'status_message' => null,
            'started_at' => null,
            'finished_at' => null,
        ])->save();

        GradeSubmission::dispatch($submission->id);

        return redirect()
            ->route('admin.submissions.show', $submission)
            ->with('status', "Submission #{$submission->id} queued for regrading.");
    }

    public function regradeStoredFrontends(): RedirectResponse
    {
        $submissions = Submission::query()
            ->where('is_module_check', false)
            ->whereNotNull('frontend_path')
            ->whereNull('frontend_auto_score')
            ->get();

        foreach ($submissions as $submission) {
            $submission->forceFill([
                'status' => SubmissionStatus::Queued,
                'current_stage' => null,
                'status_message' => null,
                'started_at' => null,
                'finished_at' => null,
            ])->save();

            GradeSubmission::dispatch($submission->id);
        }

        return back()->with('status', 'Queued '.$submissions->count().' stored frontend submission(s) for regrading.');
    }

    public function override(Request $request, Submission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'backend_override' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'frontend_override' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'override_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $backendOverride = filled($validated['backend_override'] ?? null)
            ? round((float) $validated['backend_override'], 2)
            : null;
        $frontendOverride = filled($validated['frontend_override'] ?? null)
            ? round((float) $validated['frontend_override'], 2)
            : null;
        $reason = filled($validated['override_reason'] ?? null)
            ? trim((string) $validated['override_reason'])
            : null;

        if (($backendOverride !== null || $frontendOverride !== null) && $reason === null) {
            return back()
                ->withErrors(['override_reason' => 'A reason is required when setting a score override.'])
                ->withInput();
        }

        $submission->forceFill([
            'backend_override' => $backendOverride,
            'frontend_override' => $frontendOverride,
            'override_reason' => ($backendOverride === null && $frontendOverride === null) ? null : $reason,
        ])->save();

        return redirect()
            ->route('admin.submissions.show', $submission)
            ->with('status', 'Score override saved.');
    }

    public function rateDesign(Request $request, Submission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'design_rating' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        $submission->forceFill([
            'design_rating' => (int) $validated['design_rating'],
        ])->save();

        return redirect()
            ->route('admin.submissions.show', $submission)
            ->with('status', 'Design rating saved.');
    }
}
