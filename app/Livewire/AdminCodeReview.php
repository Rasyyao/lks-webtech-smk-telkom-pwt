<?php

namespace App\Livewire;

use App\Models\Module;
use App\Models\Submission;
use App\Models\SubmissionCodeComment;
use App\Services\Submissions\SubmissionCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class AdminCodeReview extends Component
{
    public ?Submission $submission = null;

    public Module $module;

    public string $part = 'backend';

    public string $mode = 'browse'; // browse | diff | students

    public string $selectedPath = '';

    public string $search = '';

    public string $compareTarget = ''; // 'reference' | '<submission_id>' | ''

    public ?int $commentingLine = null;

    public string $commentBody = '';

    public function mount(
        ?Submission $submission = null,
        ?Module $module = null,
        ?string $initialMode = null,
        ?string $initialPart = null,
        ?string $initialFile = null,
    ): void {
        if ($submission !== null && $submission->exists) {
            $this->submission = $submission->load(['student', 'module']);
            $this->module = $this->submission->module;
        } elseif ($module !== null && $module->exists) {
            $this->submission = null;
            $this->module = $module;
        } else {
            abort(404);
        }

        $service = app(SubmissionCodeService::class);
        $hasBackend = $this->primaryZipPath($service, 'backend') !== null;
        $hasFrontend = $this->primaryZipPath($service, 'frontend') !== null;

        if ($initialPart === 'frontend' && $hasFrontend) {
            $this->part = 'frontend';
        } elseif ($initialPart === 'backend' && $hasBackend) {
            $this->part = 'backend';
        } else {
            $this->part = $hasBackend ? 'backend' : ($hasFrontend ? 'frontend' : 'backend');
        }

        if (in_array($initialMode, ['browse', 'diff', 'students'], true)) {
            $this->mode = $initialMode;
        }

        $this->autoSelectCompareTarget();

        if (filled($initialFile)) {
            $this->selectedPath = (string) $initialFile;
        } else {
            $this->autoSelectInitialFile();
        }
    }

    public function switchPart(string $part): void
    {
        if (! in_array($part, ['backend', 'frontend'], true)) {
            return;
        }

        $this->part = $part;
        $this->search = '';
        $this->commentingLine = null;
        $this->commentBody = '';
        $this->autoSelectCompareTarget();
        $this->autoSelectInitialFile();
    }

    public function setMode(string $mode): void
    {
        if (! in_array($mode, ['browse', 'diff', 'students'], true)) {
            return;
        }

        $this->mode = $mode;
        $this->commentingLine = null;

        if ($mode === 'diff' && $this->compareTarget === '') {
            $this->autoSelectCompareTarget();
        }

        if ($this->selectedPath === '') {
            $this->autoSelectInitialFile();
        }
    }

    public function selectFile(string $path): void
    {
        $this->selectedPath = $path;
        $this->commentingLine = null;
        $this->commentBody = '';
    }

    public function compareStudentsOnCurrentFile(): void
    {
        $this->mode = 'students';
        $this->commentingLine = null;

        if ($this->selectedPath === '') {
            $this->autoSelectInitialFile();
        }
    }

    public function updatedCompareTarget(): void
    {
        $this->commentingLine = null;

        if ($this->mode === 'diff' && $this->compareTarget !== '') {
            $service = app(SubmissionCodeService::class);
            [$baseZip, $headZip] = $this->resolveDiffZipPair($service);
            if ($baseZip !== null && $headZip !== null) {
                $changes = $service->diffZipPaths($baseZip, $headZip, $this->part);
                if ($changes !== [] && ! collect($changes)->contains('path', $this->selectedPath)) {
                    $this->selectedPath = $changes[0]['path'];
                }
            }
        }
    }

    public function openCommentBox(int $line): void
    {
        if ($this->submission === null || $line < 1) {
            return;
        }

        $this->commentingLine = $this->commentingLine === $line ? null : $line;
        $this->commentBody = '';
        $this->resetValidation();
    }

    public function cancelComment(): void
    {
        $this->commentingLine = null;
        $this->commentBody = '';
        $this->resetValidation();
    }

    public function saveComment(): void
    {
        abort_unless(Auth::check(), 403);

        if ($this->submission === null || $this->selectedPath === '') {
            return;
        }

        $validated = $this->validate([
            'commentingLine' => ['required', 'integer', 'min:1'],
            'commentBody' => ['required', 'string', 'max:2000'],
        ]);

        SubmissionCodeComment::query()->create([
            'submission_id' => $this->submission->id,
            'user_id' => Auth::id(),
            'part' => $this->part,
            'file_path' => $this->selectedPath,
            'line_number' => (int) $validated['commentingLine'],
            'body' => trim($validated['commentBody']),
        ]);

        $this->commentingLine = null;
        $this->commentBody = '';
    }

    public function deleteComment(int $commentId): void
    {
        abort_unless(Auth::check(), 403);

        if ($this->submission === null) {
            return;
        }

        SubmissionCodeComment::query()
            ->where('submission_id', $this->submission->id)
            ->where('id', $commentId)
            ->delete();
    }

    public function render(SubmissionCodeService $codeService): View
    {
        $isReferenceMode = $this->submission === null;
        $hasBackend = $this->primaryZipPath($codeService, 'backend') !== null;
        $hasFrontend = $this->primaryZipPath($codeService, 'frontend') !== null;
        $hasReferenceForPart = $codeService->referenceZipPath($this->module, $this->part) !== null;

        $primaryZip = $this->primaryZipPath($codeService, $this->part);
        $allFiles = $codeService->listFilesFromZipPath($primaryZip, $this->part);
        $keyFiles = $codeService->keyFiles($allFiles, $this->part);

        $filteredFiles = $allFiles;
        if (trim($this->search) !== '') {
            $needle = strtolower(trim($this->search));
            $filteredFiles = array_values(array_filter(
                $allFiles,
                fn (array $f): bool => str_contains(strtolower($f['path']), $needle),
            ));
        }

        $tree = $codeService->buildTree($filteredFiles);
        $activeFile = $this->selectedPath !== ''
            ? $codeService->readFileFromZipPath($primaryZip, $this->part, $this->selectedPath)
            : null;

        $commentsByLine = ($this->submission !== null && $this->selectedPath !== '')
            ? SubmissionCodeComment::query()
                ->with('author:id,name')
                ->where('submission_id', $this->submission->id)
                ->where('part', $this->part)
                ->where('file_path', $this->selectedPath)
                ->orderBy('line_number')
                ->orderBy('id')
                ->get()
                ->groupBy('line_number')
            : collect();

        $commentCountsByFile = $this->submission !== null
            ? SubmissionCodeComment::query()
                ->where('submission_id', $this->submission->id)
                ->where('part', $this->part)
                ->selectRaw('file_path, COUNT(*) as total')
                ->groupBy('file_path')
                ->pluck('total', 'file_path')
                ->all()
            : [];

        $pathColumn = $this->part === 'frontend' ? 'frontend_path' : 'backend_path';
        $compareCandidates = Submission::query()
            ->with('student:id,name')
            ->where('module_id', $this->module->id)
            ->where('is_module_check', false)
            ->when($this->submission !== null, fn ($q) => $q->where('id', '!=', $this->submission->id))
            ->whereNotNull($pathColumn)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $ownCandidates = $this->submission !== null
            ? $compareCandidates->filter(fn (Submission $s): bool => $s->student_id === $this->submission->student_id)->values()
            : collect();
        $peerCandidates = $this->submission !== null
            ? $compareCandidates->filter(fn (Submission $s): bool => $s->student_id !== $this->submission->student_id)->values()
            : $compareCandidates->values();

        [$baseZip, $headZip, $baseLabel, $headLabel] = $this->resolveDiffZipPair($codeService);

        $diffFiles = [];
        $diffRows = [];
        $diffStats = ['added' => 0, 'removed' => 0];

        if ($this->mode === 'diff' && $baseZip !== null && $headZip !== null) {
            $diffFiles = $codeService->diffZipPaths($baseZip, $headZip, $this->part);

            if (trim($this->search) !== '') {
                $needle = strtolower(trim($this->search));
                $diffFiles = array_values(array_filter(
                    $diffFiles,
                    fn (array $f): bool => str_contains(strtolower($f['path']), $needle),
                ));
            }

            foreach ($diffFiles as $df) {
                $diffStats['added'] += $df['added'];
                $diffStats['removed'] += $df['removed'];
            }

            if ($this->selectedPath !== '') {
                $oldFile = $codeService->readFileFromZipPath($baseZip, $this->part, $this->selectedPath);
                $newFile = $codeService->readFileFromZipPath($headZip, $this->part, $this->selectedPath);

                if (($oldFile !== null && $oldFile['binary']) || ($newFile !== null && $newFile['binary'])) {
                    $diffRows = [[
                        'type' => 'hunk',
                        'old_line' => null,
                        'new_line' => null,
                        'text' => 'Binary file changed; line diff unavailable.',
                    ]];
                } else {
                    $diffRows = $codeService->diffFileLines(
                        $oldFile['content'] ?? null,
                        $newFile['content'] ?? null,
                    );
                }
            }
        }

        // Cross-student (+ Reference Solution) side-by-side comparison mode
        $commonModuleFiles = [];
        $studentComparisons = [];
        $referenceComparisonFile = null;

        if ($this->mode === 'students') {
            $commonModuleFiles = $codeService->commonFilePathsForModule($this->module, $this->part);

            if (trim($this->search) !== '') {
                $needle = strtolower(trim($this->search));
                $commonModuleFiles = array_values(array_filter(
                    $commonModuleFiles,
                    fn (array $f): bool => str_contains(strtolower($f['path']), $needle),
                ));
            }

            if ($this->selectedPath === '' && $commonModuleFiles !== []) {
                $this->selectedPath = $commonModuleFiles[0]['path'];
            }

            if ($this->selectedPath !== '') {
                $studentComparisons = $codeService->compareStudentsOnFile(
                    $this->module,
                    $this->part,
                    $this->selectedPath,
                );

                if ($hasReferenceForPart) {
                    $referenceComparisonFile = $codeService->readReferenceFile(
                        $this->module,
                        $this->part,
                        $this->selectedPath,
                    );
                }
            }
        }

        return view('livewire.admin-code-review', [
            'isReferenceMode' => $isReferenceMode,
            'hasBackend' => $hasBackend,
            'hasFrontend' => $hasFrontend,
            'hasReferenceForPart' => $hasReferenceForPart,
            'allFilesCount' => count($allFiles),
            'keyFiles' => $keyFiles,
            'tree' => $tree,
            'activeFile' => $activeFile,
            'commentsByLine' => $commentsByLine,
            'commentCountsByFile' => $commentCountsByFile,
            'ownCandidates' => $ownCandidates,
            'peerCandidates' => $peerCandidates,
            'hasValidDiffPair' => $baseZip !== null && $headZip !== null,
            'diffBaseLabel' => $baseLabel,
            'diffHeadLabel' => $headLabel,
            'diffFiles' => $diffFiles,
            'diffRows' => $diffRows,
            'diffStats' => $diffStats,
            'commonModuleFiles' => $commonModuleFiles,
            'studentComparisons' => $studentComparisons,
            'referenceComparisonFile' => $referenceComparisonFile,
            'displayTimezone' => (string) config('app.display_timezone', 'Asia/Jakarta'),
        ]);
    }

    private function primaryZipPath(SubmissionCodeService $service, string $part): ?string
    {
        if ($this->submission !== null) {
            return $service->zipAbsolutePath($this->submission, $part);
        }

        return $service->referenceZipPath($this->module, $part);
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: string, 3: string}
     */
    private function resolveDiffZipPair(SubmissionCodeService $service): array
    {
        if ($this->compareTarget === '') {
            return [null, null, '', ''];
        }

        if ($this->submission === null) {
            // Reference mode: Base = Reference ZIP, Head = Selected Student Submission
            $targetSub = Submission::query()
                ->with('student:id,name')
                ->where('module_id', $this->module->id)
                ->where('id', (int) $this->compareTarget)
                ->first();

            if ($targetSub === null) {
                return [null, null, '', ''];
            }

            return [
                $service->referenceZipPath($this->module, $this->part),
                $service->zipAbsolutePath($targetSub, $this->part),
                'Reference '.ucfirst($this->part),
                '#'.$targetSub->id.' ('.($targetSub->student?->name ?? 'Student').')',
            ];
        }

        // Submission mode: Head = Current Submission, Base = Reference or Selected Submission
        $headZip = $service->zipAbsolutePath($this->submission, $this->part);
        $headLabel = '#'.$this->submission->id.' ('.($this->submission->student?->name ?? 'Module Check').')';

        if ($this->compareTarget === 'reference') {
            return [
                $service->referenceZipPath($this->module, $this->part),
                $headZip,
                'Reference '.ucfirst($this->part),
                $headLabel,
            ];
        }

        $baseSub = Submission::query()
            ->with('student:id,name')
            ->where('module_id', $this->module->id)
            ->where('id', (int) $this->compareTarget)
            ->first();

        if ($baseSub === null) {
            return [null, null, '', ''];
        }

        return [
            $service->zipAbsolutePath($baseSub, $this->part),
            $headZip,
            '#'.$baseSub->id.' ('.($baseSub->student?->name ?? 'Student').')',
            $headLabel,
        ];
    }

    private function autoSelectCompareTarget(): void
    {
        $pathColumn = $this->part === 'frontend' ? 'frontend_path' : 'backend_path';
        $service = app(SubmissionCodeService::class);

        if ($this->submission === null) {
            $latestStudentSub = Submission::query()
                ->where('module_id', $this->module->id)
                ->where('is_module_check', false)
                ->whereNotNull($pathColumn)
                ->orderByDesc('id')
                ->first();

            $this->compareTarget = $latestStudentSub !== null ? (string) $latestStudentSub->id : '';

            return;
        }

        $previousOwn = Submission::query()
            ->where('module_id', $this->module->id)
            ->where('student_id', $this->submission->student_id)
            ->where('is_module_check', false)
            ->where('id', '<', $this->submission->id)
            ->whereNotNull($pathColumn)
            ->orderByDesc('id')
            ->first();

        if ($previousOwn !== null) {
            $this->compareTarget = (string) $previousOwn->id;

            return;
        }

        if ($service->referenceZipPath($this->module, $this->part) !== null) {
            $this->compareTarget = 'reference';

            return;
        }

        $peer = Submission::query()
            ->where('module_id', $this->module->id)
            ->where('is_module_check', false)
            ->where('id', '!=', $this->submission->id)
            ->whereNotNull($pathColumn)
            ->orderByDesc('id')
            ->first();

        $this->compareTarget = $peer !== null ? (string) $peer->id : '';
    }

    private function autoSelectInitialFile(): void
    {
        $service = app(SubmissionCodeService::class);
        $files = $service->listFilesFromZipPath($this->primaryZipPath($service, $this->part), $this->part);
        $keys = $service->keyFiles($files, $this->part);

        if ($keys !== []) {
            $this->selectedPath = $keys[0]['path'];
        } elseif ($files !== []) {
            $this->selectedPath = $files[0]['path'];
        } else {
            $this->selectedPath = '';
        }
    }
}
