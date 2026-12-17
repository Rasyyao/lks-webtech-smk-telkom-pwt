<?php

namespace App\Services\Submissions;

use App\Enums\ModuleFileType;
use App\Models\Module;
use App\Models\Student;
use App\Models\Submission;
use App\Services\Grading\ScoreCalculator;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class SubmissionCodeService
{
    private const MAX_READ_BYTES = 307200; // 300 KB

    private const MAX_DIFF_LINES = 2000;

    /** @var list<string> */
    private const IGNORED_SEGMENTS = [
        '__MACOSX',
        '.git',
        'vendor',
        'node_modules',
        'dist',
        '.idea',
        '.vscode',
    ];

    /** @var list<string> */
    private const IGNORED_FILENAMES = [
        '.DS_Store',
        'Thumbs.db',
    ];

    /** @var list<string> */
    private const BINARY_EXTENSIONS = [
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'bmp', 'tiff',
        'pdf', 'zip', 'tar', 'gz', 'rar', '7z',
        'woff', 'woff2', 'ttf', 'eot', 'otf',
        'mp3', 'mp4', 'mov', 'avi', 'wav',
        'exe', 'dll', 'so', 'dylib', 'sqlite', 'db',
    ];

    public function __construct(
        private readonly ScoreCalculator $scoreCalculator,
    ) {}

    public function zipAbsolutePath(Submission $submission, string $part): ?string
    {
        $relative = $part === 'frontend' ? $submission->frontend_path : $submission->backend_path;

        if (! is_string($relative) || $relative === '') {
            return null;
        }

        if (! Storage::disk('local')->exists($relative)) {
            return null;
        }

        return Storage::disk('local')->path($relative);
    }

    public function referenceZipPath(Module $module, string $part): ?string
    {
        $type = $part === 'frontend' ? ModuleFileType::ReferenceFrontend : ModuleFileType::ReferenceBackend;
        $file = $module->files()->where('type', $type)->latest('id')->first();

        if ($file === null || ! Storage::disk('local')->exists($file->path)) {
            return null;
        }

        return Storage::disk('local')->path($file->path);
    }

    /**
     * @return list<array{path: string, name: string, dir: string, size: int, crc: int, extension: string, is_key: bool}>
     */
    public function listFiles(Submission $submission, string $part): array
    {
        return $this->listFilesFromZipPath($this->zipAbsolutePath($submission, $part), $part);
    }

    /**
     * @return list<array{path: string, name: string, dir: string, size: int, crc: int, extension: string, is_key: bool}>
     */
    public function listReferenceFiles(Module $module, string $part): array
    {
        return $this->listFilesFromZipPath($this->referenceZipPath($module, $part), $part);
    }

    /**
     * @return list<array{path: string, name: string, dir: string, size: int, crc: int, extension: string, is_key: bool}>
     */
    public function listFilesFromZipPath(?string $zipPath, string $part): array
    {
        if ($zipPath === null) {
            return [];
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return [];
        }

        $files = [];
        try {
            $wrapperPrefix = $this->detectWrapperPrefix($zip, $part);

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $rawName = (string) ($stat['name'] ?? '');
                if ($rawName === '' || str_ends_with($rawName, '/')) {
                    continue;
                }

                if ($this->isSymlink($zip, $i)) {
                    continue;
                }

                $normalized = $this->normalizePath($rawName);
                if ($normalized === null || $this->shouldIgnorePath($normalized)) {
                    continue;
                }

                $displayPath = $this->stripWrapper($normalized, $wrapperPrefix);
                if ($displayPath === '') {
                    continue;
                }

                $name = basename($displayPath);
                $dir = dirname($displayPath);
                $dir = $dir === '.' ? '' : $dir;
                $extension = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));

                $files[] = [
                    'path' => $displayPath,
                    'name' => $name,
                    'dir' => $dir,
                    'size' => (int) ($stat['size'] ?? 0),
                    'crc' => (int) ($stat['crc'] ?? 0),
                    'extension' => $extension,
                    'is_key' => $this->isKeyFile($displayPath, $part),
                ];
            }
        } finally {
            $zip->close();
        }

        usort($files, fn (array $a, array $b): int => strcmp($a['path'], $b['path']));

        return $files;
    }

    /**
     * @param  list<array{path: string, name: string, dir: string, size: int, crc: int, extension: string, is_key: bool}>  $files
     * @return list<array{path: string, name: string, dir: string, size: int, crc: int, extension: string, is_key: bool}>
     */
    public function keyFiles(array $files, string $part): array
    {
        $keys = array_values(array_filter($files, fn (array $f): bool => $f['is_key']));

        usort($keys, function (array $a, array $b) use ($part): int {
            $priorityA = $this->keyFilePriority($a['path'], $part);
            $priorityB = $this->keyFilePriority($b['path'], $part);

            return $priorityA !== $priorityB
                ? $priorityA <=> $priorityB
                : strcmp($a['path'], $b['path']);
        });

        return $keys;
    }

    /**
     * Build nested directory/file tree for UI rendering.
     *
     * @param  list<array{path: string, name: string, dir: string, size: int, crc: int, extension: string, is_key: bool}>  $files
     * @return list<array<string, mixed>>
     */
    public function buildTree(array $files): array
    {
        $root = [];

        foreach ($files as $file) {
            $segments = explode('/', $file['path']);
            $cursor = &$root;

            foreach ($segments as $idx => $segment) {
                $isLeaf = $idx === count($segments) - 1;
                if ($isLeaf) {
                    $cursor['__files'][$segment] = $file;
                } else {
                    if (! isset($cursor['__dirs'][$segment])) {
                        $cursor['__dirs'][$segment] = ['__dirs' => [], '__files' => []];
                    }
                    $cursor = &$cursor['__dirs'][$segment];
                }
            }
            unset($cursor);
        }

        return $this->flattenTreeNode($root, '');
    }

    /**
     * Safely read a single file inside a submission ZIP.
     *
     * @return array{path: string, name: string, size: int, binary: bool, truncated: bool, language: string, content: string, lines: list<string>, line_count: int}|null
     */
    public function readFile(Submission $submission, string $part, string $path): ?array
    {
        return $this->readFileFromZipPath($this->zipAbsolutePath($submission, $part), $part, $path);
    }

    /**
     * Safely read a single file inside a module's Reference Backend / Frontend ZIP.
     *
     * @return array{path: string, name: string, size: int, binary: bool, truncated: bool, language: string, content: string, lines: list<string>, line_count: int}|null
     */
    public function readReferenceFile(Module $module, string $part, string $path): ?array
    {
        return $this->readFileFromZipPath($this->referenceZipPath($module, $part), $part, $path);
    }

    /**
     * @return array{path: string, name: string, size: int, binary: bool, truncated: bool, language: string, content: string, lines: list<string>, line_count: int}|null
     */
    public function readFileFromZipPath(?string $zipPath, string $part, string $path): ?array
    {
        $normalized = $this->normalizePath($path);
        if ($normalized === null || $this->shouldIgnorePath($normalized) || $zipPath === null) {
            return null;
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return null;
        }

        try {
            $wrapperPrefix = $this->detectWrapperPrefix($zip, $part);
            $index = $this->locateEntryIndex($zip, $normalized, $wrapperPrefix);
            if ($index === null || $this->isSymlink($zip, $index)) {
                return null;
            }

            $stat = $zip->statIndex($index);
            $size = (int) ($stat['size'] ?? 0);
            $name = basename($normalized);
            $extension = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));

            if (in_array($extension, self::BINARY_EXTENSIONS, true)) {
                return [
                    'path' => $normalized,
                    'name' => $name,
                    'size' => $size,
                    'binary' => true,
                    'truncated' => false,
                    'language' => 'plaintext',
                    'content' => '',
                    'lines' => [],
                    'line_count' => 0,
                ];
            }

            $stream = $zip->getStreamIndex($index);
            if ($stream === false) {
                return null;
            }

            $raw = stream_get_contents($stream, self::MAX_READ_BYTES + 1);
            fclose($stream);

            if ($raw === false) {
                return null;
            }

            $truncated = strlen($raw) > self::MAX_READ_BYTES;
            if ($truncated) {
                $raw = substr($raw, 0, self::MAX_READ_BYTES);
            }

            if (str_contains($raw, "\0")) {
                return [
                    'path' => $normalized,
                    'name' => $name,
                    'size' => $size,
                    'binary' => true,
                    'truncated' => false,
                    'language' => 'plaintext',
                    'content' => '',
                    'lines' => [],
                    'line_count' => 0,
                ];
            }

            $normalizedText = str_replace(["\r\n", "\r"], "\n", $raw);
            $lines = $normalizedText === '' ? [] : explode("\n", $normalizedText);

            return [
                'path' => $normalized,
                'name' => $name,
                'size' => $size,
                'binary' => false,
                'truncated' => $truncated,
                'language' => $this->detectLanguage($normalized),
                'content' => $normalizedText,
                'lines' => $lines,
                'line_count' => count($lines),
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Compare two submissions for a given part and list Added / Modified / Deleted files.
     *
     * @return list<array{path: string, name: string, status: string, added: int, removed: int, is_key: bool}>
     */
    public function diffSubmissions(Submission $base, Submission $head, string $part): array
    {
        return $this->diffZipPaths(
            $this->zipAbsolutePath($base, $part),
            $this->zipAbsolutePath($head, $part),
            $part,
        );
    }

    /**
     * Compare any two ZIP archives (for example Reference Solution vs Student Submission).
     *
     * @return list<array{path: string, name: string, status: string, added: int, removed: int, is_key: bool}>
     */
    public function diffZipPaths(?string $baseZipPath, ?string $headZipPath, string $part): array
    {
        $baseFiles = collect($this->listFilesFromZipPath($baseZipPath, $part))->keyBy('path');
        $headFiles = collect($this->listFilesFromZipPath($headZipPath, $part))->keyBy('path');

        $allPaths = $baseFiles->keys()->merge($headFiles->keys())->unique()->sort()->values();
        $changes = [];

        foreach ($allPaths as $path) {
            $inBase = $baseFiles->get($path);
            $inHead = $headFiles->get($path);

            if ($inBase === null && $inHead !== null) {
                $headFile = $this->readFileFromZipPath($headZipPath, $part, $path);
                $changes[] = [
                    'path' => $path,
                    'name' => basename($path),
                    'status' => 'added',
                    'added' => $headFile !== null && ! $headFile['binary'] ? $headFile['line_count'] : 0,
                    'removed' => 0,
                    'is_key' => $inHead['is_key'],
                ];

                continue;
            }

            if ($inBase !== null && $inHead === null) {
                $baseFile = $this->readFileFromZipPath($baseZipPath, $part, $path);
                $changes[] = [
                    'path' => $path,
                    'name' => basename($path),
                    'status' => 'deleted',
                    'added' => 0,
                    'removed' => $baseFile !== null && ! $baseFile['binary'] ? $baseFile['line_count'] : 0,
                    'is_key' => $inBase['is_key'],
                ];

                continue;
            }

            if ($inBase['crc'] === $inHead['crc'] && $inBase['size'] === $inHead['size']) {
                continue;
            }

            $baseFile = $this->readFileFromZipPath($baseZipPath, $part, $path);
            $headFile = $this->readFileFromZipPath($headZipPath, $part, $path);

            $added = 0;
            $removed = 0;

            if (
                $baseFile !== null
                && $headFile !== null
                && ! $baseFile['binary']
                && ! $headFile['binary']
            ) {
                $diffRows = $this->diffFileLines($baseFile['content'], $headFile['content']);
                foreach ($diffRows as $row) {
                    if ($row['type'] === 'add') {
                        $added++;
                    } elseif ($row['type'] === 'remove') {
                        $removed++;
                    }
                }
            }

            $changes[] = [
                'path' => $path,
                'name' => basename($path),
                'status' => 'modified',
                'added' => $added,
                'removed' => $removed,
                'is_key' => $inHead['is_key'],
            ];
        }

        usort($changes, function (array $a, array $b): int {
            if ($a['is_key'] !== $b['is_key']) {
                return $a['is_key'] ? -1 : 1;
            }

            return strcmp($a['path'], $b['path']);
        });

        return $changes;
    }

    /**
     * Compute a GitHub-style unified line diff with surrounding context hunks.
     *
     * @return list<array{type: string, old_line: ?int, new_line: ?int, text: string}>
     */
    public function diffFileLines(?string $oldContent, ?string $newContent, int $context = 3): array
    {
        $oldLines = ($oldContent === null || $oldContent === '') ? [] : explode("\n", str_replace(["\r\n", "\r"], "\n", $oldContent));
        $newLines = ($newContent === null || $newContent === '') ? [] : explode("\n", str_replace(["\r\n", "\r"], "\n", $newContent));

        if ($oldLines === [] && $newLines === []) {
            return [];
        }

        if ($oldLines === []) {
            return array_values(array_map(
                fn (string $line, int $i): array => [
                    'type' => 'add',
                    'old_line' => null,
                    'new_line' => $i + 1,
                    'text' => $line,
                ],
                $newLines,
                array_keys($newLines),
            ));
        }

        if ($newLines === []) {
            return array_values(array_map(
                fn (string $line, int $i): array => [
                    'type' => 'remove',
                    'old_line' => $i + 1,
                    'new_line' => null,
                    'text' => $line,
                ],
                $oldLines,
                array_keys($oldLines),
            ));
        }

        if (count($oldLines) > self::MAX_DIFF_LINES || count($newLines) > self::MAX_DIFF_LINES) {
            return [
                [
                    'type' => 'hunk',
                    'old_line' => null,
                    'new_line' => null,
                    'text' => 'File exceeds 2,000 lines; inspect in Browse mode for full content.',
                ],
            ];
        }

        $operations = $this->computeLcsOperations($oldLines, $newLines);

        return $this->collapseContext($operations, $context);
    }

    /**
     * Gather all active students' latest submissions for a module and read the selected file side-by-side.
     *
     * @return list<array{student: Student, submission: ?Submission, file: ?array<string, mixed>, score: ?float}>
     */
    public function compareStudentsOnFile(Module $module, string $part, string $filePath): array
    {
        $pathColumn = $part === 'frontend' ? 'frontend_path' : 'backend_path';
        $students = Student::query()->where('is_active', true)->orderBy('name')->get();
        $results = [];

        foreach ($students as $student) {
            $latest = Submission::query()
                ->where('module_id', $module->id)
                ->where('student_id', $student->id)
                ->where('is_module_check', false)
                ->whereNotNull($pathColumn)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->first();

            $file = ($latest !== null && $filePath !== '')
                ? $this->readFile($latest, $part, $filePath)
                : null;

            $score = $latest !== null
                ? ($part === 'frontend'
                    ? $this->scoreCalculator->effectiveFrontendScore($latest)
                    : $this->scoreCalculator->effectiveBackendScore($latest))
                : null;

            $results[] = [
                'student' => $student,
                'submission' => $latest,
                'file' => $file,
                'score' => $score,
            ];
        }

        return $results;
    }

    /**
     * Return sorted union of file paths across the module's reference ZIP and all active students' latest submissions.
     *
     * @return list<array{path: string, count: int, is_key: bool}>
     */
    public function commonFilePathsForModule(Module $module, string $part): array
    {
        $pathColumn = $part === 'frontend' ? 'frontend_path' : 'backend_path';
        $students = Student::query()->where('is_active', true)->pluck('id');
        $pathCounts = [];
        $keyMap = [];

        foreach ($this->listReferenceFiles($module, $part) as $file) {
            $p = $file['path'];
            $pathCounts[$p] = $pathCounts[$p] ?? 0;
            $keyMap[$p] = $file['is_key'];
        }

        foreach ($students as $studentId) {
            $latest = Submission::query()
                ->where('module_id', $module->id)
                ->where('student_id', $studentId)
                ->where('is_module_check', false)
                ->whereNotNull($pathColumn)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->first();

            if ($latest === null) {
                continue;
            }

            foreach ($this->listFiles($latest, $part) as $file) {
                $p = $file['path'];
                $pathCounts[$p] = ($pathCounts[$p] ?? 0) + 1;
                $keyMap[$p] = $file['is_key'];
            }
        }

        $items = [];
        foreach ($pathCounts as $path => $count) {
            $items[] = [
                'path' => $path,
                'count' => $count,
                'is_key' => $keyMap[$path],
            ];
        }

        usort($items, function (array $a, array $b) use ($part): int {
            if ($a['is_key'] !== $b['is_key']) {
                return $a['is_key'] ? -1 : 1;
            }

            $prioA = $this->keyFilePriority($a['path'], $part);
            $prioB = $this->keyFilePriority($b['path'], $part);
            if ($prioA !== $prioB) {
                return $prioA <=> $prioB;
            }

            return strcmp($a['path'], $b['path']);
        });

        return $items;
    }

    public function detectLanguage(string $path): string
    {
        $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'php' => 'php',
            'vue', 'html', 'htm', 'xml', 'svg' => 'xml',
            'js', 'mjs', 'cjs' => 'javascript',
            'ts', 'mts' => 'typescript',
            'css', 'scss' => 'css',
            'json' => 'json',
            'sql' => 'sql',
            'sh', 'bash' => 'bash',
            'yml', 'yaml' => 'yaml',
            default => 'plaintext',
        };
    }

    private function detectWrapperPrefix(ZipArchive $zip, string $part): string
    {
        $anchor = $part === 'frontend' ? 'package.json' : 'composer.json';
        $topFolders = [];
        $hasAnchorAtRoot = false;
        $entries = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $rawName = $zip->getNameIndex($i);
            if ($rawName === false || str_ends_with($rawName, '/')) {
                continue;
            }

            $normalized = $this->normalizePath($rawName);
            if ($normalized === null || $this->shouldIgnorePath($normalized)) {
                continue;
            }

            if ($normalized === $anchor) {
                $hasAnchorAtRoot = true;

                break;
            }

            $entries[] = $normalized;
            $slashPos = strpos($normalized, '/');
            if ($slashPos === false) {
                return '';
            }

            $topFolders[substr($normalized, 0, $slashPos)] = true;
            if (count($topFolders) > 1) {
                return '';
            }
        }

        if ($hasAnchorAtRoot || count($topFolders) !== 1) {
            return '';
        }

        $prefix = array_key_first($topFolders).'/';

        return in_array($prefix.$anchor, $entries, true) ? $prefix : '';
    }

    private function stripWrapper(string $normalizedPath, string $wrapperPrefix): string
    {
        if ($wrapperPrefix !== '' && str_starts_with($normalizedPath, $wrapperPrefix)) {
            return substr($normalizedPath, strlen($wrapperPrefix));
        }

        return $normalizedPath;
    }

    private function normalizePath(string $raw): ?string
    {
        if (str_contains($raw, "\0")) {
            return null;
        }

        $path = str_replace('\\', '/', $raw);
        $path = ltrim($path, '/');

        while (str_starts_with($path, './')) {
            $path = substr($path, 2);
        }

        if ($path === '') {
            return null;
        }

        $segments = explode('/', $path);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }
        }

        return implode('/', $segments);
    }

    private function shouldIgnorePath(string $normalizedPath): bool
    {
        $segments = explode('/', $normalizedPath);
        foreach ($segments as $segment) {
            if (in_array($segment, self::IGNORED_SEGMENTS, true)) {
                return true;
            }
        }

        return in_array(basename($normalizedPath), self::IGNORED_FILENAMES, true);
    }

    private function isSymlink(ZipArchive $zip, int $index): bool
    {
        $opsys = 0;
        $attr = 0;
        if (! $zip->getExternalAttributesIndex($index, $opsys, $attr)) {
            return false;
        }

        return (($attr >> 16) & 0170000) === 0120000;
    }

    private function locateEntryIndex(ZipArchive $zip, string $normalizedPath, string $wrapperPrefix = ''): ?int
    {
        $candidates = $wrapperPrefix !== ''
            ? [$wrapperPrefix.$normalizedPath, $normalizedPath]
            : [$normalizedPath];

        foreach ($candidates as $candidate) {
            $exact = $zip->locateName($candidate);
            if ($exact !== false) {
                return $exact;
            }
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false) {
                continue;
            }

            $normalized = $this->normalizePath($name);
            if ($normalized !== null && $this->stripWrapper($normalized, $wrapperPrefix) === $normalizedPath) {
                return $i;
            }
        }

        return null;
    }

    private function isKeyFile(string $path, string $part): bool
    {
        if ($part === 'frontend') {
            return preg_match('#^(src/(router|views|pages|components|stores|services|api)|src/App\.vue|src/main\.(js|ts)|package\.json)#i', $path) === 1;
        }

        return preg_match('#^(routes/api\.php|app/Http/(Controllers|Requests|Resources|Middleware)/|app/Models/|app/Services/|database/(migrations|seeders)/)#i', $path) === 1;
    }

    private function keyFilePriority(string $path, string $part): int
    {
        if ($part === 'frontend') {
            return match (true) {
                str_contains($path, 'src/router') => 1,
                str_contains($path, 'src/services') || str_contains($path, 'src/api') => 2,
                str_contains($path, 'src/views') || str_contains($path, 'src/pages') => 3,
                str_contains($path, 'src/components') => 4,
                $path === 'src/App.vue' => 5,
                $path === 'package.json' => 6,
                default => 10,
            };
        }

        return match (true) {
            $path === 'routes/api.php' => 1,
            str_starts_with($path, 'app/Http/Controllers/') => 2,
            str_starts_with($path, 'app/Models/') => 3,
            str_starts_with($path, 'app/Http/Requests/') => 4,
            str_starts_with($path, 'app/Http/Resources/') => 5,
            str_starts_with($path, 'database/migrations/') => 6,
            default => 10,
        };
    }

    /**
     * @param  array<string, mixed>  $node
     * @return list<array<string, mixed>>
     */
    private function flattenTreeNode(array $node, string $prefix): array
    {
        $items = [];

        $dirs = $node['__dirs'] ?? [];
        ksort($dirs);
        foreach ($dirs as $dirName => $childNode) {
            $dirPath = $prefix === '' ? $dirName : "{$prefix}/{$dirName}";
            $items[] = [
                'type' => 'dir',
                'name' => $dirName,
                'path' => $dirPath,
                'children' => $this->flattenTreeNode($childNode, $dirPath),
            ];
        }

        $files = $node['__files'] ?? [];
        ksort($files);
        foreach ($files as $file) {
            $items[] = [
                'type' => 'file',
                'name' => $file['name'],
                'path' => $file['path'],
                'size' => $file['size'],
                'is_key' => $file['is_key'],
            ];
        }

        return $items;
    }

    /**
     * @param  list<string>  $old
     * @param  list<string>  $new
     * @return list<array{type: string, old_line: ?int, new_line: ?int, text: string}>
     */
    private function computeLcsOperations(array $old, array $new): array
    {
        $prefix = 0;
        $oldLen = count($old);
        $newLen = count($new);

        while ($prefix < $oldLen && $prefix < $newLen && $old[$prefix] === $new[$prefix]) {
            $prefix++;
        }

        $suffix = 0;
        while (
            $suffix < ($oldLen - $prefix)
            && $suffix < ($newLen - $prefix)
            && $old[$oldLen - 1 - $suffix] === $new[$newLen - 1 - $suffix]
        ) {
            $suffix++;
        }

        $ops = [];
        for ($i = 0; $i < $prefix; $i++) {
            $ops[] = ['type' => 'context', 'old_line' => $i + 1, 'new_line' => $i + 1, 'text' => $old[$i]];
        }

        $midOld = array_slice($old, $prefix, $oldLen - $prefix - $suffix);
        $midNew = array_slice($new, $prefix, $newLen - $prefix - $suffix);

        $m = count($midOld);
        $n = count($midNew);

        if ($m > 0 || $n > 0) {
            $dp = array_fill(0, $m + 1, array_fill(0, $n + 1, 0));

            for ($i = $m - 1; $i >= 0; $i--) {
                for ($j = $n - 1; $j >= 0; $j--) {
                    if ($midOld[$i] === $midNew[$j]) {
                        $dp[$i][$j] = $dp[$i + 1][$j + 1] + 1;
                    } else {
                        $dp[$i][$j] = max($dp[$i + 1][$j], $dp[$i][$j + 1]);
                    }
                }
            }

            $i = 0;
            $j = 0;
            while ($i < $m && $j < $n) {
                if ($midOld[$i] === $midNew[$j]) {
                    $ops[] = [
                        'type' => 'context',
                        'old_line' => $prefix + $i + 1,
                        'new_line' => $prefix + $j + 1,
                        'text' => $midOld[$i],
                    ];
                    $i++;
                    $j++;
                } elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
                    $ops[] = [
                        'type' => 'remove',
                        'old_line' => $prefix + $i + 1,
                        'new_line' => null,
                        'text' => $midOld[$i],
                    ];
                    $i++;
                } else {
                    $ops[] = [
                        'type' => 'add',
                        'old_line' => null,
                        'new_line' => $prefix + $j + 1,
                        'text' => $midNew[$j],
                    ];
                    $j++;
                }
            }

            while ($i < $m) {
                $ops[] = [
                    'type' => 'remove',
                    'old_line' => $prefix + $i + 1,
                    'new_line' => null,
                    'text' => $midOld[$i],
                ];
                $i++;
            }

            while ($j < $n) {
                $ops[] = [
                    'type' => 'add',
                    'old_line' => null,
                    'new_line' => $prefix + $j + 1,
                    'text' => $midNew[$j],
                ];
                $j++;
            }
        }

        for ($k = 0; $k < $suffix; $k++) {
            $oldIdx = $oldLen - $suffix + $k;
            $newIdx = $newLen - $suffix + $k;
            $ops[] = [
                'type' => 'context',
                'old_line' => $oldIdx + 1,
                'new_line' => $newIdx + 1,
                'text' => $old[$oldIdx],
            ];
        }

        return $ops;
    }

    /**
     * @param  list<array{type: string, old_line: ?int, new_line: ?int, text: string}>  $ops
     * @return list<array{type: string, old_line: ?int, new_line: ?int, text: string}>
     */
    private function collapseContext(array $ops, int $context): array
    {
        $total = count($ops);
        $visible = array_fill(0, $total, false);

        for ($i = 0; $i < $total; $i++) {
            if ($ops[$i]['type'] !== 'context') {
                $start = max(0, $i - $context);
                $end = min($total - 1, $i + $context);
                for ($j = $start; $j <= $end; $j++) {
                    $visible[$j] = true;
                }
            }
        }

        $result = [];
        $skipped = 0;

        for ($i = 0; $i < $total; $i++) {
            if ($visible[$i]) {
                if ($skipped > 0) {
                    $result[] = [
                        'type' => 'hunk',
                        'old_line' => null,
                        'new_line' => null,
                        'text' => "... {$skipped} unchanged lines hidden ...",
                    ];
                    $skipped = 0;
                }
                $result[] = $ops[$i];
            } else {
                $skipped++;
            }
        }

        if ($skipped > 0 && $result !== []) {
            $result[] = [
                'type' => 'hunk',
                'old_line' => null,
                'new_line' => null,
                'text' => "... {$skipped} unchanged lines hidden ...",
            ];
        }

        return $result;
    }
}
