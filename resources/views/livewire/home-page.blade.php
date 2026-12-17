@php
    $eventDays = intdiv($eventRemainingSeconds, 86400);
    $eventHours = intdiv($eventRemainingSeconds % 86400, 3600);
    $eventMinutes = intdiv($eventRemainingSeconds % 3600, 60);
    $eventSeconds = $eventRemainingSeconds % 60;

    $moduleHours = $moduleRemainingSeconds !== null ? intdiv($moduleRemainingSeconds, 3600) : 0;
    $moduleMinutes = $moduleRemainingSeconds !== null ? intdiv($moduleRemainingSeconds % 3600, 60) : 0;
    $moduleSeconds = $moduleRemainingSeconds !== null ? $moduleRemainingSeconds % 60 : 0;

    $todayProgressPercent = $totalParticipantsCount > 0
        ? (int) round(($submittedTodayCount / $totalParticipantsCount) * 100)
        : 0;
@endphp

<div class="space-y-8">
    @if (filled($announcement))
        <section aria-label="Coach announcement" class="rounded-xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-950">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-900">Coach Announcement</p>
            <p class="mt-1.5 whitespace-pre-line leading-relaxed">{{ $announcement }}</p>
        </section>
    @endif

    {{-- Competition Countdown Masthead --}}
    <section
        aria-label="Event countdown"
        class="lks-hero-surface overflow-hidden rounded-2xl border border-white/10 text-white shadow-sm"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-6 py-3.5 sm:px-8 lg:px-10">
            <div class="flex items-center gap-2.5 text-xs font-medium text-stone-300">
                <span class="h-2 w-2 rounded-full bg-school-primary" aria-hidden="true"></span>
                <span>SMK Telkom Purwokerto</span>
                <span class="text-white/30" aria-hidden="true">&middot;</span>
                <span>LKS Web Technology Training</span>
            </div>
            <span class="rounded-full border border-white/15 bg-white/5 px-3 py-1 text-[11px] font-medium text-stone-200">
                Server Time: Asia/Jakarta (WIB)
            </span>
        </div>

        <div class="grid gap-8 p-6 sm:p-8 lg:grid-cols-12 lg:items-center lg:p-10">
            <div class="lg:col-span-5">
                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-stone-300">
                    Competition Target
                </p>
                <h1 class="mt-2.5 text-[clamp(1.85rem,3.4vw,2.75rem)] font-bold leading-[1.1] tracking-tight text-white">
                    {{ $eventName }}
                </h1>

                @if ($eventAtFormatted !== null)
                    <p class="mt-3 text-sm text-stone-300">
                        Event opens:
                        <span class="font-semibold text-white">{{ $eventAtFormatted }}</span>
                    </p>
                @endif

                @if ($finalDeadlineFormatted !== null)
                    <div class="mt-4 inline-flex flex-wrap items-center gap-2 rounded-lg border border-white/15 bg-white/[0.06] px-3.5 py-2 text-xs text-stone-200">
                        <span class="font-medium text-stone-300">Final deadline:</span>
                        <span class="font-semibold text-white">{{ $finalDeadlineFormatted }}</span>
                    </div>
                @endif
            </div>

            <div
                class="lg:col-span-7"
                wire:ignore
                data-countdown="event"
                data-remaining-seconds="{{ $eventRemainingSeconds }}"
                data-started-label="{{ $eventName }} has started"
            >
                @if ($eventRemainingSeconds <= 0)
                    <div class="rounded-xl border border-white/15 bg-white/[0.06] p-6 sm:p-8">
                        <p class="text-2xl font-bold tracking-tight text-white sm:text-3xl" data-countdown-started>
                            {{ $eventName }} has started
                        </p>
                        <p class="mt-2 text-sm text-stone-300">Competition window is active. Good luck to the SMK Telkom Purwokerto team.</p>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 sm:gap-4" data-countdown-grid>
                        <div class="rounded-xl border border-white/15 bg-white/[0.06] p-4 sm:p-5">
                            <div class="text-[clamp(2rem,4.5vw,3.5rem)] font-bold leading-none tracking-tight tabular-nums text-white" data-unit="days">
                                {{ $eventDays }}
                            </div>
                            <div class="mt-2.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-300">Days</div>
                        </div>
                        <div class="rounded-xl border border-white/15 bg-white/[0.06] p-4 sm:p-5">
                            <div class="text-[clamp(2rem,4.5vw,3.5rem)] font-bold leading-none tracking-tight tabular-nums text-white" data-unit="hours">
                                {{ str_pad((string) $eventHours, 2, '0', STR_PAD_LEFT) }}
                            </div>
                            <div class="mt-2.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-300">Hours</div>
                        </div>
                        <div class="rounded-xl border border-white/15 bg-white/[0.06] p-4 sm:p-5">
                            <div class="text-[clamp(2rem,4.5vw,3.5rem)] font-bold leading-none tracking-tight tabular-nums text-white" data-unit="minutes">
                                {{ str_pad((string) $eventMinutes, 2, '0', STR_PAD_LEFT) }}
                            </div>
                            <div class="mt-2.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-300">Minutes</div>
                        </div>
                        <div class="rounded-xl border border-school-primary/60 bg-school-primary/20 p-4 sm:p-5">
                            <div class="text-[clamp(2rem,4.5vw,3.5rem)] font-bold leading-none tracking-tight tabular-nums text-white" data-unit="seconds">
                                {{ str_pad((string) $eventSeconds, 2, '0', STR_PAD_LEFT) }}
                            </div>
                            <div class="mt-2.5 text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-200">Seconds</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="grid divide-y divide-white/10 border-t border-white/10 bg-white/[0.03] text-xs sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            <div class="flex items-center justify-between gap-3 px-6 py-3.5 sm:px-8 lg:px-10">
                <span class="text-stone-300">Active module</span>
                <span class="font-semibold text-white">
                    {{ $ongoingModule !== null ? $ongoingModule->title : 'None open right now' }}
                </span>
            </div>
            <div class="flex items-center justify-between gap-3 px-6 py-3.5 sm:px-8">
                <span class="whitespace-nowrap text-stone-300">Submitted today ({{ $todayDateFormatted }})</span>
                <span class="whitespace-nowrap font-semibold tabular-nums text-white">
                    {{ $submittedTodayCount }} / {{ $totalParticipantsCount }} participants
                </span>
            </div>
            <div class="flex items-center justify-between gap-3 px-6 py-3.5 sm:px-8 lg:px-10">
                <span class="text-stone-300">Student portal</span>
                <a href="{{ route('student.dashboard') }}" class="whitespace-nowrap font-semibold text-white underline underline-offset-4 hover:text-stone-200">
                    Open personal dashboard &rarr;
                </a>
            </div>
        </div>
    </section>

    {{-- Side-by-Side Workspace: Participants Today + Ongoing Module (+ Submission when open) --}}
    <div class="grid gap-6 xl:grid-cols-12 {{ $ongoingModule === null ? 'xl:items-stretch' : 'xl:items-start' }}">
        {{-- Daily Participant Submission Status (Names + Submitted/Not Submitted Today Only, No Scores or Rankings) --}}
        <section
            aria-label="Today's participant submission status"
            class="flex flex-col overflow-hidden rounded-xl border border-school-border bg-white {{ $ongoingModule !== null ? 'xl:col-span-3 xl:order-3' : 'xl:col-span-7' }}"
        >
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-school-border px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-school-dark">Participants Today</h2>
                    <p class="mt-0.5 text-xs text-school-muted">
                        Daily check-in for {{ $todayDateFormatted }} (WIB). Scores stay private.
                    </p>
                </div>

                <div class="flex items-center gap-2.5">
                    <span class="text-xs font-semibold tabular-nums text-school-dark">
                        {{ $submittedTodayCount }} of {{ $totalParticipantsCount }} submitted
                    </span>
                    <div class="h-2 w-20 overflow-hidden rounded-full bg-school-surface ring-1 ring-inset ring-school-border" aria-hidden="true">
                        <div class="h-full rounded-full bg-emerald-600 transition-all" style="width: {{ $todayProgressPercent }}%"></div>
                    </div>
                </div>
            </div>

            @if ($participants->isEmpty())
                <div class="flex flex-1 items-center justify-center px-6 py-8 text-center text-sm text-school-muted">
                    No active participants registered yet.
                </div>
            @else
                <div class="grid flex-1 gap-3 p-5 {{ $ongoingModule !== null ? 'sm:grid-cols-2 xl:grid-cols-1' : 'sm:grid-cols-2 lg:grid-cols-3' }}">
                    @foreach ($participants as $participant)
                        <div class="flex items-center justify-between gap-3 rounded-lg border border-school-border bg-school-subtle px-4 py-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $participant['submitted_today'] ? 'bg-emerald-100 text-emerald-900' : 'bg-white text-school-dark ring-1 ring-inset ring-school-border' }}">
                                    {{ $participant['initials'] }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-school-dark">{{ $participant['name'] }}</p>
                                    <p class="mt-0.5 text-xs text-school-muted">
                                        @if ($participant['submitted_today'])
                                            Submitted at {{ $participant['submitted_at_wib'] }}
                                        @else
                                            Waiting for today's upload
                                        @endif
                                    </p>
                                </div>
                            </div>

                            @if ($participant['submitted_today'])
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-900">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                    Submitted
                                </span>
                            @else
                                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-school-border bg-white px-2.5 py-1 text-xs font-medium text-school-muted">
                                    <span class="h-1.5 w-1.5 rounded-full bg-school-border" aria-hidden="true"></span>
                                    Not yet
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Ongoing Module Panel --}}
        <section class="flex flex-col rounded-xl border border-school-border bg-white p-6 {{ $ongoingModule !== null ? 'xl:col-span-5 xl:order-1' : 'xl:col-span-5' }}">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-school-border pb-4">
                <div>
                    <div class="flex items-center gap-2">
                        @if ($ongoingModule !== null)
                            <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                        @endif
                        <p class="text-xs font-semibold uppercase tracking-wider text-school-muted">Ongoing Module</p>
                    </div>
                    @if ($ongoingModule !== null)
                        <h2 class="mt-1.5 text-xl font-bold tracking-tight text-school-dark sm:text-2xl">
                            {{ $ongoingModule->title }}
                        </h2>
                    @endif
                </div>

                @if ($ongoingModule !== null && $moduleRemainingSeconds !== null)
                    <div class="rounded-lg border border-school-border bg-school-subtle px-4 py-2.5 text-right" wire:ignore>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-school-muted">Closes in</p>
                        <p
                            class="mt-0.5 text-lg font-bold tracking-tight tabular-nums text-school-primary"
                            data-countdown="module"
                            data-remaining-seconds="{{ $moduleRemainingSeconds }}"
                        >
                            {{ str_pad((string) $moduleHours, 2, '0', STR_PAD_LEFT) }}:{{ str_pad((string) $moduleMinutes, 2, '0', STR_PAD_LEFT) }}:{{ str_pad((string) $moduleSeconds, 2, '0', STR_PAD_LEFT) }}
                        </p>
                        <p class="mt-0.5 text-xs text-school-muted">{{ $moduleClosesAtFormatted }}</p>
                    </div>
                @endif
            </div>

            @if ($ongoingModule !== null)
                @if (filled($ongoingModule->description))
                    <p class="mt-4 text-sm leading-relaxed text-school-muted">
                        {{ $ongoingModule->description }}
                    </p>
                @endif

                <div class="mt-5">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-school-muted">Module Materials</h3>

                    @if ($soalFiles->isEmpty() && $otherPublicFiles->isEmpty())
                        <p class="mt-3 text-sm text-school-muted">No downloadable files attached yet.</p>
                    @else
                        <ul class="mt-3 divide-y divide-school-border rounded-lg border border-school-border">
                            @foreach ($soalFiles as $file)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                                    <div class="min-w-0">
                                        <span class="inline-flex rounded bg-school-primary/10 px-2 py-0.5 text-xs font-semibold text-school-primary">{{ $file->type->label() }}</span>
                                        <span class="ml-2 text-sm font-medium text-school-dark">{{ $file->original_name }}</span>
                                    </div>
                                    <a
                                        href="{{ route('modules.files.download', ['module' => $ongoingModule, 'file' => $file]) }}"
                                        class="inline-flex min-h-11 items-center rounded-md bg-school-primary px-4 py-2 text-xs font-semibold text-white hover:bg-school-primary-dark"
                                    >
                                        Read soal
                                    </a>
                                </li>
                            @endforeach

                            @foreach ($otherPublicFiles as $file)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                                    <div class="min-w-0">
                                        <span class="inline-flex rounded bg-school-surface px-2 py-0.5 text-xs font-medium text-school-muted">
                                            {{ $file->type->label() }}
                                        </span>
                                        <span class="ml-2 text-sm font-medium text-school-dark">{{ $file->original_name }}</span>
                                    </div>
                                    <a
                                        href="{{ route('modules.files.download', ['module' => $ongoingModule, 'file' => $file]) }}"
                                        class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-4 py-2 text-xs font-semibold text-school-dark hover:bg-school-subtle"
                                    >
                                        {{ $file->type === \App\Enums\ModuleFileType::PublicCollection ? 'Import Postman JSON' : 'Download' }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @elseif ($nextOpensAtFormatted !== null)
                <div class="mt-4 flex flex-1 flex-wrap items-center justify-between gap-4 rounded-lg border border-school-border bg-school-subtle p-5">
                    <div>
                        <p class="text-sm font-semibold text-school-dark">No module is open right now.</p>
                        <p class="mt-1 text-sm text-school-muted">
                            Next module opens on <span class="font-semibold text-school-dark">{{ $nextOpensAtFormatted }}</span>.
                        </p>
                    </div>
                    <a
                        href="{{ route('student.dashboard') }}"
                        class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-surface"
                    >
                        Review past submissions
                    </a>
                </div>
            @else
                <div class="mt-4 flex flex-1 flex-col justify-center rounded-lg border border-school-border bg-school-subtle p-5">
                    <p class="text-sm font-semibold text-school-dark">No module is currently scheduled.</p>
                    <p class="mt-1 text-sm text-school-muted">Check back when your coach publishes the next practice session.</p>
                </div>
            @endif
        </section>

        {{-- Submission Panel (side-by-side when a module is open) --}}
        @if ($ongoingModule !== null)
            @php
                $activeStudent = app(\App\Services\Students\StudentSessionService::class)->current(request());
                $hasActiveSubmission = $activeStudent !== null
                    && app(\App\Services\Submissions\SubmissionService::class)->hasActiveSubmission($activeStudent);
            @endphp

            <section class="rounded-xl border border-school-border bg-white p-6 xl:col-span-4 xl:order-2">
                <p class="text-xs font-semibold uppercase tracking-wider text-school-muted">Submission</p>
                <h2 class="mt-1.5 text-xl font-bold tracking-tight text-school-dark">Upload your work</h2>

                @if ($activeStudent === null)
                    <p class="mt-3 text-sm leading-relaxed text-school-muted">
                        Enter your 8-character personal access code to upload your backend or frontend ZIP archive (up to 50 MB each).
                    </p>
                    <a
                        href="{{ route('student.access') }}"
                        class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-md bg-school-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-school-primary-dark"
                    >
                        Enter access code to submit
                    </a>
                @elseif ($hasActiveSubmission)
                    <div role="status" class="mt-4 rounded-md border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                        <p class="font-semibold">Grading in progress</p>
                        <p class="mt-1 text-xs leading-relaxed text-amber-900">
                            You already have a queued or running submission. Wait for it to finish before uploading another attempt.
                        </p>
                        <a href="{{ route('student.dashboard') }}" class="mt-3 inline-flex min-h-10 items-center text-xs font-semibold text-amber-950 underline underline-offset-2">
                            Open dashboard
                        </a>
                    </div>
                @else
                    <p class="mt-2 text-xs text-school-muted">
                        Submitting as <span class="font-semibold text-school-dark">{{ $activeStudent->name }}</span>. Grading starts automatically.
                    </p>

                    <form
                        method="POST"
                        action="{{ route('modules.submissions.store', $ongoingModule) }}"
                        enctype="multipart/form-data"
                        class="mt-5 space-y-5"
                    >
                        @csrf

                        <div>
                            <label for="backend_zip" class="block text-sm font-medium text-school-dark">
                                Backend ZIP
                            </label>
                            <p class="mt-0.5 text-xs text-school-muted">
                                Root composer.json, composer.lock, artisan (no vendor/ or .env, max 50 MB)
                            </p>
                            <input
                                id="backend_zip"
                                name="backend_zip"
                                type="file"
                                accept=".zip,application/zip"
                                class="mt-2 block w-full rounded-md border border-dashed border-school-border bg-school-subtle px-3 py-2.5 text-sm text-school-dark file:mr-3 file:rounded file:border-0 file:bg-school-dark file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                            >
                            @error('backend_zip')
                                <p class="mt-1.5 text-xs font-medium text-school-primary">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="frontend_zip" class="block text-sm font-medium text-school-dark">
                                Frontend ZIP
                            </label>
                            <p class="mt-0.5 text-xs text-school-muted">
                                Root package.json, package-lock.json (no node_modules/ or dist/, max 50 MB)
                            </p>
                            <input
                                id="frontend_zip"
                                name="frontend_zip"
                                type="file"
                                accept=".zip,application/zip"
                                class="mt-2 block w-full rounded-md border border-dashed border-school-border bg-school-subtle px-3 py-2.5 text-sm text-school-dark file:mr-3 file:rounded file:border-0 file:bg-school-dark file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                            >
                            @error('frontend_zip')
                                <p class="mt-1.5 text-xs font-medium text-school-primary">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-school-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-school-primary-dark"
                        >
                            Submit for grading
                        </button>
                    </form>
                @endif
            </section>
        @endif
    </div>

    {{-- Interactive Training Timeline & Monthly Calendar --}}
    <section id="training-timeline" aria-label="Training timeline and calendar" class="overflow-hidden rounded-xl border border-school-border bg-white">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-school-border px-6 py-5">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-school-muted">Training Schedule</p>
                <h2 class="mt-1 text-lg font-bold tracking-tight text-school-dark sm:text-xl">Timeline &amp; Assignment Calendar</h2>
                <p class="mt-0.5 text-xs text-school-muted">Select any date to view scheduled assignments, practice topics, and competition milestones (WIB).</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    wire:click="goToToday"
                    class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-3.5 py-2 text-xs font-semibold text-school-dark transition-colors hover:bg-school-subtle"
                >
                    Today
                </button>
                <div class="inline-flex items-center overflow-hidden rounded-md border border-school-border bg-white">
                    <button
                        type="button"
                        wire:click="previousMonth"
                        aria-label="Previous month"
                        class="inline-flex min-h-11 items-center px-3.5 text-sm font-semibold text-school-dark transition-colors hover:bg-school-subtle"
                    >
                        &larr;
                    </button>
                    <span class="min-w-[140px] border-x border-school-border bg-school-subtle px-4 py-2.5 text-center text-sm font-semibold text-school-dark">
                        {{ $calendarMonthLabel }}
                    </span>
                    <button
                        type="button"
                        wire:click="nextMonth"
                        aria-label="Next month"
                        class="inline-flex min-h-11 items-center px-3.5 text-sm font-semibold text-school-dark transition-colors hover:bg-school-subtle"
                    >
                        &rarr;
                    </button>
                </div>
            </div>
        </div>

        <div class="grid divide-y divide-school-border lg:grid-cols-12 lg:divide-x lg:divide-y-0">
            {{-- Monthly Calendar Grid (8 cols for generous wide-screen legibility) --}}
            <div class="p-4 sm:p-6 lg:col-span-8">
                <div class="mb-3 flex items-center justify-between text-xs text-school-muted">
                    <span>{{ $monthItemCount }} scheduled {{ \Illuminate\Support\Str::plural('item', $monthItemCount) }} in {{ $calendarMonthLabel }}</span>
                    <span wire:loading class="font-medium text-school-primary">Updating...</span>
                </div>

                <div class="grid grid-cols-7 border-t border-l border-school-border bg-school-subtle text-center text-[11px] font-semibold uppercase tracking-wider text-school-muted">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                        <div class="border-r border-b border-school-border py-2.5">{{ $weekday }}</div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 border-l border-school-border">
                    @foreach ($calendarDays as $cell)
                        @php
                            $dayItems = $cell['items'];
                            $itemCount = $dayItems->count();
                        @endphp
                        <button
                            type="button"
                            wire:click="selectDate('{{ $cell['date'] }}')"
                            aria-pressed="{{ $cell['is_selected'] ? 'true' : 'false' }}"
                            class="group relative flex min-h-[82px] flex-col items-stretch justify-between border-r border-b border-school-border p-2 text-left transition-colors sm:min-h-[104px] xl:min-h-[118px] sm:p-2.5 {{ $cell['is_selected']
                                ? 'bg-school-surface ring-2 ring-inset ring-school-dark'
                                : ($cell['in_month'] ? 'bg-white hover:bg-school-subtle' : 'bg-school-subtle/60 text-school-muted/70 hover:bg-school-subtle') }}"
                        >
                            <div class="flex items-center justify-between gap-1">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold tabular-nums {{ $cell['is_today']
                                    ? 'bg-school-primary text-white'
                                    : ($cell['in_month'] ? 'text-school-dark' : 'text-school-muted') }}">
                                    {{ $cell['day'] }}
                                </span>

                                @if ($cell['is_event_day'])
                                    <span class="rounded bg-school-primary px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">Event</span>
                                @elseif ($cell['is_final_deadline'])
                                    <span class="rounded bg-school-dark px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">Final</span>
                                @elseif ($itemCount > 0)
                                    <span class="text-[10px] font-semibold tabular-nums text-school-muted sm:hidden">{{ $itemCount }}</span>
                                @endif
                            </div>

                            <div class="mt-1.5 space-y-1">
                                {{-- Compact chips on sm+ --}}
                                <div class="hidden space-y-1 sm:block">
                                    @foreach ($dayItems->take(3) as $cellItem)
                                        <div class="flex items-center gap-1.5 truncate rounded border px-1.5 py-0.5 text-[11px] font-medium {{ $cellItem->category->badgeClasses() }}">
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $cellItem->category->dotClass() }}" aria-hidden="true"></span>
                                            <span class="truncate">{{ $cellItem->title }}</span>
                                        </div>
                                    @endforeach
                                    @if ($itemCount > 3)
                                        <p class="px-1 text-[10px] font-semibold text-school-muted">+{{ $itemCount - 3 }} more</p>
                                    @endif
                                </div>

                                {{-- Clean dots on narrow phones --}}
                                @if ($itemCount > 0)
                                    <div class="flex flex-wrap items-center gap-1 sm:hidden">
                                        @foreach ($dayItems->take(4) as $cellItem)
                                            <span class="h-1.5 w-1.5 rounded-full {{ $cellItem->category->dotClass() }}" aria-hidden="true"></span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>

                {{-- Category Legend --}}
                <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-school-muted">
                    @foreach (\App\Enums\TimelineItemCategory::cases() as $cat)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full {{ $cat->dotClass() }}" aria-hidden="true"></span>
                            <span>{{ $cat->label() }}</span>
                        </span>
                    @endforeach
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-flex h-2 w-2 rounded-full bg-school-primary ring-2 ring-school-primary/30" aria-hidden="true"></span>
                        <span>Today (WIB)</span>
                    </span>
                </div>
            </div>

            {{-- Selected Day Agenda + Vertical Upcoming Timeline (4 cols) --}}
            <div class="flex flex-col divide-y divide-school-border bg-school-subtle/50 lg:col-span-4">
                <div class="p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-school-muted">Selected Day</p>
                        @if ($selectedIsToday)
                            <span class="rounded-full bg-school-primary/10 px-2.5 py-0.5 text-[11px] font-semibold text-school-primary">Today</span>
                        @endif
                    </div>
                    <h3 class="mt-1 text-base font-bold text-school-dark">{{ $selectedDateLabel }}</h3>

                    @if ($selectedIsEventDay || $selectedIsFinalDeadline)
                        <div class="mt-3 space-y-2">
                            @if ($selectedIsEventDay)
                                <div class="rounded-lg border border-school-primary/30 bg-school-primary/10 px-3.5 py-2.5 text-xs">
                                    <p class="font-bold text-school-primary">{{ $eventName }} Competition Day</p>
                                    @if ($eventAtFormatted)
                                        <p class="mt-0.5 text-school-dark">{{ $eventAtFormatted }}</p>
                                    @endif
                                </div>
                            @endif
                            @if ($selectedIsFinalDeadline)
                                <div class="rounded-lg border border-school-dark/20 bg-school-dark px-3.5 py-2.5 text-xs text-white">
                                    <p class="font-bold">Final Submission Deadline</p>
                                    @if ($finalDeadlineFormatted)
                                        <p class="mt-0.5 text-stone-300">{{ $finalDeadlineFormatted }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($selectedDayItems->isEmpty())
                        <div class="mt-4 rounded-lg border border-dashed border-school-border bg-white px-4 py-6 text-center">
                            <p class="text-sm font-medium text-school-dark">No assignments scheduled for this date.</p>
                            <p class="mt-1 text-xs text-school-muted">Pick a highlighted date on the calendar or review upcoming sessions below.</p>
                        </div>
                    @else
                        <ul class="mt-4 space-y-3">
                            @foreach ($selectedDayItems as $dayItem)
                                <li class="rounded-lg border border-school-border bg-white p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 rounded border px-2 py-0.5 text-[11px] font-semibold {{ $dayItem->category->badgeClasses() }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $dayItem->category->dotClass() }}" aria-hidden="true"></span>
                                            {{ $dayItem->category->label() }}
                                        </span>
                                        @if ($dayItem->due_time)
                                            <span class="text-xs font-medium tabular-nums text-school-muted">Target {{ $dayItem->due_time }} WIB</span>
                                        @endif
                                    </div>
                                    <p class="mt-2 text-sm font-semibold text-school-dark">{{ $dayItem->title }}</p>
                                    @if (filled($dayItem->description))
                                        <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-school-muted">{{ $dayItem->description }}</p>
                                    @endif
                                    @if ($dayItem->module !== null && $dayItem->module->isOpen($nowUtc))
                                        <p class="mt-2.5 border-t border-school-border pt-2 text-xs text-school-muted">
                                            Active module: <span class="font-semibold text-school-dark">{{ $dayItem->module->title }}</span>
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="flex-1 p-6">
                    <h3 class="text-xs font-semibold uppercase tracking-[0.14em] text-school-muted">Upcoming Timeline</h3>

                    @if ($upcomingTimeline->isEmpty())
                        <p class="mt-3 text-xs text-school-muted">No upcoming timeline assignments have been posted yet.</p>
                    @else
                        <ol class="relative mt-4 space-y-3 before:absolute before:top-2 before:bottom-2 before:left-[7px] before:w-px before:bg-school-border">
                            @foreach ($upcomingTimeline as $upItem)
                                @php
                                    $upDateKey = $upItem->scheduled_date->toDateString();
                                    $isCurrentSelected = $upDateKey === $selectedDateKey;
                                @endphp
                                <li class="relative pl-6">
                                    <span class="absolute top-2.5 left-0.5 h-3 w-3 rounded-full border-2 border-white {{ $upItem->category->dotClass() }}" aria-hidden="true"></span>
                                    <button
                                        type="button"
                                        wire:click="selectDate('{{ $upDateKey }}')"
                                        class="block w-full rounded-lg border px-3.5 py-2.5 text-left transition-colors {{ $isCurrentSelected ? 'border-school-dark bg-white' : 'border-school-border bg-white/80 hover:bg-white' }}"
                                    >
                                        <div class="flex items-center justify-between gap-2 text-[11px] text-school-muted">
                                            <span class="font-semibold text-school-dark">{{ $upItem->scheduled_date->format('D, j M Y') }}</span>
                                            <span>{{ $upItem->due_time ? $upItem->due_time.' WIB' : $upItem->category->label() }}</span>
                                        </div>
                                        <p class="mt-1 truncate text-xs font-semibold text-school-dark">{{ $upItem->title }}</p>
                                    </button>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    (function () {
        const startedAt = performance.now();
        const pad = (n) => String(n).padStart(2, '0');

        const eventEl = document.querySelector('[data-countdown="event"]');
        const moduleEl = document.querySelector('[data-countdown="module"]');

        const initialEvent = eventEl ? parseInt(eventEl.dataset.remainingSeconds || '0', 10) : 0;
        const initialModule = moduleEl ? parseInt(moduleEl.dataset.remainingSeconds || '0', 10) : 0;

        const tick = () => {
            const elapsed = Math.floor((performance.now() - startedAt) / 1000);

            if (eventEl && initialEvent > 0) {
                const left = Math.max(0, initialEvent - elapsed);
                if (left === 0) {
                    eventEl.innerHTML = '';
                    const wrapper = document.createElement('div');
                    wrapper.className = 'rounded-xl border border-white/15 bg-white/[0.06] p-6 sm:p-8';
                    const p = document.createElement('p');
                    p.className = 'text-2xl font-bold tracking-tight text-white sm:text-3xl';
                    p.textContent = eventEl.dataset.startedLabel || 'Event has started';
                    wrapper.appendChild(p);
                    eventEl.appendChild(wrapper);
                } else {
                    const days = Math.floor(left / 86400);
                    const hours = Math.floor((left % 86400) / 3600);
                    const minutes = Math.floor((left % 3600) / 60);
                    const seconds = left % 60;

                    const d = eventEl.querySelector('[data-unit="days"]');
                    const h = eventEl.querySelector('[data-unit="hours"]');
                    const m = eventEl.querySelector('[data-unit="minutes"]');
                    const s = eventEl.querySelector('[data-unit="seconds"]');

                    if (d) d.textContent = String(days);
                    if (h) h.textContent = pad(hours);
                    if (m) m.textContent = pad(minutes);
                    if (s) s.textContent = pad(seconds);
                }
            }

            if (moduleEl && initialModule > 0) {
                const left = Math.max(0, initialModule - elapsed);
                const hours = Math.floor(left / 3600);
                const minutes = Math.floor((left % 3600) / 60);
                const seconds = left % 60;
                moduleEl.textContent = `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
            }
        };

        if (initialEvent > 0 || initialModule > 0) {
            window.setInterval(tick, 1000);
        }
    })();
</script>
