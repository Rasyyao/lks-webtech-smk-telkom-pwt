@component('layouts.app', ['title' => 'Submission #'.$submission->id])
    <div class="space-y-6">
        <a href="{{ route('student.dashboard') }}" class="inline-flex min-h-10 items-center text-sm font-medium text-school-muted hover:text-school-dark">
            Back to dashboard
        </a>

        <livewire:submission-checks :submission="$submission" />
    </div>
@endcomponent
