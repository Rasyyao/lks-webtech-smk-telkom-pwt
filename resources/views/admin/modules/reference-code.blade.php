@component('layouts.admin', ['title' => 'Reference Code: '.$module->title])
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-school-border pb-5">
        <div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-school-muted">
                <a href="{{ route('admin.modules.index') }}" class="hover:text-school-dark">&larr; Modules</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('admin.modules.edit', $module) }}" class="hover:text-school-dark">{{ $module->title }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-school-dark">Reference Code</span>
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-school-dark sm:text-3xl">
                Reference Code: {{ $module->title }}
            </h1>
            <p class="mt-1 text-sm text-school-muted">
                Inspect reference backend and frontend solutions, diff against student submissions, or compare files side-by-side.
            </p>
        </div>

        <a
            href="{{ route('admin.modules.edit', $module) }}#module-files"
            class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-subtle"
        >
            Back to module files
        </a>
    </div>

    <livewire:admin-code-review
        :module="$module"
        :initial-mode="request()->query('mode')"
        :initial-part="request()->query('part')"
        :initial-file="request()->query('file')"
    />
@endcomponent
