@component('layouts.admin', ['title' => 'Leaderboard'])
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-school-dark">Combined Leaderboard</h1>
            <p class="mt-1 text-sm text-school-muted">
                Admin only. Combines best on-time backend and frontend scores per published module (ties broken by earliest submission).
            </p>
        </div>

        <form method="GET" action="{{ route('admin.leaderboard.index') }}" class="flex items-center gap-2">
            <select name="module_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-school-dark">
                <option value="">Overall (all published modules)</option>
                @foreach ($modules as $module)
                    <option value="{{ $module->id }}" @selected($selectedModule?->id === $module->id)>{{ $module->title }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white hover:bg-school-primary">
                Apply
            </button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-school-surface text-xs uppercase tracking-wide text-school-muted">
                <tr>
                    <th class="px-4 py-3">Rank</th>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Combined Score</th>
                    <th class="px-4 py-3">Backend Avg</th>
                    <th class="px-4 py-3">Frontend Avg</th>
                    <th class="px-4 py-3">Reached At (WIB)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($rankings as $row)
                    <tr>
                        <td class="px-4 py-3 font-bold tabular-nums text-school-dark">#{{ $row['rank'] }}</td>
                        <td class="px-4 py-3 font-medium text-school-dark">{{ $row['student']->name }}</td>
                        <td class="px-4 py-3 font-semibold tabular-nums text-school-dark">{{ number_format($row['score'], 2) }}</td>
                        <td class="px-4 py-3 tabular-nums text-school-muted">{{ number_format($row['backend_avg'], 2) }}</td>
                        <td class="px-4 py-3 tabular-nums text-school-muted">{{ number_format($row['frontend_avg'], 2) }}</td>
                        <td class="px-4 py-3 text-school-muted">
                            {{ $row['reached_at']?->copy()->timezone($displayTimezone)->format('d M Y H:i') ?? '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-school-muted">No active students yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endcomponent
