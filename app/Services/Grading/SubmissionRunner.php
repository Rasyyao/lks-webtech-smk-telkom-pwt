<?php

namespace App\Services\Grading;

use App\Enums\ModuleFileType;
use App\Enums\StageStatus;
use App\Models\StageResult;
use App\Models\Submission;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SubmissionRunner
{
    /**
     * Run the grader via `sudo -n -u grader` and return the decoded result.json array.
     *
     * @return array<string, mixed>
     */
    public function run(Submission $submission): array
    {
        $dataDir = rtrim((string) config('grader.data_dir', '/srv/grader'), '/');
        $binary = (string) config('grader.binary', '/opt/grader/bin/grade');
        $sudoUser = (string) config('grader.sudo_user', 'grader');
        $timeout = (int) config('grader.process_timeout', 1260);

        $inboxDir = "{$dataDir}/inbox/{$submission->id}";
        $resultsDir = "{$dataDir}/results/{$submission->id}";
        $moduleDirName = "{$submission->module_id}-v{$submission->module_version}";
        $moduleDir = "{$dataDir}/modules/{$moduleDirName}";

        $this->prepareFiles($submission, $inboxDir, $moduleDir, $moduleDirName);

        try {
            $result = Process::timeout($timeout)->run(
                ['sudo', '-n', '-u', $sudoUser, $binary, (string) $submission->id],
                function (string $type, string $output) use ($submission): void {
                    if ($type !== 'out') {
                        return;
                    }

                    foreach (explode("\n", $output) as $line) {
                        $this->handleStageLine($submission, trim($line));
                    }
                },
            );

            if ($result->failed()) {
                throw new RuntimeException('Grader exited with code '.$result->exitCode());
            }

            $resultPath = "{$resultsDir}/result.json";

            if (! File::exists($resultPath)) {
                throw new RuntimeException('Grader did not produce result.json.');
            }

            $decoded = json_decode((string) File::get($resultPath), true);

            if (! is_array($decoded)) {
                throw new RuntimeException('Grader produced invalid JSON in result.json.');
            }

            $this->archiveLogs($submission, $resultsDir, $decoded);

            return $decoded;
        } finally {
            File::deleteDirectory($inboxDir);
            File::deleteDirectory($resultsDir);
        }
    }

    private function prepareFiles(Submission $submission, string $inboxDir, string $moduleDir, string $moduleDirName): void
    {
        File::ensureDirectoryExists($inboxDir);
        File::ensureDirectoryExists("{$moduleDir}/public");
        File::ensureDirectoryExists("{$moduleDir}/private");

        $meta = [
            'submission_id' => $submission->id,
            'module_dir' => $moduleDirName,
            'backend_zip' => null,
            'frontend_zip' => null,
        ];

        if ($submission->backend_path !== null && Storage::disk('local')->exists($submission->backend_path)) {
            File::copy(Storage::disk('local')->path($submission->backend_path), "{$inboxDir}/backend.zip");
            $meta['backend_zip'] = 'backend.zip';
        }

        if ($submission->frontend_path !== null && Storage::disk('local')->exists($submission->frontend_path)) {
            File::copy(Storage::disk('local')->path($submission->frontend_path), "{$inboxDir}/frontend.zip");
            $meta['frontend_zip'] = 'frontend.zip';
        }

        File::put("{$inboxDir}/meta.json", json_encode($meta, JSON_THROW_ON_ERROR));

        $module = $submission->module()->with('files')->firstOrFail();

        foreach ($module->files as $file) {
            if (! Storage::disk('local')->exists($file->path)) {
                continue;
            }

            $target = match ($file->type) {
                ModuleFileType::Dump => "{$moduleDir}/public/dump.sql",
                ModuleFileType::Collection => "{$moduleDir}/private/collection.json",
                default => null,
            };

            if ($target !== null) {
                File::copy(Storage::disk('local')->path($file->path), $target);
            }
        }
    }

    private function handleStageLine(Submission $submission, string $line): void
    {
        if ($line === '' || ! str_starts_with($line, '{')) {
            return;
        }

        $event = json_decode($line, true);

        if (! is_array($event) || ($event['event'] ?? null) !== 'stage' || ! isset($event['name'], $event['status'])) {
            return;
        }

        $stageName = (string) $event['name'];
        $stageStatus = StageStatus::tryFrom((string) $event['status']);

        if ($stageStatus === null) {
            return;
        }

        $submission->forceFill(['current_stage' => $stageName])->save();

        StageResult::query()->updateOrCreate(
            ['submission_id' => $submission->id, 'stage' => $stageName],
            [
                'status' => $stageStatus,
                'duration_ms' => isset($event['duration_ms']) ? (int) $event['duration_ms'] : null,
            ],
        );
    }

    /**
     * Copy grader log files into the website's private storage disk before results/ is deleted.
     *
     * @param  array<string, mixed>  $decoded
     */
    private function archiveLogs(Submission $submission, string $resultsDir, array &$decoded): void
    {
        if (! isset($decoded['stages']) || ! is_array($decoded['stages'])) {
            return;
        }

        foreach ($decoded['stages'] as &$stage) {
            if (! is_array($stage) || empty($stage['log'])) {
                continue;
            }

            $logFile = basename((string) $stage['log']);
            $source = "{$resultsDir}/{$logFile}";

            if (File::exists($source)) {
                $destRelative = "logs/{$submission->id}/{$logFile}";
                Storage::disk('local')->put($destRelative, (string) File::get($source));
                $stage['log'] = $destRelative;
            }
        }
    }
}
