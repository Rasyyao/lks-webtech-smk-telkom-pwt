@component('layouts.admin', ['title' => 'Submission #'.$submission->id])
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-school-border pb-6">
        <div>
            <a href="{{ route('admin.submissions.index') }}" class="inline-flex items-center text-xs font-medium text-school-muted transition-colors hover:text-school-dark">
                &larr; Back to submissions
            </a>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-school-dark sm:text-3xl">
                Submission #{{ $submission->id }}: {{ $submission->student?->name ?? 'Module Check' }}
            </h1>
            <p class="mt-1 text-sm text-school-muted">
                {{ $submission->module->title }}
                @if ($submission->created_at)
                    &middot; Submitted {{ $submission->created_at->copy()->timezone(config('lks.display_timezone', 'Asia/Jakarta'))->format('d M Y, H:i') }} WIB
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($submission->backend_path !== null || $submission->frontend_path !== null)
                <a
                    href="{{ route('admin.submissions.code', $submission) }}"
                    class="inline-flex min-h-11 items-center rounded-lg border border-school-border bg-white px-4 py-2 text-sm font-semibold text-school-dark transition-colors hover:border-school-primary hover:text-school-primary"
                >
                    Review code
                </a>
                <a
                    href="{{ route('admin.submissions.code', ['submission' => $submission, 'mode' => 'students']) }}"
                    class="inline-flex min-h-11 items-center rounded-lg border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark transition-colors hover:bg-school-subtle"
                >
                    Compare students
                </a>
            @endif

            <form method="POST" action="{{ route('admin.submissions.regrade', $submission) }}" data-confirm="Queue a fresh grading run for submission #{{ $submission->id }}? Design rating and overrides will be preserved." data-confirm-title="Regrade submission" data-confirm-button="Regrade" data-confirm-tone="dark">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-school-primary">
                    Regrade submission
                </button>
            </form>
        </div>
    </div>

    <livewire:submission-checks :submission="$submission" :is-admin="true" />

    <div class="grid gap-6 lg:grid-cols-12">
        <section class="rounded-lg border border-school-border bg-white p-6 lg:col-span-5">
            <h2 class="text-sm font-semibold text-school-dark">Design Rating (1 to 5)</h2>
            <p class="mt-1.5 text-xs leading-relaxed text-school-muted">
                Applies the 85/15 formula (85% automated frontend score + 15% design rating x 20).
            </p>
            <div class="mt-4 rounded-lg border border-school-border bg-school-subtle px-4 py-3 text-xs text-school-muted">
                Current rating:
                <span class="font-semibold text-school-dark">{{ $submission->design_rating !== null ? $submission->design_rating.'/5' : 'Not rated' }}</span>
            </div>

            <form method="POST" action="{{ route('admin.submissions.design-rating', $submission) }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="design_rating" class="block text-xs font-medium text-school-muted">Select rating</label>
                    <select id="design_rating" name="design_rating" required class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                        @for ($r = 1; $r <= 5; $r++)
                            <option value="{{ $r }}" @selected((int) old('design_rating', $submission->design_rating) === $r)>{{ $r }} ({{ $r * 20 }} pts)</option>
                        @endfor
                    </select>
                </div>

                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-school-primary">
                    Save design rating
                </button>
            </form>
        </section>

        <section class="rounded-lg border border-school-border bg-white p-6 lg:col-span-7">
            <h2 class="text-sm font-semibold text-school-dark">Coach Score Override</h2>
            <p class="mt-1.5 text-xs leading-relaxed text-school-muted">
                Override the backend or frontend score (for example, when grading a frontend submission manually). A reason is required, and original automated scores remain stored for reference.
            </p>

            <form method="POST" action="{{ route('admin.submissions.override', $submission) }}" class="mt-4 space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="backend_override" class="block text-xs font-medium text-school-muted">Backend override (0 to 100)</label>
                        <input
                            id="backend_override"
                            name="backend_override"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            value="{{ old('backend_override', $submission->backend_override) }}"
                            class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm tabular-nums text-school-dark"
                        >
                    </div>

                    <div>
                        <label for="frontend_override" class="block text-xs font-medium text-school-muted">Frontend override (0 to 100)</label>
                        <input
                            id="frontend_override"
                            name="frontend_override"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            value="{{ old('frontend_override', $submission->frontend_override) }}"
                            class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm tabular-nums text-school-dark"
                        >
                    </div>
                </div>

                <div>
                    <label for="override_reason" class="block text-xs font-medium text-school-muted">Reason (required when overriding)</label>
                    <textarea
                        id="override_reason"
                        name="override_reason"
                        rows="2"
                        class="mt-1.5 block w-full rounded-lg border border-school-border bg-white px-3 py-2 text-sm text-school-dark"
                    >{{ old('override_reason', $submission->override_reason) }}</textarea>
                </div>

                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-school-primary-dark">
                    Save override
                </button>
            </form>
        </section>
    </div>
@endcomponent
