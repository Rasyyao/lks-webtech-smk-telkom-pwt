@component('layouts.admin', ['title' => 'Submissions'])
    <div>
        <h1 class="text-2xl font-bold text-school-dark">Submissions</h1>
        <p class="mt-1 text-sm text-school-muted">Filter and review student submissions across modules.</p>
    </div>

    <form method="GET" action="{{ route('admin.submissions.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-5">
        <div>
            <label for="student_id" class="block text-xs font-medium text-school-muted">Student</label>
            <select id="student_id" name="student_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm text-school-dark">
                <option value="">All students</option>
                @foreach ($students as $student)
                    <option value="{{ $student->id }}" @selected((string) $filters['student_id'] === (string) $student->id)>{{ $student->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="module_id" class="block text-xs font-medium text-school-muted">Module</label>
            <select id="module_id" name="module_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm text-school-dark">
                <option value="">All modules</option>
                @foreach ($modules as $module)
                    <option value="{{ $module->id }}" @selected((string) $filters['module_id'] === (string) $module->id)>{{ $module->title }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="status" class="block text-xs font-medium text-school-muted">Status</label>
            <select id="status" name="status" class="mt-1 block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm text-school-dark">
                <option value="">All statuses</option>
                @foreach ($statuses as $statusOption)
                    <option value="{{ $statusOption->value }}" @selected($filters['status'] === $statusOption->value)>{{ str_replace('_', ' ', ucfirst($statusOption->value)) }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="date" class="block text-xs font-medium text-school-muted">Date (WIB)</label>
            <input id="date" name="date" type="date" value="{{ $filters['date'] }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm text-school-dark">
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark">
                Filter
            </button>
            <a href="{{ route('admin.submissions.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark hover:bg-school-surface">
                Reset
            </a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-school-surface text-xs uppercase tracking-wide text-school-muted">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3">Student</th>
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
                        <td class="px-4 py-3 font-medium text-school-dark">{{ $submission->student?->name ?? 'Unknown' }}</td>
                        <td class="px-4 py-3 text-school-dark">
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
                            <a href="{{ route('admin.submissions.show', $submission) }}" class="font-medium text-school-primary hover:text-school-primary-dark">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-6 text-center text-school-muted">No submissions match the selected filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endcomponent
