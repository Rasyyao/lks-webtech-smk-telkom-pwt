<div @if ($isPolling) wire:poll.5s @endif class="space-y-6">
    @php
        $statusClass = match ($submission->status) {
            \App\Enums\SubmissionStatus::Graded => 'bg-emerald-50 text-emerald-900 ring-emerald-200',
            \App\Enums\SubmissionStatus::Queued, \App\Enums\SubmissionStatus::Running => 'bg-amber-50 text-amber-900 ring-amber-200',
            default => 'bg-red-50 text-red-900 ring-red-200',
        };
    @endphp

    {{-- Header + Score Ledger --}}
    <section class="overflow-hidden rounded-lg border border-school-border bg-white">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-school-border p-6">
            <div>
                <p class="font-mono text-xs font-semibold text-school-primary">
                    Submission #{{ $submission->id }}
                </p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-school-dark">
                    {{ $submission->module->title }}
                </h1>
                <p class="mt-1 text-xs text-school-muted">
                    Submitted {{ $submission->created_at?->copy()->timezone($displayTimezone)->format('d M Y, H:i') }} WIB
                    @if ($submission->is_late)
                        <span class="ml-2 inline-flex rounded bg-amber-100 px-1.5 py-0.5 font-semibold text-amber-900">Late submission</span>
                    @endif
                </p>
            </div>

            <div class="text-right">
                <span class="inline-flex rounded px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">
                    {{ str_replace('_', ' ', ucfirst($submission->status->value)) }}
                </span>
                @if ($isPolling)
                    <p class="mt-1.5 text-xs text-school-muted" role="status">Grading in progress. Refreshing every 5 seconds.</p>
                @endif
            </div>
        </div>

        @if (filled($submission->status_message))
            <div role="alert" class="border-b border-red-200 bg-red-50 px-6 py-3.5 text-sm text-red-900">
                {{ $submission->status_message }}
            </div>
        @endif

        <dl class="grid divide-y divide-school-border sm:grid-cols-3 sm:divide-y-0 sm:divide-x">
            <div class="p-5">
                <dt class="text-xs font-medium text-school-muted">Module Score</dt>
                <dd class="mt-1.5 text-2xl font-bold tabular-nums text-school-dark">
                    {{ $moduleScore !== null ? number_format($moduleScore, 2) : '-' }}
                </dd>
            </div>
            <div class="p-5">
                <dt class="text-xs font-medium text-school-muted">Backend</dt>
                <dd class="mt-1.5 text-2xl font-bold tabular-nums text-school-dark">
                    {{ $backendScore !== null ? number_format($backendScore, 2) : '-' }}
                </dd>
                @if ($isAdmin && $submission->backend_override !== null)
                    <p class="mt-1 text-xs text-school-muted">
                        Original: {{ $submission->backend_score !== null ? number_format((float) $submission->backend_score, 2) : '-' }}
                    </p>
                @endif
            </div>
            <div class="p-5">
                <dt class="text-xs font-medium text-school-muted">Frontend</dt>
                @if ($frontendScore !== null)
                    <dd class="mt-1.5 text-2xl font-bold tabular-nums text-school-dark">
                        {{ number_format($frontendScore, 2) }}
                    </dd>
                    @if ($frontendProvisional)
                        <p class="mt-1 text-xs font-medium text-amber-900">Provisional (design not rated yet)</p>
                    @endif
                @elseif ($submission->frontend_path !== null)
                    <dd class="mt-2 text-sm font-medium text-school-muted">Frontend: waiting for coach</dd>
                @else
                    <dd class="mt-1.5 text-2xl font-bold text-school-muted">-</dd>
                @endif
                @if ($submission->connection_status !== null)
                    <p class="mt-1 text-xs text-school-muted">
                        Connection: <span class="font-semibold text-school-dark">{{ $submission->connection_status->value }}</span>
                    </p>
                @endif
            </div>
        </dl>
    </section>

    {{-- Pipeline Stages --}}
    <section class="overflow-hidden rounded-lg border border-school-border bg-white">
        <div class="border-b border-school-border px-6 py-4">
            <h2 class="text-base font-semibold text-school-dark">Grading Stages</h2>
        </div>

        <div class="divide-y divide-school-border">
            @forelse ($stages as $stage)
                @php
                    $icon = match ($stage->status) {
                        \App\Enums\StageStatus::Passed => '✓',
                        \App\Enums\StageStatus::Failed => '✗',
                        \App\Enums\StageStatus::Running => '●',
                        default => '-',
                    };
                    $color = match ($stage->status) {
                        \App\Enums\StageStatus::Passed => 'text-emerald-700',
                        \App\Enums\StageStatus::Failed => 'text-school-primary',
                        \App\Enums\StageStatus::Running => 'text-amber-700',
                        default => 'text-school-muted',
                    };
                @endphp
                <div class="flex items-center justify-between px-6 py-3 text-sm">
                    <div class="flex items-center gap-3">
                        <span class="w-4 text-center font-bold {{ $color }}" aria-hidden="true">{{ $icon }}</span>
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
                <p class="px-6 py-5 text-sm text-school-muted">Waiting for the queue worker to pick up this submission.</p>
            @endforelse
        </div>
    </section>

    {{-- Detailed Checks (hairline list, no nested floating cards) --}}
    @if ($items->isNotEmpty())
        <section class="overflow-hidden rounded-lg border border-school-border bg-white">
            <div class="border-b border-school-border px-6 py-4">
                <h2 class="text-base font-semibold text-school-dark">Checks</h2>
            </div>

            <div class="divide-y divide-school-border">
                @foreach ($items as $itemResult)
                    @php
                        $checks = $itemResult->checks ?? [];
                        $totalChecks = count($checks);
                        $hasFailure = collect($checks)->contains(fn ($c) => empty($c['passed']));
                    @endphp
                    <details @if ($hasFailure)open @endif class="px-6 py-4">
                        <summary class="flex min-h-10 items-center justify-between gap-4 text-sm font-medium text-school-dark">
                            <span>
                                <span class="mr-2 font-bold {{ $hasFailure ? 'text-school-primary' : 'text-emerald-700' }}" aria-hidden="true">
                                    {{ $hasFailure ? '✗' : '✓' }}
                                </span>
                                <span class="font-mono text-xs text-school-muted">[{{ $itemResult->testItem?->code }}]</span>
                                <span class="ml-1">{{ $itemResult->testItem?->name }}</span>
                            </span>
                            <span class="shrink-0 tabular-nums text-xs text-school-muted">
                                {{ $itemResult->passed_checks }} / {{ $totalChecks }} passed
                            </span>
                        </summary>

                        <ul class="mt-3 space-y-2.5 border-t border-school-border pt-3 text-sm">
                            @foreach ($checks as $check)
                                <li class="space-y-1">
                                    <div class="flex items-start gap-2.5">
                                        <span class="font-bold {{ ! empty($check['passed']) ? 'text-emerald-700' : 'text-school-primary' }}" aria-hidden="true">
                                            {{ ! empty($check['passed']) ? '✓' : '✗' }}
                                        </span>
                                        <span class="text-school-dark">{{ $check['name'] ?? 'Check' }}</span>
                                    </div>
                                    @if (empty($check['passed']) && ! empty($check['message']))
                                        <p class="ml-6 rounded bg-red-50 px-3 py-1.5 font-mono text-xs text-red-900">
                                            {{ $check['message'] }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if ($hasFailure && filled($itemResult->testItem?->hint))
                            <p class="mt-3 rounded border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-950">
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
        <section class="overflow-hidden rounded-lg border border-school-border bg-white">
            <div class="border-b border-school-border px-6 py-4">
                <h2 class="text-base font-semibold text-school-dark">Captured Screenshots</h2>
            </div>
            <div class="grid gap-5 p-6 sm:grid-cols-2">
                @foreach ($screenshots as $screenshot)
                    <figure class="overflow-hidden rounded-md border border-school-border bg-school-subtle">
                        <img
                            src="{{ route('student.submissions.screenshot', ['submission' => $submission, 'screenshot' => $screenshot]) }}"
                            alt="{{ $screenshot->page }} ({{ $screenshot->viewport->value }})"
                            width="1440"
                            height="900"
                            loading="lazy"
                            class="aspect-video w-full object-cover"
                        >
                        <figcaption class="border-t border-school-border px-3.5 py-2 text-xs font-medium text-school-muted">
                            {{ $screenshot->page }} ({{ ucfirst($screenshot->viewport->value) }})
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Build log --}}
    @if ($buildLog !== null)
        <section class="overflow-hidden rounded-lg border border-school-border bg-white">
            <div class="border-b border-school-border px-6 py-4">
                <h2 class="text-base font-semibold text-school-dark">Build Log</h2>
            </div>
            <pre class="max-h-80 overflow-auto bg-school-dark p-5 font-mono text-xs leading-relaxed text-stone-100">{{ $buildLog }}</pre>
        </section>
    @endif
</div>
