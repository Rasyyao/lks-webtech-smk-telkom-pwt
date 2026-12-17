@component('layouts.admin', ['title' => 'Reports'])
    <div class="border-b border-school-border pb-6">
        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-school-muted">Exports</p>
        <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-school-dark sm:text-3xl">Reports</h1>
        <p class="mt-1 text-sm text-school-muted">Export one-student or all-students progress reports as CSV or PDF. Rankings appear only in all-students exports.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <form method="GET" action="{{ route('admin.reports.csv') }}" class="space-y-5 rounded-lg border border-school-border bg-white p-6 lg:col-span-8">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="student_id" class="block text-xs font-medium text-school-muted">Student scope</label>
                    <select id="student_id" name="student_id" class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                        <option value="">All students (includes ranking)</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}">{{ $student->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="module_id" class="block text-xs font-medium text-school-muted">Module scope</label>
                    <select id="module_id" name="module_id" class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                        <option value="">All published modules</option>
                        @foreach ($modules as $module)
                            <option value="{{ $module->id }}">{{ $module->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="from" class="block text-xs font-medium text-school-muted">From date (WIB)</label>
                    <input id="from" name="from" type="date" class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                </div>

                <div>
                    <label for="to" class="block text-xs font-medium text-school-muted">To date (WIB)</label>
                    <input id="to" name="to" type="date" class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                </div>
            </div>

            <div>
                <label for="coach_note" class="block text-xs font-medium text-school-muted">Coach note (included in PDF)</label>
                <textarea id="coach_note" name="coach_note" rows="3" placeholder="Optional training summary or next-session focus." class="mt-1.5 block w-full rounded-lg border border-school-border bg-white px-3 py-2.5 text-sm text-school-dark"></textarea>
            </div>

            <div class="flex flex-wrap gap-3 border-t border-school-border pt-5">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-school-dark px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-school-primary">
                    Download CSV
                </button>
                <button type="submit" formaction="{{ route('admin.reports.pdf') }}" class="inline-flex min-h-11 items-center rounded-lg bg-school-primary px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-school-primary-dark">
                    Download PDF
                </button>
            </div>
        </form>

        <aside class="rounded-lg border border-school-border bg-white p-6 lg:col-span-4">
            <h2 class="text-sm font-semibold text-school-dark">Export Rules</h2>
            <dl class="mt-4 space-y-4 text-xs leading-relaxed">
                <div class="border-b border-school-border pb-4">
                    <dt class="font-semibold text-school-dark">Single-student export</dt>
                    <dd class="mt-1 text-school-muted">Safe to share with a student or parent. Omits peer scores and combined rankings.</dd>
                </div>
                <div class="border-b border-school-border pb-4">
                    <dt class="font-semibold text-school-dark">All-students export</dt>
                    <dd class="mt-1 text-school-muted">Coach-only overview including combined leaderboard positions and per-module averages.</dd>
                </div>
                <div>
                    <dt class="font-semibold text-school-dark">Timezone</dt>
                    <dd class="mt-1 text-school-muted">Date filters and exported timestamps use Asia/Jakarta (WIB).</dd>
                </div>
            </dl>
        </aside>
    </div>
@endcomponent
