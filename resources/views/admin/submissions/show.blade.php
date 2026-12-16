@component('layouts.admin', ['title' => 'Submission #'.$submission->id])
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.submissions.index') }}" class="text-xs font-medium text-school-muted hover:text-school-dark">
                &larr; Back to submissions
            </a>
            <h1 class="mt-1 text-2xl font-bold text-school-dark">
                Submission #{{ $submission->id }} — {{ $submission->student?->name ?? 'Module Check' }}
            </h1>
        </div>

        <form method="POST" action="{{ route('admin.submissions.regrade', $submission) }}">
            @csrf
            <button type="submit" class="rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white hover:bg-school-primary">
                Regrade
            </button>
        </form>
    </div>

    <livewire:submission-checks :submission="$submission" :is-admin="true" />

    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-semibold text-school-dark">Design Rating (1–5)</h2>
        <p class="mt-1 text-xs text-school-muted">
            Applies the 85/15 formula (85% automated frontend + 15% design rating × 20). Current rating: {{ $submission->design_rating ?? 'Not rated' }}.
        </p>
        <form method="POST" action="{{ route('admin.submissions.design-rating', $submission) }}" class="mt-4 flex flex-wrap items-center gap-3">
            @csrf
            <select name="design_rating" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark">
                @for ($r = 1; $r <= 5; $r++)
                    <option value="{{ $r }}" @selected((int) old('design_rating', $submission->design_rating) === $r)>{{ $r }} ({{ $r * 20 }} pts)</option>
                @endfor
            </select>
            <button type="submit" class="rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white hover:bg-school-primary">
                Save design rating
            </button>
        </form>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-base font-semibold text-school-dark">Coach Score Override</h2>
        <p class="mt-1 text-xs text-school-muted">
            Override the backend or frontend score (for example, to score a frontend by hand). A reason is required. Original automated scores remain visible to admins.
        </p>

        <form method="POST" action="{{ route('admin.submissions.override', $submission) }}" class="mt-4 space-y-4">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="backend_override" class="block text-sm font-medium text-school-dark">Backend override (0–100)</label>
                    <input
                        id="backend_override"
                        name="backend_override"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        value="{{ old('backend_override', $submission->backend_override) }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark"
                    >
                </div>

                <div>
                    <label for="frontend_override" class="block text-sm font-medium text-school-dark">Frontend override (0–100)</label>
                    <input
                        id="frontend_override"
                        name="frontend_override"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        value="{{ old('frontend_override', $submission->frontend_override) }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark"
                    >
                </div>
            </div>

            <div>
                <label for="override_reason" class="block text-sm font-medium text-school-dark">Reason (required when overriding)</label>
                <textarea
                    id="override_reason"
                    name="override_reason"
                    rows="2"
                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark"
                >{{ old('override_reason', $submission->override_reason) }}</textarea>
            </div>

            <button type="submit" class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark">
                Save override
            </button>
        </form>
    </section>
@endcomponent
