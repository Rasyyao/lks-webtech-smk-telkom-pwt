@component('layouts.app', ['title' => 'Submission #'.$submission->id])
    <div class="space-y-4">
        <a href="{{ route('student.dashboard') }}" class="inline-block text-sm font-medium text-school-muted hover:text-school-dark">
            &larr; Back to dashboard
        </a>

        <livewire:submission-checks :submission="$submission" />
    </div>
@endcomponent
