@component('layouts.admin', ['title' => 'Worker Monitor'])
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-school-border pb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-school-dark sm:text-3xl">Worker &amp; Grading Monitor</h1>
            <p class="mt-1 text-sm text-school-muted">Track queue worker health, module check results, endpoint assertions, publish readiness, and live terminal logs (WIB).</p>
        </div>
    </div>

    <livewire:admin-worker-monitor :initial-run-id="request()->integer('run') ?: null" />
@endcomponent
