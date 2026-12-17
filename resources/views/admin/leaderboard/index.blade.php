@component('layouts.admin', ['title' => 'Leaderboard'])
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-school-border pb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-school-muted">Coach Standings</p>
            <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-school-dark sm:text-3xl">Combined Leaderboard</h1>
            <p class="mt-1 text-sm text-school-muted">
                Admin only. Combines best on-time backend and frontend scores per published module; ties break by earliest qualifying submission.
            </p>
        </div>

        <form method="GET" action="{{ route('admin.leaderboard.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="leaderboard_module_id" class="block text-xs font-medium text-school-muted">Scope</label>
                <select id="leaderboard_module_id" name="module_id" class="mt-1.5 min-h-11 rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    <option value="">Overall (all published modules)</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module->id }}" @selected($selectedModule?->id === $module->id)>{{ $module->title }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-school-primary">
                Apply
            </button>
        </form>
    </div>

    <section class="overflow-hidden rounded-lg border border-school-border bg-white">
        <div class="flex items-center justify-between border-b border-school-border px-6 py-4">
            <h2 class="text-sm font-semibold text-school-dark">
                {{ $selectedModule ? $selectedModule->title : 'Overall Published Modules' }}
            </h2>
            <span class="text-xs tabular-nums text-school-muted">{{ count($rankings) }} ranked</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-school-border text-left text-sm">
                <thead class="bg-school-subtle text-[11px] font-semibold uppercase tracking-wider text-school-muted">
                    <tr>
                        <th class="px-6 py-3.5">Rank</th>
                        <th class="px-6 py-3.5">Student</th>
                        <th class="px-6 py-3.5 text-right">Combined Score</th>
                        <th class="px-6 py-3.5 text-right">Backend Avg</th>
                        <th class="px-6 py-3.5 text-right">Frontend Avg</th>
                        <th class="px-6 py-3.5">Reached At (WIB)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-school-border">
                    @forelse ($rankings as $row)
                        <tr class="transition-colors hover:bg-school-subtle/70">
                            <td class="px-6 py-4">
                                <span class="inline-flex min-w-8 items-center justify-center rounded border {{ $row['rank'] === 1 ? 'border-school-primary/30 bg-school-primary/10 text-school-primary' : 'border-school-border bg-school-subtle text-school-dark' }} px-2 py-0.5 text-xs font-semibold tabular-nums">
                                    #{{ $row['rank'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 font-medium text-school-dark">{{ $row['student']->name }}</td>
                            <td class="px-6 py-4 text-right font-semibold tabular-nums text-school-dark">{{ number_format($row['score'], 2) }}</td>
                            <td class="px-6 py-4 text-right tabular-nums text-school-muted">{{ number_format($row['backend_avg'], 2) }}</td>
                            <td class="px-6 py-4 text-right tabular-nums text-school-muted">{{ number_format($row['frontend_avg'], 2) }}</td>
                            <td class="px-6 py-4 text-xs tabular-nums text-school-muted">
                                {{ $row['reached_at']?->copy()->timezone($displayTimezone)->format('d M Y H:i') ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-school-muted">No active students yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endcomponent
