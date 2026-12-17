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
        $useSudo = app()->environment('production') || (bool) config('grader.use_sudo', true);
        $timeout = (int) config('grader.process_timeout', 1260);

        $inboxDir = "{$dataDir}/inbox/{$submission->id}";
        $resultsDir = "{$dataDir}/results/{$submission->id}";
        $moduleDirName = "{$submission->module_id}-v{$submission->module_version}";
        $moduleDir = "{$dataDir}/modules/{$moduleDirName}";

        $command = $useSudo
            ? ['sudo', '-n', '-u', $sudoUser, $binary, (string) $submission->id]
            : [$binary, (string) $submission->id];

        $this->resetTerminalLog($submission);
        $this->appendTerminalLog($submission, "=== Grading run #{$submission->id} started (module {$moduleDirName}) ===");
        $this->appendTerminalLog($submission, "Data dir: {$dataDir}");
        $this->appendTerminalLog($submission, '$ '.implode(' ', $command));

        $this->prepareFiles($submission, $dataDir, $inboxDir, $moduleDir, $moduleDirName);

        $graderEnv = [
            'GRADER_DATA_DIR' => $dataDir,
            'GRADER_DB_CONNECTION' => (string) config('grader.db.connection', 'mysql'),
            'GRADER_DB_HOST' => (string) config('grader.db.host', '127.0.0.1'),
            'GRADER_DB_PORT' => (string) config('grader.db.port', '3306'),
            'GRADER_DB_DATABASE' => (string) config('grader.db.database', 'grading_db'),
            'GRADER_DB_PREFIX' => (string) config('grader.db.prefix', 'grading_run'),
            'GRADER_DB_RANDOMIZE' => config('grader.db.randomize', true) ? 'true' : 'false',
            'GRADER_DB_USERNAME' => (string) config('grader.db.username', 'grader'),
            'GRADER_DB_PASSWORD' => (string) config('grader.db.password', ''),
        ];

        try {
            $result = Process::timeout($timeout)
                ->env($graderEnv)
                ->run(
                    $command,
                    function (string $type, string $output) use ($submission): void {
                        $prefix = $type === 'err' ? '[stderr] ' : '';

                        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $output)) as $rawLine) {
                            $trimmed = trim($rawLine);
                            if ($trimmed === '') {
                                continue;
                            }

                            $this->appendTerminalLog($submission, $prefix.$trimmed);

                            if ($type === 'out') {
                                $this->handleStageLine($submission, $trimmed);
                            }
                        }
                    },
                );

            if ($result->failed()) {
                $exitCode = $result->exitCode();
                $errTail = trim($result->errorOutput());
                $this->appendTerminalLog($submission, "=== Process exited with code {$exitCode} ===");
                if ($errTail !== '') {
                    $this->appendTerminalLog($submission, "[error] {$errTail}");
                }

                throw new RuntimeException('Grader exited with code '.$exitCode.($errTail !== '' ? ': '.$errTail : ''));
            }

            $resultPath = "{$resultsDir}/result.json";

            if (! File::exists($resultPath)) {
                $this->appendTerminalLog($submission, '[error] Grader did not produce result.json.');

                throw new RuntimeException('Grader did not produce result.json.');
            }

            $decoded = json_decode((string) File::get($resultPath), true);

            if (! is_array($decoded)) {
                $this->appendTerminalLog($submission, '[error] Grader produced invalid JSON in result.json.');

                throw new RuntimeException('Grader produced invalid JSON in result.json.');
            }

            $this->archiveLogs($submission, $resultsDir, $decoded);

            $resultStatus = (string) ($decoded['status'] ?? 'unknown');
            $resultMessage = trim((string) ($decoded['status_message'] ?? $decoded['message'] ?? ''));

            if ($resultMessage !== '') {
                $this->appendTerminalLog($submission, "[result] status={$resultStatus}: {$resultMessage}");
            }

            $this->appendTerminalLog($submission, "=== Grading run #{$submission->id} finished (status: {$resultStatus}) ===");

            return $decoded;
        } finally {
            if (File::isDirectory($inboxDir)) {
                File::deleteDirectory($inboxDir);
            }
            if (File::isDirectory($resultsDir)) {
                File::deleteDirectory($resultsDir);
            }
        }
    }

    private function prepareFiles(Submission $submission, string $dataDir, string $inboxDir, string $moduleDir, string $moduleDirName): void
    {
        try {
            File::ensureDirectoryExists($inboxDir);
            File::ensureDirectoryExists("{$moduleDir}/public");
            File::ensureDirectoryExists("{$moduleDir}/private");
        } catch (\Throwable $e) {
            throw new RuntimeException(
                "Cannot create grader workspace inside '{$dataDir}' ({$e->getMessage()}). Set a writable GRADER_DATA_DIR in .env (for example storage/app/grader locally, or create /srv/grader owned by grader on Linux).",
                0,
                $e,
            );
        }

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

        $moduleConfig = array_merge([
            'slug' => $module->slug,
            'title' => $module->title,
            'weights' => [
                'backend' => $module->backend_weight,
                'frontend' => $module->frontend_weight,
            ],
        ], is_array($module->config) ? $module->config : []);

        File::put("{$moduleDir}/module.json", json_encode($moduleConfig, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        foreach ($module->files as $file) {
            if (! Storage::disk('local')->exists($file->path)) {
                continue;
            }

            $target = match ($file->type) {
                ModuleFileType::Dump => "{$moduleDir}/public/dump.sql",
                ModuleFileType::Collection => "{$moduleDir}/private/collection.json",
                ModuleFileType::PlaywrightSpec => "{$moduleDir}/private/module.spec.ts",
                ModuleFileType::ReferenceBackend => "{$moduleDir}/private/reference-backend.zip",
                ModuleFileType::ReferenceFrontend => "{$moduleDir}/private/reference-frontend.zip",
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
    private function resetTerminalLog(Submission $submission): void
    {
        Storage::disk('local')->put("logs/{$submission->id}/terminal.log", '');
    }

    private function appendTerminalLog(Submission $submission, string $line): void
    {
        $timestamp = now()->timezone((string) config('app.display_timezone', 'Asia/Jakarta'))->format('H:i:s');
        Storage::disk('local')->append("logs/{$submission->id}/terminal.log", "[{$timestamp} WIB] {$line}");
    }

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
