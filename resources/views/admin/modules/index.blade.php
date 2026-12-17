@component('layouts.admin', ['title' => 'Modules'])
    <div class="flex flex-col gap-4 border-b border-school-border pb-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-school-dark">Modules</h1>
            <p class="mt-1 text-sm text-school-muted">Schedule practice modules, configure weights, import test specs, and verify before publishing.</p>
        </div>
        <a
            href="{{ route('admin.modules.create') }}"
            class="inline-flex min-h-11 items-center rounded-md bg-school-primary px-4 py-2 text-sm font-semibold text-white hover:bg-school-primary-dark"
        >
            New module
        </a>
    </div>

    <div class="flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.modules.index') }}" class="inline-flex min-h-10 items-center rounded-md px-3.5 py-1.5 font-medium {{ blank($statusFilter) ? 'bg-school-dark text-white' : 'border border-school-border bg-white text-school-dark hover:bg-school-subtle' }}">All</a>
        <a href="{{ route('admin.modules.index', ['status' => 'draft']) }}" class="inline-flex min-h-10 items-center rounded-md px-3.5 py-1.5 font-medium {{ $statusFilter === 'draft' ? 'bg-school-dark text-white' : 'border border-school-border bg-white text-school-dark hover:bg-school-subtle' }}">Draft</a>
        <a href="{{ route('admin.modules.index', ['status' => 'published']) }}" class="inline-flex min-h-10 items-center rounded-md px-3.5 py-1.5 font-medium {{ $statusFilter === 'published' ? 'bg-school-dark text-white' : 'border border-school-border bg-white text-school-dark hover:bg-school-subtle' }}">Published</a>
        <a href="{{ route('admin.modules.index', ['status' => 'archived']) }}" class="inline-flex min-h-10 items-center rounded-md px-3.5 py-1.5 font-medium {{ $statusFilter === 'archived' ? 'bg-school-dark text-white' : 'border border-school-border bg-white text-school-dark hover:bg-school-subtle' }}">Archived</a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-school-border bg-white">
        <table class="min-w-full divide-y divide-school-border text-left text-sm">
            <thead class="bg-school-subtle text-xs font-medium text-school-muted">
                <tr>
                    <th class="px-6 py-3.5">Title</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-4 py-3.5">Opens (WIB)</th>
                    <th class="px-4 py-3.5">Closes (WIB)</th>
                    <th class="px-4 py-3.5">BE / FE</th>
                    <th class="px-4 py-3.5">Materials</th>
                    <th class="px-4 py-3.5">Check</th>
                    <th class="px-6 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-school-border">
                @forelse ($modules as $module)
                    <tr class="hover:bg-school-subtle">
                        <td class="px-6 py-4 font-medium text-school-dark">{{ $module->title }}</td>
                        <td class="px-4 py-4">
                            <span class="inline-flex rounded px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ match ($module->status) {
                                \App\Enums\ModuleStatus::Published => 'bg-emerald-50 text-emerald-900 ring-emerald-200',
                                \App\Enums\ModuleStatus::Archived => 'bg-amber-50 text-amber-900 ring-amber-200',
                                default => 'bg-school-surface text-school-muted ring-school-border',
                            } }}">
                                {{ ucfirst($module->status->value) }}
                            </span>
                        </td>
                        <td class="px-4 py-4 tabular-nums text-school-muted">
                            {{ $module->opens_at?->copy()->timezone($displayTimezone)->format('d M Y, H:i') ?? 'Not scheduled' }}
                        </td>
                        <td class="px-4 py-4 tabular-nums text-school-muted">
                            {{ $module->closes_at?->copy()->timezone($displayTimezone)->format('d M Y, H:i') ?? 'Not scheduled' }}
                        </td>
                        <td class="px-4 py-4 tabular-nums text-school-muted">{{ $module->backend_weight }}/{{ $module->frontend_weight }}</td>
                        <td class="px-4 py-4 text-xs">
                            @php
                                $publicCount = $module->files->filter(fn ($f) => $f->type->isPublic())->count();
                                $privateCount = $module->files->count() - $publicCount;
                            @endphp
                            <a href="{{ route('admin.modules.edit', $module) }}#module-files" class="text-school-dark underline underline-offset-2 hover:text-school-primary">
                                {{ $publicCount }} public, {{ $privateCount }} private
                            </a>
                        </td>
                        <td class="px-4 py-4 text-xs">
                            @if ($module->checked_version === $module->version)
                                <span class="font-semibold text-emerald-800">v{{ $module->version }} passed</span>
                            @else
                                <span class="text-school-muted">v{{ $module->version }} pending</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('admin.modules.edit', $module) }}" class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-medium text-school-dark hover:bg-school-surface">
                                    Edit
                                </a>
                                @if ($module->status === \App\Enums\ModuleStatus::Draft)
                                    <form method="POST" action="{{ route('admin.modules.publish', $module) }}" data-confirm="Publish {{ $module->title }} so it opens automatically on its scheduled time?" data-confirm-title="Publish module" data-confirm-button="Publish" data-confirm-tone="dark">
                                        @csrf
                                        <button type="submit" class="inline-flex min-h-10 items-center rounded-md border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-900 hover:bg-emerald-100">
                                            Publish
                                        </button>
                                    </form>
                                @endif
                                @if ($module->status !== \App\Enums\ModuleStatus::Archived)
                                    <form method="POST" action="{{ route('admin.modules.archive', $module) }}" data-confirm="Archive {{ $module->title }}? It will no longer appear as an ongoing module." data-confirm-title="Archive module" data-confirm-button="Archive" data-confirm-tone="danger">
                                        @csrf
                                        <button type="submit" class="inline-flex min-h-10 items-center rounded-md border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-950 hover:bg-amber-100">
                                            Archive
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-10 text-center">
                            <p class="text-sm font-medium text-school-dark">No modules yet.</p>
                            <p class="mt-1 text-xs text-school-muted">Create your first practice module to attach soal, dumps, and test suites.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endcomponent
