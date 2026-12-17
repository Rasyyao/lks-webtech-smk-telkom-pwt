@component('layouts.admin', ['title' => 'Submissions'])
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-school-border pb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-school-muted">Evaluation Queue</p>
            <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-school-dark sm:text-3xl">Submissions</h1>
            <p class="mt-1 text-sm text-school-muted">Filter, inspect, and regrade student submissions across published modules.</p>
        </div>

        <form method="POST" action="{{ route('admin.submissions.regrade-frontends') }}" data-confirm="Queue regrading for all stored frontend submissions that have not been graded automatically yet?" data-confirm-title="Regrade stored frontends" data-confirm-button="Queue regrade" data-confirm-tone="dark">
            @csrf
            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark transition-colors hover:bg-school-subtle">
                Regrade stored frontends
            </button>
        </form>
    </div>

    <form method="GET" action="{{ route('admin.submissions.index') }}" class="rounded-lg border border-school-border bg-white p-5">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="student_id" class="block text-xs font-medium text-school-muted">Student</label>
                <select id="student_id" name="student_id" class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    <option value="">All students</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected((string) $filters['student_id'] === (string) $student->id)>{{ $student->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="module_id" class="block text-xs font-medium text-school-muted">Module</label>
                <select id="module_id" name="module_id" class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    <option value="">All modules</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module->id }}" @selected((string) $filters['module_id'] === (string) $module->id)>{{ $module->title }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="block text-xs font-medium text-school-muted">Status</label>
                <select id="status" name="status" class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($filters['status'] === $statusOption->value)>{{ str_replace('_', ' ', ucfirst($statusOption->value)) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="date" class="block text-xs font-medium text-school-muted">Date (WIB)</label>
                <input id="date" name="date" type="date" value="{{ $filters['date'] }}" class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-school-primary-dark">
                    Filter
                </button>
                <a href="{{ route('admin.submissions.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-school-border bg-white px-3.5 py-2 text-sm font-medium text-school-dark transition-colors hover:bg-school-subtle">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <section class="overflow-hidden rounded-lg border border-school-border bg-white">
        <div class="flex items-center justify-between border-b border-school-border px-6 py-4">
            <h2 class="text-sm font-semibold text-school-dark">Submission Ledger</h2>
            <span class="text-xs tabular-nums text-school-muted">{{ $submissions->count() }} shown</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-school-border text-left text-sm">
                <thead class="bg-school-subtle text-[11px] font-semibold uppercase tracking-wider text-school-muted">
                    <tr>
                        <th class="px-6 py-3.5">ID</th>
                        <th class="px-6 py-3.5">Student</th>
                        <th class="px-6 py-3.5">Module</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5 text-right">Backend</th>
                        <th class="px-6 py-3.5 text-right">Frontend</th>
                        <th class="px-6 py-3.5">Submitted (WIB)</th>
                        <th class="px-6 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-school-border">
                    @forelse ($submissions as $submission)
                        @php
                            $statusClass = match ($submission->status) {
                                \App\Enums\SubmissionStatus::Graded => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                \App\Enums\SubmissionStatus::Queued, \App\Enums\SubmissionStatus::Running => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-red-50 text-red-800 border-red-200',
                            };

                            $backendDisplay = $submission->backend_override ?? $submission->backend_score;
                            $frontendDisplay = $submission->frontend_override ?? $submission->frontend_auto_score;
                        @endphp
                        <tr class="transition-colors hover:bg-school-subtle/70">
                            <td class="px-6 py-4 font-mono text-xs text-school-muted">#{{ $submission->id }}</td>
                            <td class="px-6 py-4 font-medium text-school-dark">{{ $submission->student?->name ?? 'Unknown' }}</td>
                            <td class="px-6 py-4 text-school-dark">
                                <span>{{ $submission->module->title }}</span>
                                @if ($submission->is_late)
                                    <span class="ml-1.5 inline-flex items-center rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[11px] font-medium text-amber-800">Late</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center rounded border px-2 py-0.5 text-xs font-medium {{ $statusClass }}">
                                    {{ str_replace('_', ' ', ucfirst($submission->status->value)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right tabular-nums text-school-dark">
                                @if ($backendDisplay !== null)
                                    <span class="font-medium">{{ number_format((float) $backendDisplay, 2) }}</span>
                                @elseif ($submission->backend_path !== null)
                                    <span class="text-xs text-school-muted">Pending</span>
                                @else
                                    <span class="text-school-muted">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right text-school-dark">
                                @if ($frontendDisplay !== null)
                                    <span class="font-medium tabular-nums">{{ number_format((float) $frontendDisplay, 2) }}</span>
                                @elseif ($submission->frontend_path !== null)
                                    <span class="text-xs text-school-muted">Frontend: waiting for coach</span>
                                @else
                                    <span class="text-school-muted">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs tabular-nums text-school-muted">
                                {{ $submission->created_at?->copy()->timezone($displayTimezone)->format('d M Y H:i') }}
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-3">
                                    @if ($submission->backend_path !== null || $submission->frontend_path !== null)
                                        <a href="{{ route('admin.submissions.code', $submission) }}" class="inline-flex min-h-9 items-center font-medium text-school-dark hover:text-school-primary">
                                            Code
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.submissions.show', $submission) }}" class="inline-flex min-h-9 items-center font-medium text-school-primary hover:text-school-primary-dark">
                                        Inspect
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-sm text-school-muted">
                                No submissions match the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endcomponent
