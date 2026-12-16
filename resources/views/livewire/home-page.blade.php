@php
    $eventDays = intdiv($eventRemainingSeconds, 86400);
    $eventHours = intdiv($eventRemainingSeconds % 86400, 3600);
    $eventMinutes = intdiv($eventRemainingSeconds % 3600, 60);
    $eventSeconds = $eventRemainingSeconds % 60;

    $moduleHours = $moduleRemainingSeconds !== null ? intdiv($moduleRemainingSeconds, 3600) : 0;
    $moduleMinutes = $moduleRemainingSeconds !== null ? intdiv($moduleRemainingSeconds % 3600, 60) : 0;
    $moduleSeconds = $moduleRemainingSeconds !== null ? $moduleRemainingSeconds % 60 : 0;
@endphp

<div class="space-y-6">
    @if (filled($announcement))
        <section class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-950 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-widest text-amber-800">Announcement</p>
            <p class="mt-2 whitespace-pre-line leading-relaxed">{{ $announcement }}</p>
        </section>
    @endif

    {{-- Main Event Countdown --}}
    <section class="rounded-xl border border-slate-200 bg-white p-6 text-center shadow-xs sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-school-primary">
            {{ $eventName }}
        </p>

        <div
            class="mt-4"
            data-countdown="event"
            data-remaining-seconds="{{ $eventRemainingSeconds }}"
            data-started-label="{{ $eventName }} has started"
        >
            @if ($eventRemainingSeconds <= 0)
                <p class="text-2xl font-bold text-school-dark sm:text-3xl" data-countdown-started>
                    {{ $eventName }} has started
                </p>
            @else
                <div class="mx-auto grid max-w-md grid-cols-4 gap-3" data-countdown-grid>
                    <div class="rounded-lg bg-school-surface px-3 py-3">
                        <div class="text-2xl font-bold tabular-nums text-school-dark sm:text-3xl" data-unit="days">{{ $eventDays }}</div>
                        <div class="mt-1 text-xs uppercase tracking-wide text-school-muted">Days</div>
                    </div>
                    <div class="rounded-lg bg-school-surface px-3 py-3">
                        <div class="text-2xl font-bold tabular-nums text-school-dark sm:text-3xl" data-unit="hours">{{ str_pad((string) $eventHours, 2, '0', STR_PAD_LEFT) }}</div>
                        <div class="mt-1 text-xs uppercase tracking-wide text-school-muted">Hours</div>
                    </div>
                    <div class="rounded-lg bg-school-surface px-3 py-3">
                        <div class="text-2xl font-bold tabular-nums text-school-dark sm:text-3xl" data-unit="minutes">{{ str_pad((string) $eventMinutes, 2, '0', STR_PAD_LEFT) }}</div>
                        <div class="mt-1 text-xs uppercase tracking-wide text-school-muted">Min</div>
                    </div>
                    <div class="rounded-lg bg-school-surface px-3 py-3">
                        <div class="text-2xl font-bold tabular-nums text-school-dark sm:text-3xl" data-unit="seconds">{{ str_pad((string) $eventSeconds, 2, '0', STR_PAD_LEFT) }}</div>
                        <div class="mt-1 text-xs uppercase tracking-wide text-school-muted">Sec</div>
                    </div>
                </div>
            @endif
        </div>

        @if ($finalDeadlineFormatted !== null)
            <p class="mt-5 text-sm text-school-muted">
                Final deadline: <span class="font-medium text-school-dark">{{ $finalDeadlineFormatted }}</span>
            </p>
        @endif
    </section>

    {{-- Ongoing Module or Next Opening Time --}}
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-school-muted">
                    Ongoing Module
                </p>

                @if ($ongoingModule !== null)
                    <h1 class="mt-1 text-xl font-bold text-school-dark sm:text-2xl">
                        {{ $ongoingModule->title }}
                    </h1>
                @endif
            </div>

            @if ($ongoingModule !== null && $moduleRemainingSeconds !== null)
                <div class="rounded-lg bg-school-surface px-4 py-2 text-right">
                    <p class="text-xs text-school-muted">Closes in</p>
                    <p
                        class="text-lg font-bold tabular-nums text-school-primary"
                        data-countdown="module"
                        data-remaining-seconds="{{ $moduleRemainingSeconds }}"
                    >
                        {{ str_pad((string) $moduleHours, 2, '0', STR_PAD_LEFT) }}:{{ str_pad((string) $moduleMinutes, 2, '0', STR_PAD_LEFT) }}:{{ str_pad((string) $moduleSeconds, 2, '0', STR_PAD_LEFT) }}
                    </p>
                    <p class="text-xs text-school-muted">{{ $moduleClosesAtFormatted }}</p>
                </div>
            @endif
        </div>

        @if ($ongoingModule !== null)
            @if (filled($ongoingModule->description))
                <p class="mt-4 text-sm leading-relaxed text-school-muted">
                    {{ $ongoingModule->description }}
                </p>
            @endif

            <div class="mt-6 flex flex-wrap gap-3">
                @foreach ($soalFiles as $file)
                    <a
                        href="{{ route('modules.files.download', ['module' => $ongoingModule, 'file' => $file]) }}"
                        class="inline-flex items-center rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark"
                    >
                        Read soal ({{ $file->original_name }})
                    </a>
                @endforeach

                @foreach ($otherPublicFiles as $file)
                    <a
                        href="{{ route('modules.files.download', ['module' => $ongoingModule, 'file' => $file]) }}"
                        class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-surface"
                    >
                        Download {{ $file->original_name }}
                    </a>
                @endforeach
            </div>
        @elseif ($nextOpensAtFormatted !== null)
            <div class="mt-4 rounded-lg bg-school-surface p-4">
                <p class="text-sm font-medium text-school-dark">No module is open right now.</p>
                <p class="mt-1 text-sm text-school-muted">
                    Next module opens on <span class="font-semibold text-school-dark">{{ $nextOpensAtFormatted }}</span>.
                </p>
            </div>
        @else
            <div class="mt-4 rounded-lg bg-school-surface p-4">
                <p class="text-sm text-school-muted">No module is currently scheduled.</p>
            </div>
        @endif
    </section>

    {{-- Submission Form --}}
    @if ($ongoingModule !== null)
        @php
            $activeStudent = app(\App\Services\Students\StudentSessionService::class)->current(request());
            $hasActiveSubmission = $activeStudent !== null
                && app(\App\Services\Submissions\SubmissionService::class)->hasActiveSubmission($activeStudent);
        @endphp

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-widest text-school-muted">Submission</p>
            <h2 class="mt-1 text-lg font-bold text-school-dark">Upload your work</h2>

            @if ($activeStudent === null)
                <p class="mt-2 text-sm text-school-muted">
                    Enter your personal access code to upload your backend and/or frontend ZIP files (up to 50 MB each).
                </p>
                <a
                    href="{{ route('student.access') }}"
                    class="mt-4 inline-flex items-center rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark"
                >
                    Enter access code to submit
                </a>
            @elseif ($hasActiveSubmission)
                <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                    You already have a submission queued or running. Wait for it to finish before submitting again.
                    <a href="{{ route('student.dashboard') }}" class="ml-1 font-semibold underline">View dashboard</a>
                </div>
            @else
                <form
                    method="POST"
                    action="{{ route('modules.submissions.store', $ongoingModule) }}"
                    enctype="multipart/form-data"
                    class="mt-4 space-y-4"
                >
                    @csrf

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="backend_zip" class="block text-sm font-medium text-school-dark">Backend ZIP (max 50 MB)</label>
                            <input
                                id="backend_zip"
                                name="backend_zip"
                                type="file"
                                accept=".zip,application/zip"
                                class="mt-1 block w-full text-sm text-school-dark"
                            >
                            @error('backend_zip')
                                <p class="mt-1 text-xs text-school-primary">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="frontend_zip" class="block text-sm font-medium text-school-dark">Frontend ZIP (max 50 MB)</label>
                            <input
                                id="frontend_zip"
                                name="frontend_zip"
                                type="file"
                                accept=".zip,application/zip"
                                class="mt-1 block w-full text-sm text-school-dark"
                            >
                            @error('frontend_zip')
                                <p class="mt-1 text-xs text-school-primary">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="rounded-lg bg-school-primary px-5 py-2.5 text-sm font-medium text-white hover:bg-school-primary-dark"
                    >
                        Submit
                    </button>
                </form>
            @endif
        </section>
    @endif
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
                    const p = document.createElement('p');
                    p.className = 'text-2xl font-bold text-school-dark sm:text-3xl';
                    p.textContent = eventEl.dataset.startedLabel || 'Event has started';
                    eventEl.appendChild(p);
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
