@component('layouts.admin', ['title' => 'Code Review #'.$submission->id])
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-school-border pb-5">
        <div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-school-muted">
                <a href="{{ route('admin.submissions.index') }}" class="hover:text-school-dark">&larr; Submissions</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('admin.submissions.show', $submission) }}" class="hover:text-school-dark">Submission #{{ $submission->id }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-school-dark">Code Review</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-school-dark sm:text-3xl">
                Code Review: {{ $submission->student?->name ?? 'Module Check' }} (#{{ $submission->id }})
            </h1>
            <p class="mt-1 text-sm text-school-muted">
                {{ $submission->module->title }}
                @if ($submission->created_at)
                    &middot; Uploaded {{ $submission->created_at->copy()->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d M Y, H:i') }} WIB
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('admin.submissions.show', $submission) }}"
                class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-subtle"
            >
                Back to checks &amp; scores
            </a>
        </div>
    </div>

    <livewire:admin-code-review
        :submission="$submission"
        :initial-mode="request()->query('mode')"
        :initial-part="request()->query('part')"
        :initial-file="request()->query('file')"
    />
@endcomponent
