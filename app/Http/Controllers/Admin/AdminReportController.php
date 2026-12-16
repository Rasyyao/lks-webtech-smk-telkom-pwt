<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModuleStatus;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Student;
use App\Services\Reports\ReportService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(): View
    {
        return view('admin.reports.index', [
            'students' => Student::query()->orderBy('name')->get(),
            'modules' => Module::query()->where('status', ModuleStatus::Published)->orderBy('title')->get(),
        ]);
    }

    public function csv(Request $request): Response
    {
        $data = $this->buildFromRequest($request);
        $csv = $this->reportService->toCsv($data);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="lks-report.csv"',
        ]);
    }

    public function pdf(Request $request): Response
    {
        $data = $this->buildFromRequest($request);
        $pdf = $this->reportService->toPdf($data);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="lks-report.pdf"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFromRequest(Request $request): array
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        $student = filled($request->query('student_id'))
            ? Student::query()->find((int) $request->query('student_id'))
            : null;
        $module = filled($request->query('module_id'))
            ? Module::query()->find((int) $request->query('module_id'))
            : null;
        $from = filled($request->query('from'))
            ? Carbon::createFromFormat('Y-m-d', (string) $request->query('from'), $displayTimezone)->startOfDay()->utc()
            : null;
        $to = filled($request->query('to'))
            ? Carbon::createFromFormat('Y-m-d', (string) $request->query('to'), $displayTimezone)->endOfDay()->utc()
            : null;

        return $this->reportService->build(
            student: $student,
            module: $module,
            fromUtc: $from,
            toUtc: $to,
            coachNote: $request->query('coach_note'),
        );
    }
}
