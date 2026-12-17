@component('layouts.admin', ['title' => 'Student Progress'])
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-school-border pb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-school-muted">Individual Diagnostics</p>
            <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-school-dark sm:text-3xl">Student Progress</h1>
            <p class="mt-1 text-sm text-school-muted">Track scores over time, missed deadlines, attempt count, improvement delta, and most-failed checks.</p>
        </div>

        <form method="GET" action="{{ route('admin.progress.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="progress_student_id" class="block text-xs font-medium text-school-muted">Student</label>
                <select id="progress_student_id" name="student_id" class="mt-1.5 min-h-11 rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected($selectedStudent?->id === $student->id)>{{ $student->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-school-primary">
                View
            </button>
        </form>
    </div>

    @if ($progress !== null)
        <section class="grid divide-y divide-school-border rounded-lg border border-school-border bg-white sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            <div class="p-6">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-school-muted">Overall Average</p>
                <p class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-school-dark">{{ number_format($progress['overall_average'], 2) }}</p>
                <p class="mt-1 text-xs text-school-muted">Across published modules</p>
            </div>
            <div class="p-6">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-school-muted">Missed Modules</p>
                <p class="mt-2 text-3xl font-semibold tabular-nums tracking-tight {{ $progress['missed_modules_count'] > 0 ? 'text-school-primary' : 'text-school-dark' }}">{{ $progress['missed_modules_count'] }}</p>
                <p class="mt-1 text-xs text-school-muted">Closed without an on-time submission</p>
            </div>
            <div class="p-6">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-school-muted">Most-Failed Topics</p>
                <p class="mt-2 text-3xl font-semibold tabular-nums tracking-tight text-school-dark">{{ count($progress['most_failed_items']) }}</p>
                <p class="mt-1 text-xs text-school-muted">Distinct checks requiring review</p>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-12">
            <section class="overflow-hidden rounded-lg border border-school-border bg-white lg:col-span-8">
                <div class="flex items-center justify-between border-b border-school-border px-6 py-4">
                    <h2 class="text-sm font-semibold text-school-dark">Module Breakdown</h2>
                    <span class="text-xs text-school-muted">{{ $selectedStudent?->name }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-school-border text-left text-sm">
                        <thead class="bg-school-subtle text-[11px] font-semibold uppercase tracking-wider text-school-muted">
                            <tr>
                                <th class="px-5 py-3.5">Module</th>
                                <th class="px-5 py-3.5 text-right">Attempts</th>
                                <th class="px-5 py-3.5 text-right">First</th>
                                <th class="px-5 py-3.5 text-right">Best BE</th>
                                <th class="px-5 py-3.5 text-right">Best FE</th>
                                <th class="px-5 py-3.5 text-right">Combined</th>
                                <th class="px-5 py-3.5 text-right">Delta</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-school-border">
                            @forelse ($progress['modules'] as $row)
                                <tr class="transition-colors hover:bg-school-subtle/70">
                                    <td class="px-5 py-3.5 font-medium text-school-dark">
                                        <span>{{ $row['module']->title }}</span>
                                        @if ($row['missed'])
                                            <span class="ml-1.5 inline-flex items-center rounded border border-red-200 bg-red-50 px-1.5 py-0.5 text-[11px] font-medium text-red-800">Missed</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right tabular-nums text-school-muted">{{ $row['attempts'] }}</td>
                                    <td class="px-5 py-3.5 text-right tabular-nums text-school-muted">{{ $row['first_score'] !== null ? number_format($row['first_score'], 2) : '-' }}</td>
                                    <td class="px-5 py-3.5 text-right tabular-nums text-school-dark">{{ $row['best_backend'] !== null ? number_format($row['best_backend'], 2) : '-' }}</td>
                                    <td class="px-5 py-3.5 text-right tabular-nums text-school-dark">{{ $row['best_frontend'] !== null ? number_format($row['best_frontend'], 2) : '-' }}</td>
                                    <td class="px-5 py-3.5 text-right font-semibold tabular-nums text-school-dark">{{ number_format($row['best_score'], 2) }}</td>
                                    <td class="px-5 py-3.5 text-right font-medium tabular-nums {{ $row['improvement'] > 0 ? 'text-emerald-700' : 'text-school-muted' }}">
                                        {{ $row['improvement'] > 0 ? '+' : '' }}{{ number_format($row['improvement'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-sm text-school-muted">No published modules yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-lg border border-school-border bg-white lg:col-span-4">
                <div class="border-b border-school-border px-6 py-4">
                    <h2 class="text-sm font-semibold text-school-dark">Most-Failed Items</h2>
                </div>
                <div class="p-6">
                    @if ($progress['most_failed_items'] === [])
                        <p class="text-sm text-school-muted">No failed items recorded yet.</p>
                    @else
                        <ul class="divide-y divide-school-border text-sm">
                            @foreach ($progress['most_failed_items'] as $item)
                                <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="font-medium text-school-dark">
                                            <span class="font-mono text-xs font-semibold text-school-primary">[{{ $item['code'] }}]</span>
                                            {{ $item['name'] }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-school-muted">{{ $item['module_title'] }}</p>
                                    </div>
                                    <span class="shrink-0 rounded border border-red-200 bg-red-50 px-2 py-0.5 text-xs font-medium tabular-nums text-red-800">
                                        {{ $item['fail_count'] }} failed
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        </div>
    @else
        <div class="rounded-lg border border-school-border bg-white p-8 text-center text-sm text-school-muted">
            No students available yet.
        </div>
    @endif
@endcomponent
