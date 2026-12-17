@component('layouts.app', ['title' => 'Student Dashboard'])
    @php
        $nowWib = now()->timezone($displayTimezone);
        $submittedToday = $submissions->contains(function ($sub) use ($displayTimezone, $nowWib): bool {
            return $sub->created_at !== null
                && $sub->created_at->copy()->timezone($displayTimezone)->isSameDay($nowWib);
        });
    @endphp

    <div class="space-y-8">
        {{-- Student Hero Masthead & Unified Summary --}}
        <section class="lks-hero-surface overflow-hidden rounded-2xl border border-white/10 text-white shadow-sm">
            <div class="flex flex-col gap-6 p-6 sm:p-8 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5 text-xs font-medium text-stone-300">
                        <span class="h-2 w-2 rounded-full {{ $submittedToday ? 'bg-emerald-400' : 'bg-school-primary' }}" aria-hidden="true"></span>
                        <span>Student Dashboard</span>
                        <span class="text-white/30" aria-hidden="true">&middot;</span>
                        <span>{{ $submittedToday ? 'Submitted today' : 'No submission yet today' }}</span>
                    </div>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">{{ $student->name }}</h1>
                    <p class="mt-1.5 text-sm text-stone-300">
                        Review your personal grading checks, download active module materials, and track your strongest and weakest test items.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex min-h-11 items-center rounded-md bg-school-primary px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-school-primary-dark"
                    >
                        {{ $ongoingModule !== null ? 'Submit to ongoing module' : 'Open home page' }}
                    </a>
                    <form
                        method="POST"
                        action="{{ route('student.access.logout') }}"
                        data-confirm="Sign out of {{ $student->name }}'s access session on this browser?"
                        data-confirm-title="Leave student session"
                        data-confirm-button="Switch code"
                        data-confirm-tone="dark"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center rounded-md border border-white/20 bg-white/10 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-white/20"
                        >
                            Not you?
                        </button>
                    </form>
                </div>
            </div>

            <dl class="grid divide-y divide-white/10 border-t border-white/10 bg-white/[0.04] sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <div class="px-6 py-4 sm:px-8">
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-300">Total submissions</dt>
                    <dd class="mt-1.5 text-2xl font-bold tabular-nums text-white">{{ $submissions->count() }}</dd>
                </div>
                <div class="px-6 py-4 sm:px-8">
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-300">Average across published modules</dt>
                    <dd class="mt-1.5 text-2xl font-bold tabular-nums text-white">
                        {{ number_format($progress['overall_average'] ?? 0, 2) }}
                    </dd>
                </div>
                <div class="px-6 py-4 sm:px-8">
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-stone-300">Missed modules</dt>
                    <dd class="mt-1.5 text-2xl font-bold tabular-nums text-white">
                        {{ $progress['missed_modules_count'] ?? 0 }}
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Ongoing Module Materials (when a module is open right now) --}}
        @if ($ongoingModule !== null)
            <section aria-label="Ongoing module materials" class="overflow-hidden rounded-xl border border-school-border bg-white">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-school-border bg-school-subtle px-6 py-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                            <span class="text-xs font-semibold uppercase tracking-wider text-emerald-900">Ongoing Module</span>
                        </div>
                        <h2 class="mt-1 text-base font-semibold text-school-dark">{{ $ongoingModule->title }}</h2>
                        <p class="mt-0.5 text-xs text-school-muted">
                            Closes {{ $ongoingModule->closes_at?->copy()->timezone($displayTimezone)->format('j F Y, H:i') }} WIB
                        </p>
                    </div>
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex min-h-11 items-center rounded-md bg-school-primary px-4 py-2 text-xs font-semibold text-white hover:bg-school-primary-dark"
                    >
                        Submit ZIP on home page
                    </a>
                </div>

                @if ($ongoingPublicFiles->isEmpty())
                    <p class="px-6 py-5 text-sm text-school-muted">No downloadable files attached to this module yet.</p>
                @else
                    <ul class="divide-y divide-school-border">
                        @foreach ($ongoingPublicFiles as $file)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3.5">
                                <div class="min-w-0">
                                    <span class="inline-flex rounded px-2 py-0.5 text-xs font-semibold {{ $file->type === \App\Enums\ModuleFileType::Soal ? 'bg-school-primary/10 text-school-primary' : 'bg-school-surface text-school-muted' }}">
                                        {{ $file->type->label() }}
                                    </span>
                                    <span class="ml-2 text-sm font-medium text-school-dark">{{ $file->original_name }}</span>
                                </div>
                                <a
                                    href="{{ route('modules.files.download', ['module' => $ongoingModule, 'file' => $file]) }}"
                                    class="inline-flex min-h-10 items-center rounded-md {{ $file->type === \App\Enums\ModuleFileType::Soal ? 'bg-school-primary text-white hover:bg-school-primary-dark' : 'border border-school-border bg-white text-school-dark hover:bg-school-subtle' }} px-4 py-2 text-xs font-semibold"
                                >
                                    {{ match ($file->type) {
                                        \App\Enums\ModuleFileType::Soal => 'Read soal',
                                        \App\Enums\ModuleFileType::PublicCollection => 'Import Postman JSON',
                                        default => 'Download',
                                    } }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        {{-- Asymmetric Workspace: History (8 cols) + Best Scores & Mistakes (4 cols) --}}
        <div class="grid gap-8 lg:grid-cols-12 lg:items-start">
            <section class="overflow-hidden rounded-xl border border-school-border bg-white lg:col-span-8">
                <div class="border-b border-school-border px-6 py-4">
                    <h2 class="text-base font-semibold text-school-dark">Submission History</h2>
                    <p class="text-xs text-school-muted">Newest attempts first. Open any run to inspect checks and build logs.</p>
                </div>

                @if ($submissions->isEmpty())
                    <div class="px-6 py-10 text-center">
                        <p class="text-sm font-medium text-school-dark">No submissions yet.</p>
                        <p class="mt-1 text-xs text-school-muted">Open the home page to download today's module and upload your first ZIP.</p>
                        <a href="{{ route('home') }}" class="mt-4 inline-flex min-h-11 items-center rounded-md border border-school-border bg-school-subtle px-4 py-2 text-xs font-semibold text-school-dark hover:bg-school-surface">
                            Go to home page
                        </a>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-school-border text-left text-sm">
                            <thead class="bg-school-subtle text-xs font-medium text-school-muted">
                                <tr>
                                    <th class="px-5 py-3">#</th>
                                    <th class="px-4 py-3">Module</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3 text-right">Backend</th>
                                    <th class="px-4 py-3">Frontend</th>
                                    <th class="px-4 py-3 text-right">Submitted (WIB)</th>
                                    <th class="px-5 py-3 text-right">Checks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-school-border">
                                @foreach ($submissions as $submission)
                                    @php
                                        $statusClass = match ($submission->status) {
                                            \App\Enums\SubmissionStatus::Graded => 'bg-emerald-50 text-emerald-900 ring-emerald-200',
                                            \App\Enums\SubmissionStatus::Queued, \App\Enums\SubmissionStatus::Running => 'bg-amber-50 text-amber-900 ring-amber-200',
                                            default => 'bg-red-50 text-red-900 ring-red-200',
                                        };

                                        $backendDisplay = $submission->backend_override ?? $submission->backend_score;
                                        $frontendDisplay = $submission->frontend_override ?? $submission->frontend_auto_score;
                                    @endphp
                                    <tr class="hover:bg-school-subtle">
                                        <td class="px-5 py-3.5 font-mono text-xs text-school-muted">#{{ $submission->id }}</td>
                                        <td class="px-4 py-3.5 font-medium text-school-dark">
                                            {{ $submission->module->title }}
                                            @if ($submission->is_late)
                                                <span class="ml-1 inline-flex rounded bg-amber-100 px-1.5 py-0.5 text-xs font-medium text-amber-900">Late</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <span class="inline-flex rounded px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $statusClass }}">
                                                {{ str_replace('_', ' ', ucfirst($submission->status->value)) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-right tabular-nums text-school-dark">
                                            @if ($backendDisplay !== null)
                                                {{ number_format((float) $backendDisplay, 2) }}
                                            @elseif ($submission->backend_path !== null)
                                                <span class="text-xs text-school-muted">Pending</span>
                                            @else
                                                <span class="text-school-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 text-school-dark">
                                            @if ($frontendDisplay !== null)
                                                <span class="tabular-nums">{{ number_format((float) $frontendDisplay, 2) }}</span>
                                            @elseif ($submission->frontend_path !== null)
                                                <span class="text-xs text-school-muted">Frontend: waiting for coach</span>
                                            @else
                                                <span class="text-school-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3.5 text-right text-xs tabular-nums text-school-muted">
                                            {{ $submission->created_at?->copy()->timezone($displayTimezone)->format('d M Y, H:i') }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right">
                                            <a
                                                href="{{ route('student.submissions.show', $submission) }}"
                                                class="inline-flex min-h-10 items-center font-semibold text-school-primary hover:text-school-primary-dark"
                                            >
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <div class="space-y-6 lg:col-span-4">
                <section class="overflow-hidden rounded-xl border border-school-border bg-white">
                    <div class="border-b border-school-border px-5 py-4">
                        <h2 class="text-base font-semibold text-school-dark">Best Score per Module</h2>
                    </div>

                    @if (empty($progress['modules']))
                        <p class="px-5 py-5 text-xs text-school-muted">No published modules recorded yet.</p>
                    @else
                        <ul class="divide-y divide-school-border text-sm">
                            @foreach ($progress['modules'] as $row)
                                <li class="flex items-center justify-between gap-3 px-5 py-3.5">
                                    <span class="min-w-0 truncate font-medium text-school-dark">{{ $row['module']->title }}</span>
                                    <span class="font-semibold tabular-nums text-school-dark">{{ number_format($row['best_score'], 2) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="overflow-hidden rounded-xl border border-school-border bg-white">
                    <div class="border-b border-school-border px-5 py-4">
                        <h2 class="text-base font-semibold text-school-dark">Items You Fail Most Often</h2>
                    </div>

                    @if (empty($progress['most_failed_items']))
                        <p class="px-5 py-5 text-xs text-school-muted">No failed checks recorded yet.</p>
                    @else
                        <ul class="divide-y divide-school-border text-sm">
                            @foreach ($progress['most_failed_items'] as $item)
                                <li class="flex items-center justify-between gap-3 px-5 py-3">
                                    <span class="min-w-0">
                                        <span class="font-mono text-xs font-semibold text-school-primary">[{{ $item['code'] }}]</span>
                                        <span class="ml-1 text-school-dark">{{ $item['name'] }}</span>
                                    </span>
                                    <span class="shrink-0 rounded bg-red-50 px-2 py-0.5 text-xs font-semibold tabular-nums text-red-900">{{ $item['fail_count'] }}x</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
    </div>
@endcomponent
