@component('layouts.admin', ['title' => 'Dashboard'])
    {{-- Page Header & Operational Bar --}}
    <div class="flex flex-col gap-4 border-b border-school-border pb-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-school-dark sm:text-3xl">Coach Dashboard</h1>
            <p class="mt-1.5 text-sm text-school-muted">
                {{ $setting->event_name }} training operations and grading overview
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('admin.worker.index') }}"
                class="inline-flex min-h-11 items-center gap-2 rounded-md border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-subtle"
            >
                <span class="h-2 w-2 rounded-full {{ $workerStatus['online'] ? 'bg-emerald-600' : 'bg-school-primary' }}" aria-hidden="true"></span>
                <span>Worker monitor ({{ $workerStatus['waiting_count'] }} queued)</span>
            </a>

            <a
                href="{{ route('admin.students.create') }}"
                class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-subtle"
            >
                Add student
            </a>
        </div>
    </div>

    {{-- Unified Metrics Ledger (single container, hairline dividers, real DB counts) --}}
    <section aria-label="Key metrics" class="overflow-hidden rounded-lg border border-school-border bg-white">
        <dl class="grid divide-y divide-school-border sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
            <div class="p-5 sm:p-6">
                <dt class="text-xs font-medium text-school-muted">Days to {{ $setting->event_name }}</dt>
                <dd class="mt-2 flex items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight tabular-nums text-school-dark">
                        {{ $eventRemainingSeconds > 0 ? $daysUntilEvent : 0 }}
                    </span>
                    <span class="text-xs text-school-muted">{{ $eventRemainingSeconds > 0 ? 'days left' : 'started' }}</span>
                </dd>
                <p class="mt-2 text-xs text-school-muted">{{ $eventAtFormatted }}</p>
            </div>

            <div class="border-t border-school-border p-5 sm:border-t-0 sm:border-l sm:p-6 lg:border-l-0">
                <dt class="text-xs font-medium text-school-muted">Active students</dt>
                <dd class="mt-2 flex items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight tabular-nums text-school-dark">{{ $activeStudentsCount }}</span>
                    <span class="text-xs text-school-muted">of {{ $totalStudentsCount }} registered</span>
                </dd>
                <p class="mt-2 text-xs text-school-muted">
                    <a href="{{ route('admin.students.index') }}" class="font-medium text-school-dark underline underline-offset-2 hover:text-school-primary">Manage access codes</a>
                </p>
            </div>

            <div class="border-t border-school-border p-5 sm:p-6 lg:border-t-0">
                <dt class="text-xs font-medium text-school-muted">Submissions graded</dt>
                <dd class="mt-2 flex items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight tabular-nums text-school-dark">{{ $gradedSubmissionsCount }}</span>
                    <span class="text-xs text-school-muted">of {{ $submissionsCount }} total</span>
                </dd>
                <p class="mt-2 text-xs text-school-muted">
                    {{ $publishedModulesCount }} published, {{ $draftModulesCount }} draft modules
                </p>
            </div>

            <div class="border-t border-school-border p-5 sm:border-l sm:p-6 lg:border-t-0 lg:border-l-0">
                <dt class="text-xs font-medium text-school-muted">Needs coach review</dt>
                <dd class="mt-2 flex items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight tabular-nums {{ ($pendingDesignCount + $systemErrorCount) > 0 ? 'text-school-primary' : 'text-school-dark' }}">
                        {{ $pendingDesignCount + $systemErrorCount }}
                    </span>
                    <span class="text-xs text-school-muted">items open</span>
                </dd>
                <p class="mt-2 text-xs text-school-muted">
                    {{ $pendingDesignCount }} unrated frontends, {{ $systemErrorCount }} system errors
                </p>
            </div>
        </dl>
    </section>

    {{-- Asymmetric Main Workspace (8 cols operational feed / 4 cols standings & schedule) --}}
    <div class="grid gap-8 lg:grid-cols-12">
        {{-- Left Column: Recent Submissions + Module Schedule --}}
        <div class="space-y-8 lg:col-span-8">
            <section class="overflow-hidden rounded-lg border border-school-border bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-school-border px-6 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-school-dark">Recent Submissions</h2>
                        <p class="text-xs text-school-muted">Latest student uploads requiring verification or grading</p>
                    </div>
                    <a href="{{ route('admin.submissions.index') }}" class="text-xs font-semibold text-school-dark underline underline-offset-2 hover:text-school-primary">
                        View all submissions
                    </a>
                </div>

                @if ($recentSubmissions->isEmpty())
                    <div class="px-6 py-10 text-center">
                        <p class="text-sm font-medium text-school-dark">No student submissions yet.</p>
                        <p class="mt-1 text-xs text-school-muted">
                            Publish a module and share access codes with your students to receive submissions here.
                        </p>
                        <div class="mt-4">
                            <a href="{{ route('admin.modules.index') }}" class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-school-subtle px-4 py-2 text-xs font-medium text-school-dark hover:bg-school-surface">
                                Review modules
                            </a>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-school-border text-left text-sm">
                            <thead class="bg-school-subtle text-xs font-medium text-school-muted">
                                <tr>
                                    <th class="px-6 py-3">Student</th>
                                    <th class="px-4 py-3">Module</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">BE / FE</th>
                                    <th class="px-4 py-3 text-right">Submitted</th>
                                    <th class="px-6 py-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-school-border">
                                @foreach ($recentSubmissions as $row)
                                    @php
                                        $sub = $row['submission'];
                                        $statusBadge = match ($sub->status) {
                                            \App\Enums\SubmissionStatus::Graded => 'bg-emerald-50 text-emerald-900 ring-emerald-200',
                                            \App\Enums\SubmissionStatus::Queued, \App\Enums\SubmissionStatus::Running => 'bg-amber-50 text-amber-900 ring-amber-200',
                                            default => 'bg-red-50 text-red-900 ring-red-200',
                                        };
                                    @endphp
                                    <tr class="hover:bg-school-subtle">
                                        <td class="px-6 py-3.5 font-medium text-school-dark">
                                            {{ $sub->student?->name ?? 'Unknown' }}
                                        </td>
                                        <td class="px-4 py-3.5 text-school-dark">
                                            <span>{{ $sub->module->title }}</span>
                                            @if ($sub->is_late)
                                                <span class="ml-1.5 inline-flex rounded bg-amber-100 px-1.5 py-0.5 text-xs font-medium text-amber-900">Late</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <span class="inline-flex rounded px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $statusBadge }}">
                                                {{ str_replace('_', ' ', ucfirst($sub->status->value)) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-right tabular-nums text-school-dark">
                                            {{ $row['backend_score'] !== null ? number_format($row['backend_score'], 1) : '-' }}
                                            <span class="text-school-muted">/</span>
                                            {{ $row['frontend_score'] !== null ? number_format($row['frontend_score'], 1) : '-' }}
                                        </td>
                                        <td class="px-4 py-3.5 text-right text-xs tabular-nums text-school-muted">
                                            {{ $sub->created_at?->copy()->timezone($displayTimezone)->format('d M, H:i') }}
                                        </td>
                                        <td class="px-6 py-3.5 text-right">
                                            <a href="{{ route('admin.submissions.show', $sub) }}" class="text-xs font-semibold text-school-primary hover:text-school-primary-dark">
                                                Inspect
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Active & Upcoming Module Schedule --}}
            <section class="overflow-hidden rounded-lg border border-school-border bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-school-border px-6 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-school-dark">Module Schedule</h2>
                        <p class="text-xs text-school-muted">Current open module and upcoming practice queue (WIB)</p>
                    </div>
                    <a href="{{ route('admin.modules.index') }}" class="text-xs font-semibold text-school-dark underline underline-offset-2 hover:text-school-primary">
                        Manage all ({{ $totalModulesCount }})
                    </a>
                </div>

                <div class="divide-y divide-school-border">
                    @if ($ongoingModule !== null)
                        @php
                            $ongoingPublicFiles = $ongoingModule->files->filter(fn ($f) => $f->type->isPublic())->values();
                        @endphp
                        <div class="space-y-3 bg-school-subtle px-6 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                        <span class="text-xs font-semibold text-emerald-900">Open now</span>
                                    </div>
                                    <p class="mt-1 text-sm font-semibold text-school-dark">{{ $ongoingModule->title }}</p>
                                    <p class="mt-0.5 text-xs text-school-muted">
                                        Closes {{ $ongoingModule->closes_at?->copy()->timezone($displayTimezone)->format('j M Y, H:i') }} WIB
                                        (Weights: {{ $ongoingModule->backend_weight }}/{{ $ongoingModule->frontend_weight }})
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.modules.edit', $ongoingModule) }}#module-files" class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-white px-3.5 py-2 text-xs font-medium text-school-dark hover:bg-school-surface">
                                        Files ({{ $ongoingModule->files->count() }})
                                    </a>
                                    <a href="{{ route('admin.modules.edit', $ongoingModule) }}" class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-white px-3.5 py-2 text-xs font-medium text-school-dark hover:bg-school-surface">
                                        Edit module
                                    </a>
                                </div>
                            </div>

                            @if ($ongoingPublicFiles->isNotEmpty())
                                <div class="flex flex-wrap gap-2 border-t border-school-border pt-3">
                                    @foreach ($ongoingPublicFiles as $file)
                                        <a
                                            href="{{ route('admin.modules.files.download', [$ongoingModule, $file]) }}"
                                            class="inline-flex items-center gap-1.5 rounded border border-school-border bg-white px-2.5 py-1 text-xs text-school-dark hover:border-school-primary hover:text-school-primary"
                                        >
                                            <span class="font-semibold">{{ $file->type->label() }}:</span>
                                            <span class="font-mono text-[11px] text-school-muted">{{ $file->original_name }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="px-6 py-5">
                            <p class="text-sm font-medium text-school-dark">No module is open right now.</p>
                            <p class="mt-1 text-xs text-school-muted">
                                @if ($uncheckedDraftCount > 0)
                                    {{ $uncheckedDraftCount }} draft module(s) still require a passing module check before publishing.
                                @else
                                    Create and schedule a module so students see it on the home page automatically.
                                @endif
                            </p>
                        </div>
                    @endif

                    @foreach ($upcomingModules as $upcoming)
                        <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-3.5">
                            <div>
                                <p class="text-sm font-medium text-school-dark">{{ $upcoming->title }}</p>
                                <p class="text-xs text-school-muted">
                                    Opens {{ $upcoming->opens_at?->copy()->timezone($displayTimezone)->format('j M Y, H:i') }} WIB
                                    &middot; {{ $upcoming->files->filter(fn ($f) => $f->type->isPublic())->count() }} student files attached
                                </p>
                            </div>
                            <a href="{{ route('admin.modules.edit', $upcoming) }}#module-files" class="text-xs font-semibold text-school-muted hover:text-school-dark">
                                Manage files
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Quick Upload Module Materials directly from Coach Dashboard --}}
            <section class="overflow-hidden rounded-lg border border-school-border bg-white">
                <div class="border-b border-school-border px-6 py-4">
                    <h2 class="text-base font-semibold text-school-dark">Quick Upload Module Material</h2>
                    <p class="mt-0.5 text-xs text-school-muted">Attach Soal &amp; Design PDF, Media Package ZIP (template, dump, Postman collection, assets), or standalone grader dump (.sql) directly to any module.</p>
                </div>

                @if ($allModules->isEmpty())
                    <div class="px-6 py-6 text-sm text-school-muted">
                        Create a module first to upload PDF briefs, database dumps, templates, and media ZIP archives.
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.modules.files.quick-upload') }}" enctype="multipart/form-data" class="space-y-4 p-6">
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="quick_module_id" class="block text-xs font-medium text-school-muted">Module</label>
                                <select id="quick_module_id" name="module_id" required class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                                    @foreach ($allModules as $mod)
                                        <option value="{{ $mod->id }}" @selected($ongoingModule?->id === $mod->id)>
                                            {{ $mod->title }} ({{ ucfirst($mod->status->value) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="quick_file_type" class="block text-xs font-medium text-school-muted">Material type</label>
                                <select id="quick_file_type" name="type" required class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                                    <optgroup label="Student Materials (Public when open)">
                                        @foreach ($publicFileTypes as $type)
                                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="Grading &amp; Reference (Private)">
                                        @foreach ($privateFileTypes as $type)
                                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                        @endforeach
                                    </optgroup>
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                            <div class="min-w-0 flex-1">
                                <label for="quick_file" class="block text-xs font-medium text-school-muted">File (PDF, .sql, .dump, .zip, JSON &middot; {{ \App\Support\UploadDiagnostics::serverLimitsSummary() }})</label>
                                <input id="quick_file" name="file" type="file" required class="mt-1.5 block min-h-11 w-full rounded-md border border-dashed border-school-border bg-school-subtle px-3 py-2 text-sm text-school-dark file:mr-3 file:rounded file:border-0 file:bg-school-dark file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                                @error('file')
                                    <p class="mt-1 text-xs font-medium text-school-primary">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-md bg-school-dark px-5 py-2 text-sm font-semibold text-white hover:bg-school-primary">
                                Upload material
                            </button>
                        </div>
                    </form>
                @endif
            </section>

            {{-- Training Calendar Quick Add & Upcoming Timeline --}}
            <section class="overflow-hidden rounded-lg border border-school-border bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-school-border px-6 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-school-dark">Training Timeline &amp; Calendar Assignments</h2>
                        <p class="mt-0.5 text-xs text-school-muted">Add daily assignments directly to the public portal calendar (WIB).</p>
                    </div>
                    <a href="{{ route('admin.timeline.index') }}" class="text-xs font-semibold text-school-dark underline underline-offset-2 hover:text-school-primary">
                        Manage full timeline
                    </a>
                </div>

                <form method="POST" action="{{ route('admin.timeline.store') }}" class="space-y-4 border-b border-school-border bg-school-subtle p-6">
                    @csrf
                    <input type="hidden" name="is_published" value="1">

                    <div class="grid gap-4 sm:grid-cols-12">
                        <div class="sm:col-span-4">
                            <label for="dash_timeline_date" class="block text-xs font-medium text-school-muted">Date (WIB)</label>
                            <input
                                id="dash_timeline_date"
                                name="scheduled_date"
                                type="date"
                                value="{{ old('scheduled_date', $todayWibDate) }}"
                                required
                                class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark"
                            >
                        </div>

                        <div class="sm:col-span-4">
                            <label for="dash_timeline_category" class="block text-xs font-medium text-school-muted">Category</label>
                            <select id="dash_timeline_category" name="category" required class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                                @foreach ($timelineCategories as $category)
                                    <option value="{{ $category->value }}">{{ $category->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-4">
                            <label for="dash_timeline_time" class="block text-xs font-medium text-school-muted">Target time (WIB)</label>
                            <input
                                id="dash_timeline_time"
                                name="due_time"
                                type="time"
                                value="17:00"
                                class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark"
                            >
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-12">
                        <div class="sm:col-span-7">
                            <label for="dash_timeline_title" class="block text-xs font-medium text-school-muted">Assignment title</label>
                            <input
                                id="dash_timeline_title"
                                name="title"
                                type="text"
                                required
                                placeholder="Day 1: Auth API & Product Listing UI"
                                class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                            >
                        </div>

                        <div class="sm:col-span-5">
                            <label for="dash_timeline_module" class="block text-xs font-medium text-school-muted">Link module (optional)</label>
                            <select id="dash_timeline_module" name="module_id" class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                                <option value="">None</option>
                                @foreach ($allModules as $mod)
                                    <option value="{{ $mod->id }}">{{ $mod->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="min-w-0 flex-1">
                            <label for="dash_timeline_description" class="block text-xs font-medium text-school-muted">Daily notes / deliverables (optional)</label>
                            <input
                                id="dash_timeline_description"
                                name="description"
                                type="text"
                                placeholder="Short checklist or deliverables for this calendar day."
                                class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                            >
                        </div>

                        <button type="submit" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-md bg-school-primary px-5 py-2 text-sm font-semibold text-white hover:bg-school-primary-dark">
                            Add to calendar
                        </button>
                    </div>
                </form>

                @if ($upcomingTimelineItems->isEmpty())
                    <div class="px-6 py-6 text-xs text-school-muted">
                        No upcoming calendar assignments scheduled yet. Add one above to populate the public training calendar.
                    </div>
                @else
                    <ul class="divide-y divide-school-border">
                        @foreach ($upcomingTimelineItems as $timelineItem)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3.5">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-semibold tabular-nums text-school-dark">{{ $timelineItem->scheduled_date->format('D, j M') }}</span>
                                        @if ($timelineItem->due_time)
                                            <span class="text-xs tabular-nums text-school-muted">{{ $timelineItem->due_time }} WIB</span>
                                        @endif
                                        <span class="inline-flex rounded border px-1.5 py-0.5 text-[11px] font-semibold {{ $timelineItem->category->badgeClasses() }}">
                                            {{ $timelineItem->category->label() }}
                                        </span>
                                    </div>
                                    <p class="mt-1 truncate text-sm font-medium text-school-dark">{{ $timelineItem->title }}</p>
                                </div>
                                <form
                                    method="POST"
                                    action="{{ route('admin.timeline.destroy', $timelineItem) }}"
                                    data-confirm="Remove {{ $timelineItem->title }} from the calendar?"
                                    data-confirm-title="Delete timeline item"
                                    data-confirm-button="Delete"
                                    data-confirm-tone="danger"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-9 items-center text-xs font-semibold text-school-primary hover:text-school-primary-dark">
                                        Remove
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Right Column: Combined Standings + Deadlines & Worker Health --}}
        <div class="space-y-8 lg:col-span-4">
            <section class="overflow-hidden rounded-lg border border-school-border bg-white">
                <div class="flex items-center justify-between border-b border-school-border px-5 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-school-dark">Combined Standings</h2>
                        <p class="text-xs text-school-muted">Best on-time backend and frontend average</p>
                    </div>
                    <a href="{{ route('admin.leaderboard.index') }}" class="text-xs font-semibold text-school-dark underline underline-offset-2 hover:text-school-primary">
                        Full board
                    </a>
                </div>

                @if ($rankings->isEmpty())
                    <div class="px-5 py-8 text-center">
                        <p class="text-sm font-medium text-school-dark">No active students ranked yet.</p>
                        <p class="mt-1 text-xs text-school-muted">Add students to begin tracking standings.</p>
                    </div>
                @else
                    <ol class="divide-y divide-school-border">
                        @foreach ($rankings as $rankRow)
                            <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded text-xs font-bold tabular-nums {{ $rankRow['rank'] === 1 ? 'bg-school-dark text-white' : 'bg-school-surface text-school-dark' }}">
                                        {{ $rankRow['rank'] }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-school-dark">{{ $rankRow['student']->name }}</p>
                                        <p class="text-xs tabular-nums text-school-muted">
                                            BE {{ number_format($rankRow['backend_avg'], 1) }} / FE {{ number_format($rankRow['frontend_avg'], 1) }}
                                        </p>
                                    </div>
                                </div>
                                <span class="text-base font-bold tabular-nums text-school-dark">
                                    {{ number_format($rankRow['score'], 2) }}
                                </span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section class="rounded-lg border border-school-border bg-white p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-school-dark">Event &amp; Grader Status</h2>
                    <a href="{{ route('admin.event-settings.edit') }}" class="text-xs font-semibold text-school-dark underline underline-offset-2 hover:text-school-primary">
                        Edit dates
                    </a>
                </div>

                <dl class="mt-4 divide-y divide-school-border text-sm">
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-school-muted">Event target</dt>
                        <dd class="text-right font-medium text-school-dark">{{ $eventAtFormatted }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-school-muted">Final deadline</dt>
                        <dd class="text-right font-medium {{ $finalDeadlineFormatted === null ? 'text-school-primary' : 'text-school-dark' }}">
                            {{ $finalDeadlineFormatted ?? 'Not set (required to publish)' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-school-muted">Worker status</dt>
                        <dd class="text-right font-semibold {{ $workerStatus['online'] ? 'text-emerald-800' : 'text-school-primary' }}">
                            {{ $workerStatus['online'] ? 'Online' : 'Offline' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-school-muted">Last heartbeat</dt>
                        <dd class="text-right text-xs tabular-nums text-school-dark">{{ $workerLastSeenFormatted }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 py-2.5">
                        <dt class="text-school-muted">Queue depth</dt>
                        <dd class="text-right font-medium tabular-nums text-school-dark">
                            {{ $workerStatus['waiting_count'] }} queued, {{ $workerStatus['running_count'] }} running
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 flex flex-wrap gap-2 border-t border-school-border pt-4">
                    <a href="{{ route('admin.progress.index') }}" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-md border border-school-border bg-school-subtle px-3 py-2 text-xs font-medium text-school-dark hover:bg-school-surface">
                        Student progress
                    </a>
                    <a href="{{ route('admin.reports.index') }}" class="inline-flex min-h-10 flex-1 items-center justify-center rounded-md border border-school-border bg-school-subtle px-3 py-2 text-xs font-medium text-school-dark hover:bg-school-surface">
                        Export reports
                    </a>
                </div>
            </section>
        </div>
    </div>
@endcomponent
