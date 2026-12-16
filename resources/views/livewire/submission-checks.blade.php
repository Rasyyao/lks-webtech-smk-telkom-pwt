<div @if ($isPolling) wire:poll.5s @endif class="space-y-6">
    @php
        $statusClass = match ($submission->status) {
            \App\Enums\SubmissionStatus::Graded => 'bg-emerald-100 text-emerald-800',
            \App\Enums\SubmissionStatus::Queued, \App\Enums\SubmissionStatus::Running => 'bg-amber-100 text-amber-800',
            default => 'bg-red-100 text-red-800',
        };
    @endphp

    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-school-primary">
                    Submission #{{ $submission->id }}
                </p>
                <h1 class="mt-1 text-2xl font-bold text-school-dark">
                    {{ $submission->module->title }}
                </h1>
                <p class="mt-1 text-xs text-school-muted">
                    Submitted {{ $submission->created_at?->copy()->timezone($displayTimezone)->format('d M Y H:i') }} WIB
                    @if ($submission->is_late)
                        · <span class="font-semibold text-amber-800">Late submission</span>
                    @endif
                </p>
            </div>

            <div class="text-right">
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                    {{ str_replace('_', ' ', ucfirst($submission->status->value)) }}
                </span>
                @if ($isPolling)
                    <p class="mt-1 text-xs text-school-muted">Refreshing every 5 seconds...</p>
                @endif
            </div>
        </div>

        @if (filled($submission->status_message))
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                {{ $submission->status_message }}
            </div>
        @endif

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-lg bg-school-surface p-4">
                <p class="text-xs uppercase tracking-wide text-school-muted">Score</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-school-dark">
                    {{ $moduleScore !== null ? number_format($moduleScore, 2) : '—' }}
                </p>
            </div>
            <div class="rounded-lg bg-school-surface p-4">
                <p class="text-xs uppercase tracking-wide text-school-muted">Backend</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-school-dark">
                    {{ $backendScore !== null ? number_format($backendScore, 2) : '—' }}
                </p>
                @if ($isAdmin && $submission->backend_override !== null)
                    <p class="mt-1 text-xs text-school-muted">
                        Original: {{ $submission->backend_score !== null ? number_format((float) $submission->backend_score, 2) : '—' }}
                    </p>
                @endif
            </div>
            <div class="rounded-lg bg-school-surface p-4">
                <p class="text-xs uppercase tracking-wide text-school-muted">Frontend</p>
                @if ($frontendScore !== null)
                    <p class="mt-1 text-2xl font-bold tabular-nums text-school-dark">
                        {{ number_format($frontendScore, 2) }}
                    </p>
                    @if ($frontendProvisional)
                        <p class="mt-1 text-xs font-medium text-amber-800">Provisional (design not rated yet)</p>
                    @endif
                @elseif ($submission->frontend_path !== null)
                    <p class="mt-2 text-sm font-medium text-school-muted">Frontend: waiting for coach</p>
                @else
                    <p class="mt-1 text-2xl font-bold text-school-muted">&mdash;</p>
                @endif
                @if ($submission->connection_status !== null)
                    <p class="mt-1 text-xs text-school-muted">
                        Connection: <span class="font-semibold text-school-dark">{{ $submission->connection_status->value }}</span>
                    </p>
                @endif
            </div>
        </div>
    </section>

    {{-- Stages --}}
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-semibold text-school-dark">Stages</h2>
        <div class="mt-4 divide-y divide-slate-200">
            @forelse ($stages as $stage)
                @php
                    $icon = match ($stage->status) {
                        \App\Enums\StageStatus::Passed => '✓',
                        \App\Enums\StageStatus::Failed => '✗',
                        \App\Enums\StageStatus::Running => '●',
                        default => '–',
                    };
                    $color = match ($stage->status) {
                        \App\Enums\StageStatus::Passed => 'text-emerald-700',
                        \App\Enums\StageStatus::Failed => 'text-school-primary',
                        \App\Enums\StageStatus::Running => 'text-amber-700',
                        default => 'text-school-muted',
                    };
                @endphp
                <div class="flex items-center justify-between py-2.5 text-sm">
                    <div class="flex items-center gap-3">
                        <span class="font-bold {{ $color }}">{{ $icon }}</span>
                        <span class="font-medium text-school-dark">{{ str_replace('_', ' ', ucfirst($stage->stage)) }}</span>
                    </div>
                    <span class="tabular-nums text-xs text-school-muted">
                        @if ($stage->duration_ms !== null)
                            {{ number_format($stage->duration_ms / 1000, 1) }}s
                        @else
                            {{ $stage->status->value }}
                        @endif
                    </span>
                </div>
            @empty
                <p class="py-3 text-sm text-school-muted">Waiting for grader to start...</p>
            @endforelse
        </div>
    </section>

    {{-- Checks --}}
    @if ($items->isNotEmpty())
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-school-dark">Checks</h2>
            <div class="mt-4 space-y-3">
                @foreach ($items as $itemResult)
                    @php
                        $checks = $itemResult->checks ?? [];
                        $totalChecks = count($checks);
                        $hasFailure = collect($checks)->contains(fn ($c) => empty($c['passed']));
                    @endphp
                    <details @if ($hasFailure)open @endif class="rounded-lg border border-slate-200 bg-school-surface p-4">
                        <summary class="flex cursor-pointer items-center justify-between text-sm font-medium text-school-dark">
                            <span>
                                <span class="mr-2 font-bold {{ $hasFailure ? 'text-school-primary' : 'text-emerald-700' }}">
                                    {{ $hasFailure ? '✗' : '✓' }}
                                </span>
                                <span class="font-mono text-xs">[{{ $itemResult->testItem?->code }}]</span>
                                {{ $itemResult->testItem?->name }}
                            </span>
                            <span class="tabular-nums text-xs text-school-muted">
                                {{ $itemResult->passed_checks }} / {{ $totalChecks }}
                            </span>
                        </summary>

                        <ul class="mt-3 space-y-2 border-t border-slate-200 pt-3 text-sm">
                            @foreach ($checks as $check)
                                <li class="space-y-1">
                                    <div class="flex items-start gap-2">
                                        <span class="font-bold {{ ! empty($check['passed']) ? 'text-emerald-700' : 'text-school-primary' }}">
                                            {{ ! empty($check['passed']) ? '✓' : '✗' }}
                                        </span>
                                        <span class="text-school-dark">{{ $check['name'] ?? 'Check' }}</span>
                                    </div>
                                    @if (empty($check['passed']) && ! empty($check['message']))
                                        <p class="pl-5 font-mono text-xs text-school-primary">
                                            {{ $check['message'] }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if ($hasFailure && filled($itemResult->testItem?->hint))
                            <p class="mt-3 rounded bg-amber-50 px-3 py-2 text-xs text-amber-900">
                                <span class="font-semibold">Hint:</span> {{ $itemResult->testItem->hint }}
                            </p>
                        @endif
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Screenshots --}}
    @if ($screenshots->isNotEmpty())
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-school-dark">Screenshots</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                @foreach ($screenshots as $screenshot)
                    <figure class="overflow-hidden rounded-lg border border-slate-200 bg-school-surface">
                        <img
                            src="{{ route('student.submissions.screenshot', ['submission' => $submission, 'screenshot' => $screenshot]) }}"
                            alt="{{ $screenshot->page }} ({{ $screenshot->viewport->value }})"
                            class="w-full object-cover"
                        >
                        <figcaption class="px-3 py-2 text-xs text-school-muted">
                            {{ $screenshot->page }} · {{ ucfirst($screenshot->viewport->value) }}
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Build log --}}
    @if ($buildLog !== null)
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-school-dark">Build Log</h2>
            <pre class="mt-3 max-h-80 overflow-auto rounded-lg bg-school-dark p-4 font-mono text-xs text-white">{{ $buildLog }}</pre>
        </section>
    @endif
</div>
