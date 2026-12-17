<div class="space-y-5">
    {{-- Review Toolbar: Part Switcher + Mode Tabs + Download --}}
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-school-border bg-white px-5 py-3.5">
        <div class="flex flex-wrap items-center gap-3">
            {{-- Backend / Frontend Switcher --}}
            <div class="inline-flex rounded-md border border-school-border bg-school-subtle p-0.5" role="group" aria-label="Submission part">
                <button
                    type="button"
                    wire:click="switchPart('backend')"
                    @disabled(! $hasBackend)
                    class="inline-flex min-h-9 items-center rounded px-3.5 py-1.5 text-xs font-semibold transition-colors disabled:opacity-40 {{ $part === 'backend' ? 'bg-school-dark text-white' : 'text-school-muted hover:text-school-dark' }}"
                >
                    Backend (Laravel)
                </button>
                <button
                    type="button"
                    wire:click="switchPart('frontend')"
                    @disabled(! $hasFrontend)
                    class="inline-flex min-h-9 items-center rounded px-3.5 py-1.5 text-xs font-semibold transition-colors disabled:opacity-40 {{ $part === 'frontend' ? 'bg-school-dark text-white' : 'text-school-muted hover:text-school-dark' }}"
                >
                    Frontend (Vue)
                </button>
            </div>

            {{-- Mode Switcher --}}
            <div class="inline-flex rounded-md border border-school-border bg-school-subtle p-0.5" role="group" aria-label="Review mode">
                <button
                    type="button"
                    wire:click="setMode('browse')"
                    class="inline-flex min-h-9 items-center rounded px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $mode === 'browse' ? 'bg-white text-school-dark shadow-2xs ring-1 ring-inset ring-school-border' : 'text-school-muted hover:text-school-dark' }}"
                >
                    Browse Files
                </button>
                <button
                    type="button"
                    wire:click="setMode('diff')"
                    class="inline-flex min-h-9 items-center rounded px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $mode === 'diff' ? 'bg-white text-school-dark shadow-2xs ring-1 ring-inset ring-school-border' : 'text-school-muted hover:text-school-dark' }}"
                >
                    Git Diff
                </button>
                <button
                    type="button"
                    wire:click="setMode('students')"
                    class="inline-flex min-h-9 items-center rounded px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $mode === 'students' ? 'bg-white text-school-dark shadow-2xs ring-1 ring-inset ring-school-border' : 'text-school-muted hover:text-school-dark' }}"
                >
                    Compare Students
                </button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span wire:loading class="text-xs font-medium text-school-primary">Loading...</span>

            @if (! $isReferenceMode && (($part === 'backend' && $hasBackend) || ($part === 'frontend' && $hasFrontend)))
                <a
                    href="{{ route('admin.submissions.download-zip', ['submission' => $submission, 'part' => $part]) }}"
                    class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-white px-3.5 py-1.5 text-xs font-semibold text-school-dark transition-colors hover:bg-school-subtle"
                >
                    Download {{ ucfirst($part) }} ZIP
                </a>
            @endif
        </div>
    </div>

    {{-- MODE 1: BROWSE FILES (GitHub Repo View + Inline Coach Notes) --}}
    @if ($mode === 'browse')
        @if (($part === 'backend' && ! $hasBackend) || ($part === 'frontend' && ! $hasFrontend))
            <div class="rounded-lg border border-school-border bg-white p-10 text-center">
                <p class="text-sm font-semibold text-school-dark">
                    {{ $isReferenceMode ? "No reference {$part} ZIP uploaded for this module." : "No {$part} ZIP uploaded in submission #{$submission->id}." }}
                </p>
                <p class="mt-1 text-xs text-school-muted">Switch to the other part tab or upload a {{ $part }} ZIP on the module page.</p>
            </div>
        @else
            <div class="grid gap-5 lg:grid-cols-12 lg:items-start">
                {{-- Left Sidebar: Search + Key Files + Folder Tree --}}
                <aside class="overflow-hidden rounded-lg border border-school-border bg-white lg:col-span-3">
                    <div class="border-b border-school-border p-3.5">
                        <label for="code-file-search" class="sr-only">Filter files by name</label>
                        <input
                            id="code-file-search"
                            type="search"
                            wire:model.live.debounce.150ms="search"
                            placeholder="Filter {{ $allFilesCount }} files (e.g. api.php)..."
                            class="block min-h-10 w-full rounded-md border border-school-border bg-school-subtle px-3 py-1.5 text-xs text-school-dark"
                        >
                    </div>

                    @if ($keyFiles !== [] && trim($search) === '')
                        <div class="border-b border-school-border bg-school-subtle/70 p-3">
                            <p class="px-1 text-[10px] font-semibold uppercase tracking-wider text-school-muted">Key Files</p>
                            <ul class="mt-1.5 space-y-0.5">
                                @foreach (array_slice($keyFiles, 0, 10) as $kf)
                                    <li>
                                        <button
                                            type="button"
                                            wire:click="selectFile('{{ addslashes($kf['path']) }}')"
                                            class="flex w-full items-center justify-between gap-2 rounded px-2 py-1 text-left font-mono text-[11px] transition-colors {{ $selectedPath === $kf['path'] ? 'bg-school-primary font-semibold text-white' : 'text-school-dark hover:bg-white' }}"
                                        >
                                            <span class="truncate">{{ $kf['path'] }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="max-h-[70vh] overflow-y-auto p-3">
                        <p class="mb-1.5 px-2 text-[10px] font-semibold uppercase tracking-wider text-school-muted">Project Tree</p>
                        @if ($tree === [])
                            <p class="px-2 py-4 text-xs text-school-muted">No files match your filter.</p>
                        @else
                            @include('livewire.partials.code-tree-node', [
                                'nodes' => $tree,
                                'selectedPath' => $selectedPath,
                                'search' => $search,
                                'commentCountsByFile' => $commentCountsByFile,
                            ])
                        @endif
                    </div>
                </aside>

                {{-- Right Code Viewer Pane --}}
                <section class="overflow-hidden rounded-lg border border-school-border bg-white lg:col-span-9">
                    @if ($activeFile === null)
                        <div class="p-12 text-center text-sm text-school-muted">
                            Select a file from the folder tree on the left to inspect its source code.
                        </div>
                    @else
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-school-border bg-school-subtle px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate font-mono text-xs font-semibold text-school-dark">{{ $activeFile['path'] }}</p>
                                <p class="mt-0.5 text-[11px] tabular-nums text-school-muted">
                                    {{ $activeFile['line_count'] }} lines &middot; {{ number_format($activeFile['size'] / 1024, 1) }} KB
                                    @if ($activeFile['truncated'])
                                        &middot; <span class="font-semibold text-amber-800">Truncated at 300 KB</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="compareStudentsOnCurrentFile"
                                    class="inline-flex min-h-9 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-semibold text-school-dark hover:bg-school-surface"
                                >
                                    Compare students on this file
                                </button>
                                @if (! $activeFile['binary'])
                                    <button
                                        type="button"
                                        data-copy-target="active-code-raw"
                                        class="inline-flex min-h-9 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-medium text-school-dark hover:bg-school-surface"
                                    >
                                        Copy
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if ($activeFile['binary'])
                            <div class="p-10 text-center">
                                <p class="text-sm font-medium text-school-dark">Binary file ({{ number_format($activeFile['size'] / 1024, 1) }} KB)</p>
                                <p class="mt-1 text-xs text-school-muted">Download the original ZIP to inspect binary assets.</p>
                            </div>
                        @else
                            <textarea id="active-code-raw" class="sr-only" aria-hidden="true">{{ $activeFile['content'] }}</textarea>
                            @if (! $isReferenceMode)
                                <div class="border-b border-school-border bg-school-subtle/40 px-5 py-2 text-[11px] text-school-muted">
                                    Click any line number to attach a private coach review note.
                                </div>
                            @endif

                            <div class="max-h-[72vh] overflow-auto bg-white" data-code-highlight-root>
                                <table class="w-full border-collapse font-mono text-xs leading-5">
                                    <tbody>
                                        @foreach ($activeFile['lines'] as $index => $lineText)
                                            @php
                                                $lineNum = $index + 1;
                                                $lineComments = $commentsByLine->get($lineNum, collect());
                                            @endphp
                                            <tr class="group hover:bg-school-subtle/80 {{ $commentingLine === $lineNum ? 'bg-amber-50/70' : '' }}">
                                                <td class="w-14 select-none border-r border-school-border bg-school-subtle/50 px-2.5 py-0.5 text-right align-top">
                                                    @if ($isReferenceMode)
                                                        <span class="font-mono text-[11px] tabular-nums text-school-muted">{{ $lineNum }}</span>
                                                    @else
                                                        <button
                                                            type="button"
                                                            wire:click="openCommentBox({{ $lineNum }})"
                                                            title="Add note on line {{ $lineNum }}"
                                                            class="inline-flex w-full items-center justify-end gap-1 font-mono text-[11px] tabular-nums text-school-muted hover:font-bold hover:text-school-primary"
                                                        >
                                                            <span class="opacity-0 transition-opacity group-hover:opacity-100 text-school-primary">+</span>
                                                            <span>{{ $lineNum }}</span>
                                                        </button>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-0.5 whitespace-pre"><code class="hljs-line language-{{ $activeFile['language'] }}" data-lang="{{ $activeFile['language'] }}">{{ $lineText === '' ? ' ' : $lineText }}</code></td>
                                            </tr>

                                            @if ($lineComments->isNotEmpty() || $commentingLine === $lineNum)
                                                <tr>
                                                    <td colspan="2" class="border-y border-school-border bg-school-subtle px-5 py-3 font-sans">
                                                        @foreach ($lineComments as $comment)
                                                            <div class="mb-2 flex items-start justify-between gap-3 rounded-md border border-amber-200 bg-amber-50/80 px-3.5 py-2.5 last:mb-0">
                                                                <div class="min-w-0">
                                                                    <p class="text-[11px] font-semibold text-amber-950">
                                                                        {{ $comment->author?->name ?? 'Coach' }}
                                                                        <span class="font-normal text-amber-800">&middot; Line {{ $lineNum }} &middot; {{ $comment->created_at?->copy()->timezone($displayTimezone)->format('d M Y, H:i') }} WIB</span>
                                                                    </p>
                                                                    <p class="mt-1 whitespace-pre-line text-xs text-school-dark">{{ $comment->body }}</p>
                                                                </div>
                                                                <button
                                                                    type="button"
                                                                    wire:click="deleteComment({{ $comment->id }})"
                                                                    class="shrink-0 text-xs font-semibold text-school-primary hover:text-school-primary-dark"
                                                                >
                                                                    Delete
                                                                </button>
                                                            </div>
                                                        @endforeach

                                                        @if ($commentingLine === $lineNum)
                                                            <form wire:submit="saveComment" class="mt-2 space-y-2.5 rounded-md border border-school-border bg-white p-3.5">
                                                                <label for="inline-comment-body" class="block text-xs font-semibold text-school-dark">
                                                                    Private coach note on line {{ $lineNum }}
                                                                </label>
                                                                <textarea
                                                                    id="inline-comment-body"
                                                                    wire:model="commentBody"
                                                                    rows="2"
                                                                    required
                                                                    placeholder="Write review feedback or code observation..."
                                                                    class="block w-full rounded-md border border-school-border bg-white px-3 py-2 text-xs text-school-dark"
                                                                ></textarea>
                                                                @error('commentBody')
                                                                    <p class="text-xs font-medium text-school-primary">{{ $message }}</p>
                                                                @enderror
                                                                <div class="flex items-center justify-end gap-2">
                                                                    <button
                                                                        type="button"
                                                                        wire:click="cancelComment"
                                                                        class="inline-flex min-h-9 items-center rounded-md border border-school-border bg-white px-3 py-1 text-xs font-medium text-school-dark hover:bg-school-subtle"
                                                                    >
                                                                        Cancel
                                                                    </button>
                                                                    <button
                                                                        type="submit"
                                                                        class="inline-flex min-h-9 items-center rounded-md bg-school-primary px-3.5 py-1 text-xs font-semibold text-white hover:bg-school-primary-dark"
                                                                    >
                                                                        Save note
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @endif
                </section>
            </div>
        @endif

    {{-- MODE 2: GIT-STYLE DIFF VS REFERENCE SOLUTION, PREVIOUS ATTEMPT, OR PEER --}}
    @elseif ($mode === 'diff')
        <div class="rounded-lg border border-school-border bg-white p-4">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="min-w-[280px] flex-1">
                    <label for="compare-submission-select" class="block text-xs font-medium text-school-muted">
                        @if ($isReferenceMode)
                            Compare Reference {{ ucfirst($part) }} against a student submission
                        @else
                            Compare base against current #{{ $submission->id }} ({{ $submission->student?->name ?? 'Module Check' }})
                        @endif
                    </label>
                    <select
                        id="compare-submission-select"
                        wire:model.live="compareTarget"
                        class="mt-1.5 block min-h-11 w-full max-w-xl rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark"
                    >
                        <option value="">Select comparison target...</option>
                        @if (! $isReferenceMode && $hasReferenceForPart)
                            <optgroup label="Coach Reference Solution">
                                <option value="reference">Reference {{ ucfirst($part) }} ({{ $module->title }})</option>
                            </optgroup>
                        @endif
                        @if ($ownCandidates->isNotEmpty())
                            <optgroup label="Same Student (Previous Attempts)">
                                @foreach ($ownCandidates as $cand)
                                    <option value="{{ $cand->id }}">
                                        #{{ $cand->id }} ({{ $cand->student?->name }}) - {{ $cand->created_at?->copy()->timezone($displayTimezone)->format('d M Y, H:i') }} WIB
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if ($peerCandidates->isNotEmpty())
                            <optgroup label="{{ $isReferenceMode ? 'Student Submissions (Same Module)' : 'Other Students (Same Module)' }}">
                                @foreach ($peerCandidates as $cand)
                                    <option value="{{ $cand->id }}">
                                        #{{ $cand->id }} ({{ $cand->student?->name }}) - {{ $cand->created_at?->copy()->timezone($displayTimezone)->format('d M Y, H:i') }} WIB
                                    </option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>

                @if ($hasValidDiffPair)
                    <div class="flex items-center gap-3 text-xs font-semibold tabular-nums">
                        <span class="text-school-muted">{{ count($diffFiles) }} changed files</span>
                        <span class="rounded bg-emerald-50 px-2 py-1 text-emerald-800">+{{ $diffStats['added'] }}</span>
                        <span class="rounded bg-red-50 px-2 py-1 text-red-800">-{{ $diffStats['removed'] }}</span>
                    </div>
                @endif
            </div>
        </div>

        @if (! $hasValidDiffPair)
            <div class="rounded-lg border border-school-border bg-white p-10 text-center">
                <p class="text-sm font-semibold text-school-dark">No comparison target available for {{ $part }} yet.</p>
                <p class="mt-1 text-xs text-school-muted">Upload a reference ZIP or student submission on this module to view Git-style diffs.</p>
            </div>
        @else
            <div class="grid gap-5 lg:grid-cols-12 lg:items-start">
                <aside class="overflow-hidden rounded-lg border border-school-border bg-white lg:col-span-3">
                    <div class="border-b border-school-border p-3.5">
                        <label for="diff-file-search" class="sr-only">Filter changed files</label>
                        <input
                            id="diff-file-search"
                            type="search"
                            wire:model.live.debounce.150ms="search"
                            placeholder="Filter changed files..."
                            class="block min-h-10 w-full rounded-md border border-school-border bg-school-subtle px-3 py-1.5 text-xs text-school-dark"
                        >
                    </div>
                    <div class="max-h-[68vh] divide-y divide-school-border overflow-y-auto">
                        @forelse ($diffFiles as $df)
                            @php
                                $badgeClass = match ($df['status']) {
                                    'added' => 'bg-emerald-100 text-emerald-900',
                                    'deleted' => 'bg-red-100 text-red-900',
                                    default => 'bg-amber-100 text-amber-900',
                                };
                                $badgeLetter = strtoupper(substr($df['status'], 0, 1));
                                $isSelected = $selectedPath === $df['path'];
                            @endphp
                            <button
                                type="button"
                                wire:click="selectFile('{{ addslashes($df['path']) }}')"
                                class="flex w-full items-center justify-between gap-2 px-3.5 py-2.5 text-left transition-colors {{ $isSelected ? 'bg-school-dark text-white' : 'hover:bg-school-subtle text-school-dark' }}"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded text-[10px] font-bold {{ $badgeClass }}">
                                        {{ $badgeLetter }}
                                    </span>
                                    <span class="truncate font-mono text-[11px]">{{ $df['path'] }}</span>
                                </div>
                                <span class="shrink-0 font-mono text-[10px] tabular-nums {{ $isSelected ? 'text-stone-300' : 'text-school-muted' }}">
                                    +{{ $df['added'] }} -{{ $df['removed'] }}
                                </span>
                            </button>
                        @empty
                            <p class="p-5 text-center text-xs text-school-muted">No file differences found between these two archives.</p>
                        @endforelse
                    </div>
                </aside>

                <section class="overflow-hidden rounded-lg border border-school-border bg-white lg:col-span-9">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-school-border bg-school-subtle px-5 py-3">
                        <span class="font-mono text-xs font-semibold text-school-dark">{{ $selectedPath ?: 'Select a changed file' }}</span>
                        <span class="text-xs text-school-muted">
                            {{ $diffBaseLabel }} &rarr; {{ $diffHeadLabel }}
                        </span>
                    </div>

                    @if ($diffRows === [])
                        <div class="p-10 text-center text-sm text-school-muted">
                            No differences in this file. Pick a changed file from the left list.
                        </div>
                    @else
                        <div class="max-h-[70vh] overflow-auto">
                            <table class="w-full border-collapse font-mono text-xs leading-5">
                                <tbody>
                                    @foreach ($diffRows as $row)
                                        @if ($row['type'] === 'hunk')
                                            <tr class="border-y border-school-border bg-school-surface text-school-muted">
                                                <td colspan="4" class="px-4 py-1.5 text-[11px] font-semibold">{{ $row['text'] }}</td>
                                            </tr>
                                        @else
                                            @php
                                                $rowBg = match ($row['type']) {
                                                    'add' => 'bg-emerald-50/90 text-emerald-950',
                                                    'remove' => 'bg-red-50/90 text-red-950',
                                                    default => 'bg-white text-school-dark',
                                                };
                                                $prefixChar = match ($row['type']) {
                                                    'add' => '+',
                                                    'remove' => '-',
                                                    default => ' ',
                                                };
                                            @endphp
                                            <tr class="{{ $rowBg }}">
                                                <td class="w-11 select-none border-r border-school-border/60 px-2 py-0.5 text-right text-[11px] tabular-nums text-school-muted">
                                                    {{ $row['old_line'] ?? '' }}
                                                </td>
                                                <td class="w-11 select-none border-r border-school-border/60 px-2 py-0.5 text-right text-[11px] tabular-nums text-school-muted">
                                                    {{ $row['new_line'] ?? '' }}
                                                </td>
                                                <td class="w-6 select-none px-1.5 py-0.5 text-center font-bold">{{ $prefixChar }}</td>
                                                <td class="px-2 py-0.5 whitespace-pre">{{ $row['text'] === '' ? ' ' : $row['text'] }}</td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>
        @endif

    {{-- MODE 3: COMPARE ALL STUDENTS SIDE-BY-SIDE ON ANY FILE (e.g. routes/api.php) --}}
    @else
        <div class="rounded-lg border border-school-border bg-white p-5">
            <div class="grid gap-4 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-5">
                    <label for="student-compare-file-select" class="block text-xs font-medium text-school-muted">
                        Choose a file to compare across reference &amp; students ({{ $module->title }})
                    </label>
                    <select
                        id="student-compare-file-select"
                        wire:model.live="selectedPath"
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 font-mono text-xs text-school-dark"
                    >
                        <option value="">Select file path...</option>
                        @foreach ($commonModuleFiles as $cmf)
                            <option value="{{ $cmf['path'] }}">
                                {{ $cmf['path'] }} ({{ $cmf['count'] }} {{ \Illuminate\Support\Str::plural('student', $cmf['count']) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-4">
                    <label for="student-compare-search" class="block text-xs font-medium text-school-muted">Filter file list</label>
                    <input
                        id="student-compare-search"
                        type="search"
                        wire:model.live.debounce.150ms="search"
                        placeholder="Type api.php, Controller, .vue..."
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-school-subtle px-3 py-2 text-xs text-school-dark"
                    >
                </div>

                <div class="lg:col-span-3">
                    <p class="text-xs font-medium text-school-muted">Quick jump</p>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        @foreach (array_slice(array_filter($commonModuleFiles, fn ($f) => $f['is_key']), 0, 3) as $quickFile)
                            <button
                                type="button"
                                wire:click="selectFile('{{ addslashes($quickFile['path']) }}')"
                                class="inline-flex min-h-9 items-center rounded border px-2.5 py-1 font-mono text-[11px] font-medium transition-colors {{ $selectedPath === $quickFile['path'] ? 'border-school-primary bg-school-primary text-white' : 'border-school-border bg-school-subtle text-school-dark hover:bg-white' }}"
                            >
                                {{ basename($quickFile['path']) }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        @if ($selectedPath === '')
            <div class="rounded-lg border border-school-border bg-white p-10 text-center text-sm text-school-muted">
                No {{ $part }} files have been uploaded for this module yet.
            </div>
        @else
            @php
                $totalPanels = count($studentComparisons) + ($hasReferenceForPart ? 1 : 0);
                $colClass = match (true) {
                    $totalPanels <= 1 => 'grid-cols-1',
                    $totalPanels === 2 => 'grid-cols-1 xl:grid-cols-2',
                    default => 'grid-cols-1 xl:grid-cols-3',
                };
            @endphp
            <div class="grid gap-5 {{ $colClass }}" data-code-highlight-root>
                @if ($hasReferenceForPart)
                    <section class="flex flex-col overflow-hidden rounded-lg border-2 border-school-dark bg-white">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-school-border bg-school-dark px-4 py-3 text-white">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold">Reference {{ ucfirst($part) }}</p>
                                <p class="mt-0.5 text-[11px] text-stone-300">Coach reference solution</p>
                            </div>
                            <a
                                href="{{ route('admin.modules.reference-code', ['module' => $module, 'part' => $part, 'file' => $selectedPath]) }}"
                                class="inline-flex min-h-9 items-center rounded border border-white/25 bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-white/20"
                            >
                                Browse ref
                            </a>
                        </div>

                        @if ($referenceComparisonFile === null)
                            <div class="flex flex-1 items-center justify-center p-8 text-center">
                                <div>
                                    <p class="text-xs font-semibold text-school-dark">File not found in reference</p>
                                    <p class="mt-1 font-mono text-[11px] text-school-muted">{{ $selectedPath }}</p>
                                </div>
                            </div>
                        @elseif ($referenceComparisonFile['binary'])
                            <div class="flex flex-1 items-center justify-center p-8 text-center text-xs text-school-muted">
                                Binary file ({{ number_format($referenceComparisonFile['size'] / 1024, 1) }} KB)
                            </div>
                        @else
                            <div class="max-h-[68vh] flex-1 overflow-auto bg-white">
                                <table class="w-full border-collapse font-mono text-[11px] leading-5">
                                    <tbody>
                                        @foreach ($referenceComparisonFile['lines'] as $i => $lineText)
                                            <tr class="hover:bg-school-subtle/70">
                                                <td class="w-10 select-none border-r border-school-border bg-school-subtle/50 px-2 py-0.5 text-right text-[10px] tabular-nums text-school-muted">
                                                    {{ $i + 1 }}
                                                </td>
                                                <td class="px-3 py-0.5 whitespace-pre"><code class="hljs-line language-{{ $referenceComparisonFile['language'] }}" data-lang="{{ $referenceComparisonFile['language'] }}">{{ $lineText === '' ? ' ' : $lineText }}</code></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>
                @endif

                @foreach ($studentComparisons as $entry)
                    <section class="flex flex-col overflow-hidden rounded-lg border border-school-border bg-white">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-school-border bg-school-subtle px-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-school-dark">{{ $entry['student']->name }}</p>
                                <p class="mt-0.5 text-[11px] tabular-nums text-school-muted">
                                    @if ($entry['submission'] !== null)
                                        Submission #{{ $entry['submission']->id }}
                                        @if ($entry['score'] !== null)
                                            &middot; Score: <span class="font-semibold text-school-dark">{{ number_format($entry['score'], 2) }}</span>
                                        @endif
                                    @else
                                        No {{ $part }} submission yet
                                    @endif
                                </p>
                            </div>

                            @if ($entry['submission'] !== null)
                                <a
                                    href="{{ route('admin.submissions.code', ['submission' => $entry['submission'], 'part' => $part, 'file' => $selectedPath]) }}"
                                    class="inline-flex min-h-9 items-center rounded border border-school-border bg-white px-2.5 py-1 text-[11px] font-semibold text-school-dark hover:border-school-primary hover:text-school-primary"
                                >
                                    Full review
                                </a>
                            @endif
                        </div>

                        @if ($entry['submission'] === null)
                            <div class="flex flex-1 items-center justify-center p-8 text-center text-xs text-school-muted">
                                {{ $entry['student']->name }} has not uploaded a {{ $part }} ZIP for this module yet.
                            </div>
                        @elseif ($entry['file'] === null)
                            <div class="flex flex-1 items-center justify-center p-8 text-center">
                                <div>
                                    <p class="text-xs font-semibold text-school-dark">File not found</p>
                                    <p class="mt-1 font-mono text-[11px] text-school-muted">{{ $selectedPath }} does not exist in #{{ $entry['submission']->id }}.</p>
                                </div>
                            </div>
                        @elseif ($entry['file']['binary'])
                            <div class="flex flex-1 items-center justify-center p-8 text-center text-xs text-school-muted">
                                Binary file ({{ number_format($entry['file']['size'] / 1024, 1) }} KB)
                            </div>
                        @else
                            <div class="max-h-[68vh] flex-1 overflow-auto bg-white">
                                <table class="w-full border-collapse font-mono text-[11px] leading-5">
                                    <tbody>
                                        @foreach ($entry['file']['lines'] as $i => $lineText)
                                            <tr class="hover:bg-school-subtle/70">
                                                <td class="w-10 select-none border-r border-school-border bg-school-subtle/50 px-2 py-0.5 text-right text-[10px] tabular-nums text-school-muted">
                                                    {{ $i + 1 }}
                                                </td>
                                                <td class="px-3 py-0.5 whitespace-pre"><code class="hljs-line language-{{ $entry['file']['language'] }}" data-lang="{{ $entry['file']['language'] }}">{{ $lineText === '' ? ' ' : $lineText }}</code></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif
    @endif
</div>
