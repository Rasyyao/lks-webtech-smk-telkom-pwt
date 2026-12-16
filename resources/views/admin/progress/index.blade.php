@component('layouts.admin', ['title' => 'Student Progress'])
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-school-dark">Student Progress</h1>
            <p class="mt-1 text-sm text-school-muted">Scores over time, missed modules, attempts, improvement, and weakest topics.</p>
        </div>

        <form method="GET" action="{{ route('admin.progress.index') }}" class="flex items-center gap-2">
            <select name="student_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-school-dark">
                @foreach ($students as $student)
                    <option value="{{ $student->id }}" @selected($selectedStudent?->id === $student->id)>{{ $student->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white hover:bg-school-primary">
                View
            </button>
        </form>
    </div>

    @if ($progress !== null)
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-school-muted">Overall Average</p>
                <p class="mt-2 text-3xl font-bold tabular-nums text-school-dark">{{ number_format($progress['overall_average'], 2) }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-school-muted">Missed Modules</p>
                <p class="mt-2 text-3xl font-bold tabular-nums text-school-dark">{{ $progress['missed_modules_count'] }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-school-muted">Most-Failed Topics</p>
                <p class="mt-2 text-3xl font-bold tabular-nums text-school-dark">{{ count($progress['most_failed_items']) }}</p>
            </div>
        </div>

        <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-semibold text-school-dark">Module Breakdown</h2>
            </div>
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-school-surface text-xs uppercase tracking-wide text-school-muted">
                    <tr>
                        <th class="px-4 py-3">Module</th>
                        <th class="px-4 py-3">Attempts</th>
                        <th class="px-4 py-3">First Score</th>
                        <th class="px-4 py-3">Best Backend</th>
                        <th class="px-4 py-3">Best Frontend</th>
                        <th class="px-4 py-3">Best Combined</th>
                        <th class="px-4 py-3">Improvement</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($progress['modules'] as $row)
                        <tr>
                            <td class="px-4 py-3 font-medium text-school-dark">
                                {{ $row['module']->title }}
                                @if ($row['missed'])
                                    <span class="ml-1 rounded bg-red-100 px-1.5 py-0.5 text-xs text-red-800">Missed</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 tabular-nums text-school-muted">{{ $row['attempts'] }}</td>
                            <td class="px-4 py-3 tabular-nums text-school-muted">{{ $row['first_score'] !== null ? number_format($row['first_score'], 2) : '—' }}</td>
                            <td class="px-4 py-3 tabular-nums text-school-dark">{{ $row['best_backend'] !== null ? number_format($row['best_backend'], 2) : '—' }}</td>
                            <td class="px-4 py-3 tabular-nums text-school-dark">{{ $row['best_frontend'] !== null ? number_format($row['best_frontend'], 2) : '—' }}</td>
                            <td class="px-4 py-3 font-semibold tabular-nums text-school-dark">{{ number_format($row['best_score'], 2) }}</td>
                            <td class="px-4 py-3 tabular-nums {{ $row['improvement'] > 0 ? 'text-emerald-700' : 'text-school-muted' }}">
                                {{ $row['improvement'] > 0 ? '+' : '' }}{{ number_format($row['improvement'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-school-muted">No published modules yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-school-dark">Most-Failed Items</h2>
            @if ($progress['most_failed_items'] === [])
                <p class="mt-2 text-sm text-school-muted">No failed items recorded yet.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-200 text-sm">
                    @foreach ($progress['most_failed_items'] as $item)
                        <li class="flex items-center justify-between py-2">
                            <span>
                                <span class="font-mono text-xs font-semibold text-school-primary">[{{ $item['code'] }}]</span>
                                <span class="font-medium text-school-dark">{{ $item['name'] }}</span>
                                <span class="text-xs text-school-muted">({{ $item['module_title'] }})</span>
                            </span>
                            <span class="rounded bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-800">
                                {{ $item['fail_count'] }} failed
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @else
        <p class="text-sm text-school-muted">No students available yet.</p>
    @endif
@endcomponent
