<?php

namespace App\Services\Reports;

use App\Models\Module;
use App\Models\Student;
use App\Services\Grading\LeaderboardService;
use Carbon\CarbonInterface;

class ReportService
{
    public function __construct(
        private readonly StudentProgressService $progressService,
        private readonly LeaderboardService $leaderboardService,
    ) {}

    /**
     * Build structured report data for one student or all students.
     * Rankings are included ONLY in the all-students report (never in one-student reports).
     *
     * @return array<string, mixed>
     */
    public function build(
        ?Student $student = null,
        ?Module $module = null,
        ?CarbonInterface $fromUtc = null,
        ?CarbonInterface $toUtc = null,
        ?string $coachNote = null,
    ): array {
        $students = $student !== null
            ? collect([$student])
            : Student::query()->orderBy('name')->get();

        $entries = [];
        foreach ($students as $s) {
            $entries[] = $this->progressService->forStudent($s, $fromUtc, $toUtc, $module);
        }

        $isAllStudents = $student === null;
        $rankings = $isAllStudents
            ? $this->leaderboardService->combinedRankings($module)->all()
            : null;

        return [
            'is_all_students' => $isAllStudents,
            'coach_note' => filled($coachNote) ? trim((string) $coachNote) : null,
            'entries' => $entries,
            'rankings' => $rankings,
            'generated_at' => now()->timezone((string) config('app.display_timezone', 'Asia/Jakarta'))->format('d M Y H:i').' WIB',
        ];
    }

    /**
     * @param  array<string, mixed>  $reportData
     */
    public function toCsv(array $reportData): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, [
            'Student',
            'Module',
            'Attempts',
            'Best Backend',
            'Best Frontend',
            'Best Score',
            'Missed',
            'Improvement',
        ]);

        foreach ($reportData['entries'] as $entry) {
            $studentName = $entry['student']->name;
            foreach ($entry['modules'] as $row) {
                fputcsv($handle, [
                    $studentName,
                    $row['module']->title,
                    $row['attempts'],
                    $row['best_backend'] !== null ? number_format($row['best_backend'], 2) : '',
                    $row['best_frontend'] !== null ? number_format($row['best_frontend'], 2) : '',
                    number_format($row['best_score'], 2),
                    $row['missed'] ? 'Yes' : 'No',
                    number_format($row['improvement'], 2),
                ]);
            }
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Build a clean, valid PDF 1.4 binary document containing the report data.
     *
     * @param  array<string, mixed>  $reportData
     */
    public function toPdf(array $reportData): string
    {
        $lines = [
            'LKS Web Technology Training Report',
            'Generated: '.$reportData['generated_at'],
            '',
        ];

        if (! empty($reportData['coach_note'])) {
            $lines[] = 'Coach Note: '.$reportData['coach_note'];
            $lines[] = '';
        }

        if ($reportData['is_all_students'] && ! empty($reportData['rankings'])) {
            $lines[] = '--- Leaderboard Ranking ---';
            foreach ($reportData['rankings'] as $rankRow) {
                $lines[] = sprintf(
                    '#%d %s | Combined: %.2f | BE: %.2f | FE: %.2f',
                    $rankRow['rank'],
                    $rankRow['student']->name,
                    $rankRow['score'],
                    $rankRow['backend_avg'],
                    $rankRow['frontend_avg'],
                );
            }
            $lines[] = '';
        }

        foreach ($reportData['entries'] as $entry) {
            $lines[] = 'Student: '.$entry['student']->name
                .' | Avg: '.number_format($entry['overall_average'], 2)
                .' | Missed: '.$entry['missed_modules_count'];

            foreach ($entry['modules'] as $row) {
                $lines[] = sprintf(
                    '  - %s | Attempts: %d | BE: %s | FE: %s | Best: %.2f | %s',
                    $row['module']->title,
                    $row['attempts'],
                    $row['best_backend'] !== null ? number_format($row['best_backend'], 2) : '-',
                    $row['best_frontend'] !== null ? number_format($row['best_frontend'], 2) : '-',
                    $row['best_score'],
                    $row['missed'] ? 'MISSED' : 'OK',
                );
            }

            if (! empty($entry['most_failed_items'])) {
                $failedSummary = collect($entry['most_failed_items'])
                    ->map(fn ($i) => "[{$i['code']}] ({$i['fail_count']}x)")
                    ->implode(', ');
                $lines[] = '  Most failed: '.$failedSummary;
            }

            $lines[] = '';
        }

        return $this->renderMinimalPdf($lines);
    }

    /**
     * @param  list<string>  $lines
     */
    private function renderMinimalPdf(array $lines): string
    {
        $streamLines = ["BT\n/F1 10 Tf\n40 780 Td\n14 TL"];
        foreach (array_slice($lines, 0, 50) as $index => $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', ' ', $line) ?? '');
            $streamLines[] = ($index === 0 ? "({$safe}) Tj" : "T* ({$safe}) Tj");
        }
        $streamLines[] = 'ET';
        $stream = implode("\n", $streamLines);

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            5 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
