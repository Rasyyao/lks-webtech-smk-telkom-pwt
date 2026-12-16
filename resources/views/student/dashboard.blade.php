@component('layouts.app', ['title' => 'Student Dashboard'])
    <div class="space-y-6">
        <section class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-school-primary">Student Dashboard</p>
                <h1 class="mt-1 text-2xl font-bold text-school-dark">{{ $student->name }}</h1>
            </div>

            <form method="POST" action="{{ route('student.access.logout') }}">
                @csrf
                <button
                    type="submit"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-surface"
                >
                    Not you?
                </button>
            </form>
        </section>

        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-base font-semibold text-school-dark">Submission History</h2>
            </div>

            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-school-surface text-xs uppercase tracking-wide text-school-muted">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Module</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Backend</th>
                        <th class="px-4 py-3">Frontend</th>
                        <th class="px-4 py-3">Submitted (WIB)</th>
                        <th class="px-4 py-3 text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($submissions as $submission)
                        @php
                            $statusClass = match ($submission->status) {
                                \App\Enums\SubmissionStatus::Graded => 'bg-emerald-100 text-emerald-800',
                                \App\Enums\SubmissionStatus::Queued, \App\Enums\SubmissionStatus::Running => 'bg-amber-100 text-amber-800',
                                default => 'bg-red-100 text-red-800',
                            };

                            $backendDisplay = $submission->backend_override ?? $submission->backend_score;
                            $frontendDisplay = $submission->frontend_override ?? $submission->frontend_auto_score;
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-school-muted">#{{ $submission->id }}</td>
                            <td class="px-4 py-3 font-medium text-school-dark">
                                {{ $submission->module->title }}
                                @if ($submission->is_late)
                                    <span class="ml-1 inline-flex rounded bg-amber-100 px-1.5 py-0.5 text-xs font-medium text-amber-800">Late</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusClass }}">
                                    {{ str_replace('_', ' ', ucfirst($submission->status->value)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 tabular-nums text-school-dark">
                                @if ($backendDisplay !== null)
                                    {{ number_format((float) $backendDisplay, 2) }}
                                @elseif ($submission->backend_path !== null)
                                    <span class="text-school-muted">Pending</span>
                                @else
                                    <span class="text-school-muted">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-school-dark">
                                @if ($frontendDisplay !== null)
                                    <span class="tabular-nums">{{ number_format((float) $frontendDisplay, 2) }}</span>
                                @elseif ($submission->frontend_path !== null)
                                    <span class="text-xs text-school-muted">Frontend: waiting for coach</span>
                                @else
                                    <span class="text-school-muted">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-school-muted">
                                {{ $submission->created_at?->copy()->timezone($displayTimezone)->format('d M Y H:i') }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a
                                    href="{{ route('student.submissions.show', $submission) }}"
                                    class="font-medium text-school-primary hover:text-school-primary-dark"
                                >
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-school-muted">
                                No submissions yet. Go to the home page to submit your work.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        @if (! empty($progress['modules']) || ! empty($progress['most_failed_items']))
            <div class="grid gap-6 sm:grid-cols-2">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h2 class="text-base font-semibold text-school-dark">Best Score per Module</h2>
                    <ul class="mt-3 divide-y divide-slate-200 text-sm">
                        @foreach ($progress['modules'] as $row)
                            <li class="flex items-center justify-between py-2">
                                <span class="font-medium text-school-dark">{{ $row['module']->title }}</span>
                                <span class="font-semibold tabular-nums text-school-dark">{{ number_format($row['best_score'], 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h2 class="text-base font-semibold text-school-dark">Items You Fail Most Often</h2>
                    @if (empty($progress['most_failed_items']))
                        <p class="mt-2 text-sm text-school-muted">No frequent mistakes recorded yet.</p>
                    @else
                        <ul class="mt-3 divide-y divide-slate-200 text-sm">
                            @foreach ($progress['most_failed_items'] as $item)
                                <li class="flex items-center justify-between py-2">
                                    <span>
                                        <span class="font-mono text-xs font-semibold text-school-primary">[{{ $item['code'] }}]</span>
                                        <span class="text-school-dark">{{ $item['name'] }}</span>
                                    </span>
                                    <span class="text-xs font-medium text-school-muted">{{ $item['fail_count'] }}x</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        @endif
    </div>
@endcomponent
