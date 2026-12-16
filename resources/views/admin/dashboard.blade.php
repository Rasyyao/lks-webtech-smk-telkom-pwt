@component('layouts.admin', ['title' => 'Dashboard'])
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-school-dark">Coach Dashboard</h1>
            <p class="mt-1 text-sm text-school-muted">{{ $setting->event_name }} training overview</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a
                href="{{ route('admin.students.create') }}"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-surface"
            >
                Add student
            </a>
            <a
                href="{{ route('admin.modules.create') }}"
                class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark"
            >
                New module
            </a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-school-muted">Active Students</p>
            <p class="mt-2 text-3xl font-bold text-school-dark">{{ $activeStudentsCount }}</p>
            <p class="mt-1 text-xs text-school-muted">{{ $totalStudentsCount }} total</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-school-muted">Published Modules</p>
            <p class="mt-2 text-3xl font-bold text-school-dark">{{ $publishedModulesCount }}</p>
            <p class="mt-1 text-xs text-school-muted">{{ $totalModulesCount }} total</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-school-muted">Student Submissions</p>
            <p class="mt-2 text-3xl font-bold text-school-dark">{{ $submissionsCount }}</p>
            <p class="mt-1 text-xs text-school-muted">Excludes module checks</p>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-school-muted">Event Schedule</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-2">
                    <dt class="text-school-muted">Event date</dt>
                    <dd class="font-medium text-school-dark">{{ $eventAtFormatted }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-school-muted">Final deadline</dt>
                    <dd class="font-medium text-school-dark">{{ $finalDeadlineFormatted ?? 'Not set yet' }}</dd>
                </div>
            </dl>
            <a href="{{ route('admin.event-settings.edit') }}" class="mt-4 inline-block text-sm font-medium text-school-primary hover:text-school-primary-dark">
                Edit event settings
            </a>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-school-muted">Ongoing Module</h2>
            @if ($ongoingModule !== null)
                <p class="mt-3 text-base font-semibold text-school-dark">{{ $ongoingModule->title }}</p>
                <a href="{{ route('admin.modules.edit', $ongoingModule) }}" class="mt-3 inline-block text-sm font-medium text-school-primary hover:text-school-primary-dark">
                    Manage module
                </a>
            @else
                <p class="mt-3 text-sm text-school-muted">No module is currently open.</p>
            @endif
        </section>
    </div>

    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wide text-school-muted">Grader Queue Worker</h2>
                <p class="mt-1 text-xs text-school-muted">Last seen: {{ $workerLastSeenFormatted }}</p>
            </div>
            <div class="flex items-center gap-4">
                <span class="text-sm text-school-muted">
                    Waiting: <strong class="tabular-nums text-school-dark">{{ $workerStatus['waiting_count'] }}</strong>
                </span>
                @if ($workerStatus['online'])
                    <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                        Online
                    </span>
                @else
                    <span class="inline-flex rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">
                        Offline
                    </span>
                @endif
            </div>
        </div>
    </section>
@endcomponent
