@component('layouts.admin', ['title' => 'Training Timeline'])
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-school-border pb-6">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-school-muted">Public Schedule</p>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-school-dark sm:text-3xl">Training Timeline &amp; Calendar</h1>
            <p class="mt-1 text-sm text-school-muted">Schedule daily assignments, practice topics, checkpoints, and milestones shown in the public portal calendar (WIB).</p>
        </div>

        <form method="GET" action="{{ route('admin.timeline.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="month_filter" class="block text-xs font-medium text-school-muted">Filter month</label>
                <input
                    id="month_filter"
                    name="month"
                    type="month"
                    value="{{ $monthFilter }}"
                    class="mt-1 block min-h-11 rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark"
                >
            </div>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-md bg-school-dark px-4 py-2 text-sm font-medium text-white hover:bg-school-primary">
                Filter
            </button>
            @if ($monthFilter !== '')
                <a href="{{ route('admin.timeline.index') }}" class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-3.5 py-2 text-sm font-medium text-school-dark hover:bg-school-subtle">
                    All
                </a>
            @endif
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
        <section class="rounded-lg border border-school-border bg-white p-6 lg:col-span-5">
            <div>
                <h2 class="text-base font-semibold text-school-dark">Add Calendar Assignment</h2>
                <p class="mt-0.5 text-xs text-school-muted">Appears on the public portal calendar once published.</p>
            </div>

            <form method="POST" action="{{ route('admin.timeline.store') }}" class="mt-5 space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="scheduled_date" class="block text-xs font-medium text-school-muted">Date (WIB)</label>
                        <input
                            id="scheduled_date"
                            name="scheduled_date"
                            type="date"
                            value="{{ old('scheduled_date', $todayWibDate) }}"
                            required
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark"
                        >
                    </div>

                    <div>
                        <label for="due_time" class="block text-xs font-medium text-school-muted">Target time (WIB, optional)</label>
                        <input
                            id="due_time"
                            name="due_time"
                            type="time"
                            value="{{ old('due_time', '17:00') }}"
                            class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark"
                        >
                    </div>
                </div>

                <div>
                    <label for="title" class="block text-xs font-medium text-school-muted">Assignment title</label>
                    <input
                        id="title"
                        name="title"
                        type="text"
                        value="{{ old('title') }}"
                        required
                        placeholder="Day 1: REST API Authentication & CRUD"
                        class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                    >
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="category" class="block text-xs font-medium text-school-muted">Category</label>
                        <select id="category" name="category" required class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                            @foreach ($categories as $category)
                                <option value="{{ $category->value }}" @selected(old('category', 'assignment') === $category->value)>
                                    {{ $category->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="module_id" class="block text-xs font-medium text-school-muted">Linked module (optional)</label>
                        <select id="module_id" name="module_id" class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                            <option value="">None</option>
                            @foreach ($modules as $mod)
                                <option value="{{ $mod->id }}" @selected((string) old('module_id') === (string) $mod->id)>
                                    {{ $mod->title }} ({{ ucfirst($mod->status->value) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-xs font-medium text-school-muted">Instructions / deliverables (optional)</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        placeholder="Key endpoints, UI pages, or checklist items students should finish on this day."
                        class="mt-1.5 block w-full rounded-md border border-school-border bg-white px-3.5 py-2.5 text-sm text-school-dark"
                    >{{ old('description') }}</textarea>
                </div>

                <label class="flex min-h-11 items-center gap-2.5 rounded-md border border-school-border bg-school-subtle px-3.5 py-2 text-xs font-medium text-school-dark">
                    <input type="hidden" name="is_published" value="0">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', true)) class="h-4 w-4 rounded border-school-border">
                    <span>Show immediately on public portal calendar</span>
                </label>

                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-school-primary px-5 py-2 text-sm font-semibold text-white hover:bg-school-primary-dark">
                    Add to calendar
                </button>
            </form>
        </section>

        <section class="overflow-hidden rounded-lg border border-school-border bg-white lg:col-span-7">
            <div class="flex items-center justify-between border-b border-school-border px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-school-dark">Scheduled Assignments</h2>
                    <p class="text-xs text-school-muted">{{ $items->count() }} item(s) scheduled</p>
                </div>
                <a href="{{ route('home') }}#training-timeline" class="text-xs font-semibold text-school-dark underline underline-offset-2 hover:text-school-primary">
                    Preview public calendar
                </a>
            </div>

            @if ($items->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-medium text-school-dark">No timeline assignments scheduled yet.</p>
                    <p class="mt-1 text-xs text-school-muted">Use the form on the left to schedule daily assignments and milestones for students.</p>
                </div>
            @else
                <div class="divide-y divide-school-border">
                    @foreach ($items as $item)
                        <div class="p-5 transition-colors hover:bg-school-subtle/60">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded border border-school-border bg-school-subtle px-2 py-0.5 text-xs font-semibold tabular-nums text-school-dark">
                                            {{ $item->scheduled_date->format('D, j M Y') }}
                                        </span>
                                        @if ($item->due_time)
                                            <span class="text-xs font-medium tabular-nums text-school-muted">{{ $item->due_time }} WIB</span>
                                        @endif
                                        <span class="inline-flex rounded border px-2 py-0.5 text-[11px] font-semibold {{ $item->category->badgeClasses() }}">
                                            {{ $item->category->label() }}
                                        </span>
                                        @if (! $item->is_published)
                                            <span class="inline-flex rounded border border-school-border bg-white px-2 py-0.5 text-[11px] font-medium text-school-muted">Hidden</span>
                                        @endif
                                    </div>

                                    <p class="mt-2 text-sm font-semibold text-school-dark">{{ $item->title }}</p>

                                    @if (filled($item->description))
                                        <p class="mt-1 text-xs leading-relaxed text-school-muted">{{ $item->description }}</p>
                                    @endif

                                    @if ($item->module !== null)
                                        <p class="mt-1.5 text-xs text-school-muted">
                                            Linked module: <span class="font-medium text-school-dark">{{ $item->module->title }}</span>
                                        </p>
                                    @endif
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <form
                                        method="POST"
                                        action="{{ route('admin.timeline.update', $item) }}"
                                    >
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="scheduled_date" value="{{ $item->scheduled_date->toDateString() }}">
                                        <input type="hidden" name="title" value="{{ $item->title }}">
                                        <input type="hidden" name="category" value="{{ $item->category->value }}">
                                        <input type="hidden" name="description" value="{{ $item->description }}">
                                        <input type="hidden" name="due_time" value="{{ $item->due_time }}">
                                        <input type="hidden" name="module_id" value="{{ $item->module_id }}">
                                        <input type="hidden" name="is_published" value="{{ $item->is_published ? '0' : '1' }}">
                                        <button type="submit" class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-medium text-school-dark hover:bg-school-surface">
                                            {{ $item->is_published ? 'Hide' : 'Publish' }}
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        action="{{ route('admin.timeline.destroy', $item) }}"
                                        data-confirm="Remove {{ $item->title }} from {{ $item->scheduled_date->format('j M Y') }}?"
                                        data-confirm-title="Delete timeline item"
                                        data-confirm-button="Delete"
                                        data-confirm-tone="danger"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-10 items-center rounded-md border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-900 hover:bg-red-100">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endcomponent
