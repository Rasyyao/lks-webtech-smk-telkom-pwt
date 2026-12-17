<div wire:poll.3s class="space-y-6">
    {{-- Live Worker Health Ledger --}}
    <section class="overflow-hidden rounded-lg border border-school-border bg-white">
        <dl class="grid divide-y divide-school-border sm:grid-cols-2 lg:grid-cols-4 lg:divide-x lg:divide-y-0">
            <div class="p-5">
                <dt class="text-xs font-medium text-school-muted">Queue Worker Status</dt>
                <dd class="mt-2 flex items-center gap-2.5">
                    <span class="h-2.5 w-2.5 rounded-full {{ $workerStatus['online'] ? 'bg-emerald-600' : 'bg-school-primary' }}" aria-hidden="true"></span>
                    <span class="text-2xl font-bold tracking-tight {{ $workerStatus['online'] ? 'text-emerald-800' : 'text-school-primary' }}">
                        {{ $workerStatus['online'] ? 'Online' : 'Offline' }}
                    </span>
                </dd>
                <p class="mt-1.5 text-xs text-school-muted">Last heartbeat: {{ $lastSeenFormatted }}</p>
            </div>

            <div class="p-5">
                <dt class="text-xs font-medium text-school-muted">Queued Runs</dt>
                <dd class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold tabular-nums text-school-dark">{{ $workerStatus['waiting_count'] }}</span>
                    <span class="text-xs text-school-muted">({{ $pendingQueueJobs }} in jobs table)</span>
                </dd>
                <p class="mt-1.5 text-xs text-school-muted">Queue driver: <span class="font-mono text-school-dark">{{ $queueConnection }}</span></p>
            </div>

            <div class="p-5">
                <dt class="text-xs font-medium text-school-muted">Actively Running</dt>
                <dd class="mt-2 text-2xl font-bold tabular-nums text-school-dark">{{ $workerStatus['running_count'] }}</dd>
                <p class="mt-1.5 text-xs text-school-muted">Processes 1 grading job at a time</p>
            </div>

            <div class="p-5">
                <dt class="text-xs font-medium text-school-muted">Failed Queue Jobs</dt>
                <dd class="mt-2 text-2xl font-bold tabular-nums {{ $failedJobs->isNotEmpty() ? 'text-school-primary' : 'text-school-dark' }}">
                    {{ $failedJobs->count() }}
                </dd>
                <p class="mt-1.5 text-xs text-school-muted">Auto-refreshing every 3 seconds</p>
            </div>
        </dl>

        @if (! $workerStatus['online'])
            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-amber-200 bg-amber-50 px-6 py-4 text-xs text-amber-950">
                <div class="space-y-1">
                    <p class="font-semibold">Queue worker is offline</p>
                    <p class="text-amber-900">
                        Start the Laravel queue worker so queued runs are picked up and heartbeats turn Online (every 15s).
                        @if ($workerStatus['waiting_count'] > 0)
                            <strong>{{ $workerStatus['waiting_count'] }} queued run(s)</strong> are waiting.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <code id="worker-start-cmd" class="rounded border border-amber-300 bg-white px-3 py-2 font-mono text-xs font-semibold text-school-dark">php artisan queue:work --tries=1 --timeout=1320</code>
                    <button
                        type="button"
                        data-copy-target="worker-start-cmd"
                        class="inline-flex min-h-10 items-center rounded-md bg-school-dark px-3.5 py-2 text-xs font-semibold text-white hover:bg-school-primary"
                    >
                        Copy command
                    </button>
                </div>
            </div>
        @endif
    </section>

    {{-- Split Workspace: Compact Run Rail (3 cols on xl) + Wide Run Inspector (9 cols on xl) --}}
    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
        <aside class="overflow-hidden rounded-lg border border-school-border bg-white lg:col-span-4 xl:col-span-3">
            <div class="border-b border-school-border px-4 py-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-school-dark">Grading Runs</h2>
                    <span class="font-mono text-[11px] tabular-nums text-school-muted">{{ $runs->count() }} recent</span>
                </div>

                <div class="mt-3 grid grid-cols-3 rounded-md border border-school-border bg-school-subtle p-0.5 text-xs">
                    <button
                        type="button"
                        wire:click="setScope('all')"
                        class="min-h-8 rounded px-2 py-1 font-medium {{ $scope === 'all' ? 'bg-white font-semibold text-school-dark shadow-2xs' : 'text-school-muted hover:text-school-dark' }}"
                    >
                        All
                    </button>
                    <button
                        type="button"
                        wire:click="setScope('module_checks')"
                        class="min-h-8 rounded px-2 py-1 font-medium {{ $scope === 'module_checks' ? 'bg-white font-semibold text-school-dark shadow-2xs' : 'text-school-muted hover:text-school-dark' }}"
                    >
                        Checks
                    </button>
                    <button
                        type="button"
                        wire:click="setScope('students')"
                        class="min-h-8 rounded px-2 py-1 font-medium {{ $scope === 'students' ? 'bg-white font-semibold text-school-dark shadow-2xs' : 'text-school-muted hover:text-school-dark' }}"
                    >
                        Students
                    </button>
                </div>
            </div>

            @if ($runs->isEmpty())
                <div class="px-5 py-10 text-center text-xs text-school-muted">
                    No grading runs or module checks recorded for this filter yet.
                </div>
            @else
                <ul class="max-h-[75vh] divide-y divide-school-border overflow-y-auto">
                    @foreach ($runs as $run)
                        @php
                            $isSelected = $selectedRun?->id === $run->id;
                            $badgeClass = match ($run->status) {
                                \App\Enums\SubmissionStatus::Graded => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                                \App\Enums\SubmissionStatus::Running => 'border-sky-200 bg-sky-50 text-sky-900',
                                \App\Enums\SubmissionStatus::Queued => 'border-amber-200 bg-amber-50 text-amber-900',
                                default => 'border-red-200 bg-red-50 text-red-900',
                            };
                        @endphp
                        <li>
                            <button
                                type="button"
                                wire:click="selectRun({{ $run->id }})"
                                class="flex w-full items-start justify-between gap-2.5 px-4 py-3.5 text-left transition-colors {{ $isSelected ? 'bg-school-surface ring-1 ring-inset ring-school-dark/25' : 'hover:bg-school-subtle' }}"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-mono text-xs font-bold text-school-dark">#{{ $run->id }}</span>
                                        @if ($run->is_module_check)
                                            <span class="rounded border border-school-border bg-white px-1.5 py-0.5 text-[10px] font-semibold uppercase text-school-dark">Check</span>
                                        @else
                                            <span class="truncate text-xs font-semibold text-school-dark">{{ $run->student?->name ?? 'Student' }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 truncate text-xs text-school-muted">
                                        {{ $run->module?->title ?? 'Module' }} (v{{ $run->module_version ?? $run->module?->version ?? 1 }})
                                    </p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] tabular-nums text-school-muted">
                                        @if ($run->status === \App\Enums\SubmissionStatus::Graded)
                                            <span class="font-mono font-semibold text-school-dark">
                                                BE {{ $run->backend_score !== null ? number_format((float) $run->backend_score, 0) : '-' }}
                                                / FE {{ $run->frontend_auto_score !== null ? number_format((float) $run->frontend_auto_score, 0) : '-' }}
                                            </span>
                                        @else
                                            <span class="font-mono text-school-dark">{{ $run->current_stage ?? 'waiting' }}</span>
                                        @endif
                                        <span>&middot;</span>
                                        <span>{{ $run->created_at?->copy()->timezone($displayTimezone)->format('d M, H:i') }}</span>
                                    </div>
                                </div>

                                <span class="inline-flex shrink-0 rounded border px-2 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">
                                    {{ str_replace('_', ' ', ucfirst($run->status->value)) }}
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </aside>

        {{-- Wide Run Inspector --}}
        <section class="overflow-hidden rounded-lg border border-school-border bg-white lg:col-span-8 xl:col-span-9">
            @if ($selectedRun === null)
                <div class="p-12 text-center text-sm text-school-muted">
                    Select a grading run on the left to inspect scores, endpoint checks, publish readiness, and terminal output.
                </div>
            @else
                @php
                    $selectedStatusClass = match ($selectedRun->status) {
                        \App\Enums\SubmissionStatus::Graded => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                        \App\Enums\SubmissionStatus::Running => 'border-sky-200 bg-sky-50 text-sky-900',
                        \App\Enums\SubmissionStatus::Queued => 'border-amber-200 bg-amber-50 text-amber-900',
                        default => 'border-red-200 bg-red-50 text-red-900',
                    };
                @endphp

                {{-- Run Header --}}
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-school-border bg-school-subtle px-6 py-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h2 class="text-base font-bold text-school-dark">
                                Run #{{ $selectedRun->id }}:
                                {{ $selectedRun->is_module_check ? 'Module Check' : ($selectedRun->student?->name ?? 'Student') }}
                            </h2>
                            <span class="inline-flex rounded border px-2 py-0.5 text-xs font-semibold {{ $selectedStatusClass }}">
                                {{ str_replace('_', ' ', ucfirst($selectedRun->status->value)) }}
                            </span>
                            @if ($totalDurationMs !== null)
                                <span class="font-mono text-xs tabular-nums text-school-muted">
                                    {{ number_format($totalDurationMs / 1000, 2) }}s total
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-school-muted">
                            <span class="font-medium text-school-dark">{{ $selectedRun->module?->title }}</span>
                            (v{{ $selectedRun->module_version ?? $selectedRun->module?->version ?? 1 }})
                            @if ($selectedRun->finished_at)
                                &middot; Finished {{ $selectedRun->finished_at->copy()->timezone($displayTimezone)->format('d M Y, H:i:s') }} WIB
                            @elseif ($selectedRun->current_stage)
                                &middot; Stage: <span class="font-mono font-semibold text-school-dark">{{ $selectedRun->current_stage }}</span>
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($selectedRun->status === \App\Enums\SubmissionStatus::Queued)
                            <button
                                type="button"
                                wire:click="cancelQueuedRun({{ $selectedRun->id }})"
                                class="inline-flex min-h-9 items-center rounded-md border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-900 hover:bg-red-100"
                            >
                                Cancel queued
                            </button>
                        @elseif ($selectedRun->status !== \App\Enums\SubmissionStatus::Running)
                            <button
                                type="button"
                                wire:click="requeueRun({{ $selectedRun->id }})"
                                class="inline-flex min-h-9 items-center rounded-md bg-school-dark px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-school-primary"
                            >
                                Re-run job
                            </button>
                        @endif

                        @if ($selectedRun->backend_path !== null || $selectedRun->frontend_path !== null)
                            <a
                                href="{{ route('admin.submissions.code', $selectedRun) }}"
                                class="inline-flex min-h-9 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-semibold text-school-dark hover:bg-school-surface"
                            >
                                Review code
                            </a>
                        @endif

                        <a
                            href="{{ route('admin.submissions.show', $selectedRun) }}"
                            class="inline-flex min-h-9 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-semibold text-school-dark hover:bg-school-surface"
                        >
                            Full report
                        </a>

                        @if ($selectedRun->is_module_check && $selectedRun->module_id)
                            <a
                                href="{{ route('admin.modules.edit', $selectedRun->module_id) }}"
                                class="inline-flex min-h-9 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-semibold text-school-dark hover:bg-school-surface"
                            >
                                Edit module
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Score & Check Summary Ledger --}}
                @if ($runScores !== null)
                    <dl class="grid divide-y divide-school-border border-b border-school-border sm:grid-cols-2 xl:grid-cols-4 xl:divide-x xl:divide-y-0">
                        <div class="px-6 py-4">
                            <dt class="text-xs font-medium text-school-muted">Module Score</dt>
                            <dd class="mt-1 flex items-baseline gap-2">
                                <span class="text-2xl font-bold tabular-nums text-school-dark">
                                    {{ $runScores['module'] !== null ? number_format($runScores['module'], 2) : '-' }}
                                </span>
                                <span class="text-xs text-school-muted">/ 100</span>
                            </dd>
                            <p class="mt-1 text-[11px] text-school-muted">
                                Weight: {{ $selectedRun->module?->backend_weight ?? 50 }}% BE / {{ $selectedRun->module?->frontend_weight ?? 50 }}% FE
                            </p>
                        </div>

                        <div class="px-6 py-4">
                            <dt class="text-xs font-medium text-school-muted">Backend Score</dt>
                            <dd class="mt-1 flex items-baseline gap-2">
                                <span class="text-2xl font-bold tabular-nums {{ ($runScores['backend'] ?? 0) >= 100 ? 'text-emerald-800' : 'text-school-dark' }}">
                                    {{ $runScores['backend'] !== null ? number_format($runScores['backend'], 2) : '-' }}
                                </span>
                                @if ($itemSummary['total_items'] > 0)
                                    <span class="text-xs font-medium tabular-nums {{ $itemSummary['failed_items'] === 0 ? 'text-emerald-800' : 'text-school-primary' }}">
                                        {{ $itemSummary['passed_items'] }}/{{ $itemSummary['total_items'] }} items
                                    </span>
                                @endif
                            </dd>
                            <p class="mt-1 text-[11px] tabular-nums text-school-muted">
                                @if ($itemSummary['total_checks'] > 0)
                                    {{ $itemSummary['passed_checks'] }}/{{ $itemSummary['total_checks'] }} assertions passed
                                @else
                                    No endpoint assertions recorded
                                @endif
                            </p>
                        </div>

                        <div class="px-6 py-4">
                            <dt class="text-xs font-medium text-school-muted">Frontend Score</dt>
                            <dd class="mt-1 flex items-baseline gap-2">
                                @if ($runScores['frontend'] !== null)
                                    <span class="text-2xl font-bold tabular-nums {{ $runScores['frontend'] >= 100 ? 'text-emerald-800' : 'text-school-dark' }}">
                                        {{ number_format($runScores['frontend'], 2) }}
                                    </span>
                                    @if ($runScores['frontend_provisional'])
                                        <span class="text-[11px] font-medium text-amber-900">Provisional</span>
                                    @endif
                                @else
                                    <span class="text-2xl font-bold text-school-muted">-</span>
                                    <span class="text-xs text-school-muted">
                                        {{ $selectedRun->frontend_path !== null ? 'Not scored' : 'Not submitted' }}
                                    </span>
                                @endif
                            </dd>
                            <p class="mt-1 text-[11px] text-school-muted">
                                @php
                                    $feBuildStage = $orderedStages->firstWhere('stage', 'frontend_build');
                                    $pageStage = $orderedStages->firstWhere('stage', 'page_test');
                                @endphp
                                @if ($feBuildStage)
                                    Build: <span class="font-medium text-school-dark">{{ $feBuildStage->status->value }}</span>
                                    @if ($pageStage)
                                        &middot; Pages: <span class="font-medium text-school-dark">{{ $pageStage->status->value }}</span>
                                    @endif
                                @else
                                    Waiting for frontend build
                                @endif
                            </p>
                        </div>

                        <div class="px-6 py-4">
                            <dt class="text-xs font-medium text-school-muted">Backend-Frontend Connection</dt>
                            <dd class="mt-1.5">
                                @php
                                    $connVal = $runScores['connection'] ?? 'skipped';
                                    $connBadge = match ($connVal) {
                                        'passed' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                                        'failed' => 'border-red-200 bg-red-50 text-red-900',
                                        default => 'border-school-border bg-school-subtle text-school-muted',
                                    };
                                @endphp
                                <span class="inline-flex rounded border px-2.5 py-1 text-xs font-semibold {{ $connBadge }}">
                                    {{ ucfirst($connVal) }}
                                </span>
                            </dd>
                            <p class="mt-1.5 text-[11px] text-school-muted">
                                @if ($connVal === 'passed')
                                    Frontend communicates with backend API
                                @elseif ($connVal === 'failed')
                                    Playwright @connection check failed
                                @else
                                    Requires Playwright &amp; both builds
                                @endif
                            </p>
                        </div>
                    </dl>
                @endif

                {{-- Module Publish Readiness & Publish Action (Module Checks only) --}}
                @if ($readiness !== null && $selectedRun->module !== null)
                    <div class="border-b border-school-border {{ $readiness['is_published'] ? 'bg-emerald-50/60' : ($readiness['can_publish'] ? 'bg-emerald-50/70' : 'bg-school-subtle/70') }} px-6 py-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-bold text-school-dark">Module Publish Readiness (v{{ $readiness['version'] }})</h3>
                                    @if ($readiness['is_published'])
                                        <span class="rounded border border-emerald-300 bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-900">Published</span>
                                    @elseif ($readiness['can_publish'])
                                        <span class="rounded border border-emerald-300 bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-900">Ready to publish</span>
                                    @else
                                        <span class="rounded border border-amber-300 bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-950">
                                            {{ count($readiness['blockers']) }} requirement(s) pending
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-school-muted">
                                    Publishing unlocks the module schedule so students can view soal, download materials, and submit solutions.
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($readiness['can_publish'])
                                    <form
                                        method="POST"
                                        action="{{ route('admin.modules.publish', $selectedRun->module) }}"
                                        data-confirm="Publish {{ $selectedRun->module->title }} now? Students will see it once its open time arrives."
                                        data-confirm-title="Publish module"
                                        data-confirm-button="Publish now"
                                        data-confirm-tone="dark"
                                    >
                                        @csrf
                                        <button
                                            type="submit"
                                            class="inline-flex min-h-10 items-center rounded-md bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800"
                                        >
                                            Publish module now
                                        </button>
                                    </form>
                                @elseif (! $readiness['is_published'])
                                    <a
                                        href="{{ route('admin.modules.edit', $selectedRun->module) }}"
                                        class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-white px-3.5 py-2 text-xs font-semibold text-school-dark hover:bg-school-surface"
                                    >
                                        Configure schedule &amp; files
                                    </a>
                                    <a
                                        href="{{ route('admin.event-settings.edit') }}"
                                        class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-white px-3.5 py-2 text-xs font-semibold text-school-dark hover:bg-school-surface"
                                    >
                                        Event settings
                                    </a>
                                @endif
                            </div>
                        </div>

                        <ul class="mt-4 grid gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($readiness['checks'] as $rCheck)
                                <li class="flex items-start gap-2.5 rounded-md border {{ $rCheck['passed'] ? 'border-emerald-200 bg-white' : 'border-amber-200 bg-white' }} px-3.5 py-2.5 text-xs">
                                    <span class="mt-0.5 shrink-0 font-bold {{ $rCheck['passed'] ? 'text-emerald-700' : 'text-school-primary' }}" aria-hidden="true">
                                        {{ $rCheck['passed'] ? '✓' : '✗' }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-school-dark">{{ $rCheck['label'] }}</p>
                                        <p class="mt-0.5 text-[11px] leading-relaxed text-school-muted">{{ $rCheck['detail'] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        @if ($readiness['playwright_missing'])
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-950">
                                <div class="space-y-0.5">
                                    <p class="font-semibold">Install Playwright in grader/ to run frontend &amp; connection checks</p>
                                    <p class="text-[11px] text-amber-900">
                                        Your backend already passed 100%. Once Playwright is installed, click <strong>Re-run job</strong> to run `page_test` and `connection_test` and unlock Publish.
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <code id="pw-install-cmd" class="rounded border border-amber-300 bg-white px-2.5 py-1.5 font-mono text-[11px] font-semibold text-school-dark">cd grader &amp;&amp; npm install @playwright/test &amp;&amp; npx playwright install chromium</code>
                                    <button
                                        type="button"
                                        data-copy-target="pw-install-cmd"
                                        class="inline-flex min-h-9 items-center rounded-md bg-school-dark px-3 py-1.5 text-xs font-semibold text-white hover:bg-school-primary"
                                    >
                                        Copy
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Ordered Stage Pipeline Strip --}}
                @if ($orderedStages->isNotEmpty())
                    <div class="border-b border-school-border px-6 py-3.5">
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($orderedStages as $stage)
                                @php
                                    $stageClass = match ($stage->status) {
                                        \App\Enums\StageStatus::Passed => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                                        \App\Enums\StageStatus::Running => 'border-sky-200 bg-sky-50 text-sky-900',
                                        \App\Enums\StageStatus::Failed => 'border-red-200 bg-red-50 text-red-900',
                                        default => 'border-school-border bg-school-subtle text-school-muted',
                                    };
                                    $stageIcon = match ($stage->status) {
                                        \App\Enums\StageStatus::Passed => '✓',
                                        \App\Enums\StageStatus::Running => '●',
                                        \App\Enums\StageStatus::Failed => '✗',
                                        default => '-',
                                    };
                                    $hasStageLog = isset($stageLogs[$stage->stage]);
                                @endphp
                                @if ($hasStageLog)
                                    <button
                                        type="button"
                                        wire:click="inspectStageLog('{{ $stage->stage }}')"
                                        title="Open {{ $stage->stage }} log"
                                        class="inline-flex items-center gap-1.5 rounded border px-2.5 py-1 font-mono text-[11px] font-medium transition-opacity hover:opacity-85 {{ $stageClass }}"
                                    >
                                        <span class="font-bold" aria-hidden="true">{{ $stageIcon }}</span>
                                        <span>{{ $stage->stage }}</span>
                                        <span class="opacity-75">({{ $stage->duration_ms !== null ? number_format($stage->duration_ms).'ms' : $stage->status->value }})</span>
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded border px-2.5 py-1 font-mono text-[11px] font-medium {{ $stageClass }}">
                                        <span class="font-bold" aria-hidden="true">{{ $stageIcon }}</span>
                                        <span>{{ $stage->stage }}</span>
                                        <span class="opacity-75">({{ $stage->duration_ms !== null ? number_format($stage->duration_ms).'ms' : $stage->status->value }})</span>
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Status / Rejection Reason Banner --}}
                @if (filled($selectedRun->status_message))
                    <div class="border-b px-6 py-3.5 text-xs {{ $selectedRun->status === \App\Enums\SubmissionStatus::Graded ? 'border-emerald-200 bg-emerald-50 text-emerald-950' : 'border-red-200 bg-red-50 text-red-950' }}">
                        <p class="font-semibold">
                            {{ $selectedRun->status === \App\Enums\SubmissionStatus::Rejected ? 'Rejection Reason' : 'Status Message' }}
                        </p>
                        <p class="mt-1 font-mono text-xs">{{ $selectedRun->status_message }}</p>
                    </div>
                @endif

                {{-- Inspector View Tabs --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-school-border bg-school-subtle px-6">
                    <nav class="-mb-px flex flex-wrap gap-1" aria-label="Run inspection views">
                        <button
                            type="button"
                            wire:click="setTab('results')"
                            class="inline-flex min-h-11 items-center gap-2 border-b-2 px-4 text-xs font-semibold transition-colors {{ $activeTab === 'results' ? 'border-school-primary text-school-dark' : 'border-transparent text-school-muted hover:text-school-dark' }}"
                        >
                            <span>Endpoints &amp; Checks</span>
                            <span class="rounded bg-white px-1.5 py-0.5 font-mono text-[11px] tabular-nums text-school-dark ring-1 ring-inset ring-school-border">
                                {{ $itemSummary['passed_items'] }}/{{ $itemSummary['total_items'] }}
                            </span>
                        </button>

                        <button
                            type="button"
                            wire:click="setTab('terminal')"
                            class="inline-flex min-h-11 items-center gap-2 border-b-2 px-4 text-xs font-semibold transition-colors {{ $activeTab === 'terminal' ? 'border-school-primary text-school-dark' : 'border-transparent text-school-muted hover:text-school-dark' }}"
                        >
                            <span>Working Terminal</span>
                            @if ($selectedRun->status === \App\Enums\SubmissionStatus::Running)
                                <span class="rounded bg-sky-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-sky-900">LIVE</span>
                            @endif
                        </button>

                        <button
                            type="button"
                            wire:click="setTab('stage_logs')"
                            class="inline-flex min-h-11 items-center gap-2 border-b-2 px-4 text-xs font-semibold transition-colors {{ $activeTab === 'stage_logs' ? 'border-school-primary text-school-dark' : 'border-transparent text-school-muted hover:text-school-dark' }}"
                        >
                            <span>Stage Logs</span>
                            <span class="rounded bg-white px-1.5 py-0.5 font-mono text-[11px] tabular-nums text-school-dark ring-1 ring-inset ring-school-border">
                                {{ count($stageLogs) }}
                            </span>
                        </button>
                    </nav>
                </div>

                {{-- TAB 1: Detailed Endpoint & Test Item Results --}}
                @if ($activeTab === 'results')
                    <div class="bg-white">
                        @if ($itemSummary['total_items'] === 0)
                            <div class="px-6 py-10 text-center text-sm text-school-muted">
                                @if (in_array($selectedRun->status, [\App\Enums\SubmissionStatus::Queued, \App\Enums\SubmissionStatus::Running], true))
                                    Grading is still in progress. Switch to <strong>Working Terminal</strong> to watch live stage progress.
                                @else
                                    No endpoint or page test items were recorded for this run. Check the <strong>Working Terminal</strong> or <strong>Stage Logs</strong> tab for details.
                                @endif
                            </div>
                        @else
                            {{-- Filter & Search Bar --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-school-border px-6 py-3.5">
                                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                    @php
                                        $filterButtons = [
                                            ['key' => 'all', 'label' => "All ({$itemSummary['total_items']})"],
                                            ['key' => 'passed', 'label' => "Passed ({$itemSummary['passed_items']})"],
                                            ['key' => 'failed', 'label' => "Failed ({$itemSummary['failed_items']})"],
                                        ];
                                        if ($itemSummary['backend_count'] > 0) {
                                            $filterButtons[] = ['key' => 'backend', 'label' => "Backend ({$itemSummary['backend_count']})"];
                                        }
                                        if ($itemSummary['frontend_count'] > 0) {
                                            $filterButtons[] = ['key' => 'frontend', 'label' => "Frontend ({$itemSummary['frontend_count']})"];
                                        }
                                        if ($itemSummary['connection_count'] > 0) {
                                            $filterButtons[] = ['key' => 'connection', 'label' => "Connection ({$itemSummary['connection_count']})"];
                                        }
                                    @endphp
                                    @foreach ($filterButtons as $fBtn)
                                        <button
                                            type="button"
                                            wire:click="setCheckFilter('{{ $fBtn['key'] }}')"
                                            class="min-h-8 rounded-md border px-2.5 py-1 font-medium transition-colors {{ $checkFilter === $fBtn['key'] ? 'border-school-dark bg-school-dark text-white' : 'border-school-border bg-white text-school-dark hover:bg-school-subtle' }}"
                                        >
                                            {{ $fBtn['label'] }}
                                        </button>
                                    @endforeach
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <label for="worker-check-search" class="sr-only">Filter endpoints by code or name</label>
                                    <input
                                        id="worker-check-search"
                                        type="search"
                                        wire:model.live.debounce.200ms="checkSearch"
                                        placeholder="Search B1, login, course..."
                                        class="min-h-9 w-56 rounded-md border border-school-border bg-white px-3 py-1.5 text-xs text-school-dark placeholder:text-school-muted"
                                    >
                                    <button
                                        type="button"
                                        wire:click="toggleExpandAllChecks"
                                        class="inline-flex min-h-9 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-medium text-school-dark hover:bg-school-subtle"
                                    >
                                        {{ $expandAllChecks ? 'Collapse all' : 'Expand all' }}
                                    </button>
                                </div>
                            </div>

                            @if ($filteredItems->isEmpty())
                                <div class="px-6 py-10 text-center text-xs text-school-muted">
                                    No endpoints match your current filter. Clear the search or switch back to <strong>All</strong>.
                                </div>
                            @else
                                <div class="max-h-[65vh] divide-y divide-school-border overflow-y-auto">
                                    @foreach ($filteredItems as $itemResult)
                                        @php
                                            $checks = is_array($itemResult->checks) ? $itemResult->checks : [];
                                            $totalChecks = count($checks);
                                            $hasFailure = $totalChecks === 0 || collect($checks)->contains(fn ($c) => empty($c['passed']));
                                            $partCode = match ($itemResult->testItem?->part) {
                                                \App\Enums\TestItemPart::Backend => 'BE',
                                                \App\Enums\TestItemPart::Frontend => 'FE',
                                                \App\Enums\TestItemPart::Connection => 'CONN',
                                                default => 'ITEM',
                                            };
                                        @endphp
                                        <details @if ($hasFailure || $expandAllChecks) open @endif class="group px-6 py-3">
                                            <summary class="flex min-h-9 cursor-pointer items-center justify-between gap-4 text-xs">
                                                <div class="flex min-w-0 items-center gap-2.5">
                                                    <span class="w-4 shrink-0 text-center text-sm font-bold {{ $hasFailure ? 'text-school-primary' : 'text-emerald-700' }}" aria-hidden="true">
                                                        {{ $hasFailure ? '✗' : '✓' }}
                                                    </span>
                                                    <span class="shrink-0 rounded border border-school-border bg-school-subtle px-1.5 py-0.5 font-mono text-[11px] font-bold text-school-dark">
                                                        {{ $itemResult->testItem?->code ?? '?' }}
                                                    </span>
                                                    <span class="shrink-0 rounded bg-school-surface px-1.5 py-0.5 font-mono text-[10px] font-semibold text-school-muted">
                                                        {{ $partCode }}
                                                    </span>
                                                    <span class="truncate font-medium text-school-dark">
                                                        {{ $itemResult->testItem?->name ?? 'Unnamed test item' }}
                                                    </span>
                                                </div>

                                                <div class="flex shrink-0 items-center gap-3 tabular-nums">
                                                    @if ($itemResult->testItem !== null)
                                                        <span class="hidden text-[11px] text-school-muted sm:inline">
                                                            wt {{ number_format((float) $itemResult->testItem->weight, 1) }}
                                                        </span>
                                                    @endif
                                                    <span class="rounded border px-2 py-0.5 font-mono text-[11px] font-semibold {{ $hasFailure ? 'border-red-200 bg-red-50 text-red-900' : 'border-emerald-200 bg-emerald-50 text-emerald-900' }}">
                                                        {{ $itemResult->passed_checks }}/{{ $totalChecks }}
                                                    </span>
                                                </div>
                                            </summary>

                                            <ul class="mt-2.5 space-y-1.5 border-t border-school-border pt-2.5 pl-6 text-xs">
                                                @foreach ($checks as $check)
                                                    <li class="space-y-1">
                                                        <div class="flex items-start gap-2">
                                                            <span class="font-bold {{ ! empty($check['passed']) ? 'text-emerald-700' : 'text-school-primary' }}" aria-hidden="true">
                                                                {{ ! empty($check['passed']) ? '✓' : '✗' }}
                                                            </span>
                                                            <span class="text-school-dark">{{ $check['name'] ?? 'Assertion' }}</span>
                                                        </div>
                                                        @if (empty($check['passed']) && ! empty($check['message']))
                                                            <p class="ml-5 rounded border border-red-200 bg-red-50 px-3 py-1.5 font-mono text-[11px] text-red-900">
                                                                {{ $check['message'] }}
                                                            </p>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>

                                            @if ($hasFailure && filled($itemResult->testItem?->hint))
                                                <p class="mt-2.5 ml-6 rounded border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs text-amber-950">
                                                    <span class="font-semibold">Hint:</span> {{ $itemResult->testItem->hint }}
                                                </p>
                                            @endif
                                        </details>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>
                @endif

                {{-- TAB 2: Structured Working Terminal Console --}}
                @if ($activeTab === 'terminal')
                    <div class="bg-school-dark text-stone-100">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-5 py-3 font-mono text-[11px] text-stone-300">
                            <div class="min-w-0 truncate">
                                <span class="text-stone-400">CMD</span>
                                <span class="ml-2 text-stone-100">{{ $graderUseSudo ? "sudo -n -u {$graderSudoUser} {$graderBinary}" : $graderBinary }} {{ $selectedRun->id }}</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <div class="inline-flex rounded border border-white/15 bg-white/5 p-0.5 text-[11px]">
                                    <button
                                        type="button"
                                        wire:click="setTerminalMode('formatted')"
                                        class="rounded px-2.5 py-1 font-sans font-medium {{ $terminalMode === 'formatted' ? 'bg-white text-school-dark' : 'text-stone-300 hover:text-white' }}"
                                    >
                                        Formatted
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="setTerminalMode('raw')"
                                        class="rounded px-2.5 py-1 font-sans font-medium {{ $terminalMode === 'raw' ? 'bg-white text-school-dark' : 'text-stone-300 hover:text-white' }}"
                                    >
                                        Raw
                                    </button>
                                </div>

                                @if ($terminalLog !== '')
                                    <button
                                        type="button"
                                        data-copy-target="worker-terminal-raw-source"
                                        class="inline-flex min-h-8 items-center rounded border border-white/20 bg-white/10 px-2.5 py-1 font-sans text-[11px] font-semibold text-white hover:bg-white/20"
                                    >
                                        Copy log
                                    </button>
                                @endif
                            </div>
                        </div>

                        <pre id="worker-terminal-raw-source" class="hidden">{{ $terminalLog }}</pre>

                        @if ($terminalLog === '')
                            @if ($selectedRun->status === \App\Enums\SubmissionStatus::Queued)
                                <div class="space-y-2 px-6 py-8 font-mono text-xs text-stone-300">
                                    <p>[queued] Run #{{ $selectedRun->id }} is waiting in the {{ $queueConnection }} queue.</p>
                                    @if (! $workerStatus['online'])
                                        <p class="text-amber-300">[hint] No queue worker is online. Run `php artisan queue:work --tries=1 --timeout=1320` to start grading.</p>
                                    @else
                                        <p class="text-emerald-300">[info] Worker is online and will pick up this run next.</p>
                                    @endif
                                </div>
                            @else
                                <p class="px-6 py-8 font-mono text-xs text-stone-400">No terminal output captured for run #{{ $selectedRun->id }}.</p>
                            @endif
                        @elseif ($terminalMode === 'raw')
                            <pre class="max-h-[540px] overflow-auto px-5 py-4 font-mono text-xs leading-relaxed text-stone-100">{{ $terminalLog }}</pre>
                        @else
                            <div class="max-h-[540px] divide-y divide-white/5 overflow-auto font-mono text-xs">
                                @foreach ($parsedTerminal as $row)
                                    @php
                                        $rowBg = match ($row['type']) {
                                            'banner' => 'bg-white/5',
                                            'error' => 'bg-red-950/60',
                                            default => '',
                                        };
                                    @endphp
                                    <div class="flex items-start gap-3 px-5 py-2 {{ $rowBg }}">
                                        <span class="w-7 shrink-0 select-none text-right tabular-nums text-stone-500">{{ $row['line'] }}</span>
                                        <span class="w-24 shrink-0 tabular-nums text-stone-400">{{ $row['time'] ?? '' }}</span>

                                        @if ($row['type'] === 'stage')
                                            @php
                                                $stBadge = match ($row['status']) {
                                                    'passed' => 'bg-emerald-950 text-emerald-300 ring-emerald-700/60',
                                                    'running' => 'bg-sky-950 text-sky-300 ring-sky-700/60',
                                                    'failed' => 'bg-red-950 text-red-300 ring-red-700/60',
                                                    default => 'bg-stone-800 text-stone-300 ring-stone-600/60',
                                                };
                                            @endphp
                                            <div class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-2">
                                                <div class="flex items-center gap-2.5">
                                                    <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-stone-300">stage</span>
                                                    <span class="font-semibold text-white">{{ $row['stage'] }}</span>
                                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase ring-1 ring-inset {{ $stBadge }}">
                                                        {{ $row['status'] }}
                                                    </span>
                                                </div>
                                                @if ($row['duration_ms'] !== null)
                                                    <span class="tabular-nums text-stone-400">{{ number_format($row['duration_ms']) }} ms</span>
                                                @endif
                                            </div>
                                        @elseif ($row['type'] === 'banner')
                                            <div class="min-w-0 flex-1 font-semibold text-amber-200">{{ $row['text'] }}</div>
                                        @elseif ($row['type'] === 'command')
                                            <div class="min-w-0 flex-1 break-all text-sky-300">{{ $row['text'] }}</div>
                                        @elseif ($row['type'] === 'meta')
                                            <div class="min-w-0 flex-1 break-all text-stone-400">{{ $row['text'] }}</div>
                                        @elseif ($row['type'] === 'error')
                                            <div class="min-w-0 flex-1 break-words text-red-300">{{ $row['text'] }}</div>
                                        @elseif ($row['type'] === 'result')
                                            <div class="min-w-0 flex-1 break-words text-emerald-300">{{ $row['text'] }}</div>
                                        @else
                                            <div class="min-w-0 flex-1 break-words text-stone-200">{{ $row['text'] }}</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                {{-- TAB 3: Tabbed Stage Output Logs --}}
                @if ($activeTab === 'stage_logs')
                    @if ($stageLogs === [])
                        <div class="px-6 py-10 text-center text-xs text-school-muted">
                            No stage log files were archived for run #{{ $selectedRun->id }}.
                        </div>
                    @else
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-school-border bg-white px-6 py-3">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($stageLogs as $stageName => $sLog)
                                    @php
                                        $isCurrentStage = $activeStageLog !== null && $activeStageLog['stage'] === $stageName;
                                        $dotClass = match ($sLog['status']) {
                                            'passed' => 'bg-emerald-600',
                                            'failed' => 'bg-school-primary',
                                            default => 'bg-stone-400',
                                        };
                                    @endphp
                                    <button
                                        type="button"
                                        wire:click="inspectStageLog('{{ $stageName }}')"
                                        class="inline-flex min-h-9 items-center gap-2 rounded-md border px-3 py-1.5 font-mono text-xs font-medium transition-colors {{ $isCurrentStage ? 'border-school-dark bg-school-dark text-white' : 'border-school-border bg-school-subtle text-school-dark hover:bg-school-surface' }}"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}" aria-hidden="true"></span>
                                        <span>{{ $stageName }}</span>
                                        @if ($sLog['duration_ms'] !== null)
                                            <span class="opacity-70">{{ number_format($sLog['duration_ms']) }}ms</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>

                            @if ($activeStageLog !== null)
                                <button
                                    type="button"
                                    data-copy-target="worker-active-stage-log"
                                    class="inline-flex min-h-9 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-semibold text-school-dark hover:bg-school-subtle"
                                >
                                    Copy stage output
                                </button>
                            @endif
                        </div>

                        @if ($activeStageLog !== null)
                            <pre id="worker-active-stage-log" class="max-h-[540px] overflow-auto bg-school-dark px-6 py-5 font-mono text-xs leading-relaxed text-stone-100">{{ $activeStageLog['content'] }}</pre>
                        @endif
                    @endif
                @endif
            @endif
        </section>
    </div>

    {{-- Failed Queue Jobs Diagnostics --}}
    @if ($failedJobs->isNotEmpty())
        <section class="overflow-hidden rounded-lg border border-red-200 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-red-200 bg-red-50 px-6 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-red-950">Failed Queue Jobs ({{ $failedJobs->count() }})</h2>
                    <p class="text-xs text-red-900">Recent uncaught worker exceptions from the failed_jobs table.</p>
                </div>
                <button
                    type="button"
                    wire:click="clearFailedJobs"
                    class="inline-flex min-h-10 items-center rounded-md border border-red-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-red-900 hover:bg-red-100"
                >
                    Clear failed jobs
                </button>
            </div>
            <div class="divide-y divide-school-border">
                @foreach ($failedJobs as $fJob)
                    <details class="px-6 py-3.5">
                        <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-mono font-semibold text-red-900">{{ $fJob['summary'] }}</span>
                            <span class="tabular-nums text-school-muted">{{ $fJob['failed_at'] }}</span>
                        </summary>
                        <pre class="mt-3 max-h-60 overflow-auto rounded-md border border-school-border bg-school-subtle p-3 font-mono text-[11px] text-school-dark">{{ $fJob['exception'] }}</pre>
                    </details>
                @endforeach
            </div>
        </section>
    @endif
</div>
