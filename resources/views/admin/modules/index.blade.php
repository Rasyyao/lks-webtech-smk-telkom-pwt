@component('layouts.admin', ['title' => 'Modules'])
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-school-dark">Modules</h1>
            <p class="mt-1 text-sm text-school-muted">Schedule practice modules, weights, and downloadable files.</p>
        </div>
        <a
            href="{{ route('admin.modules.create') }}"
            class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark"
        >
            New module
        </a>
    </div>

    <div class="flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.modules.index') }}" class="rounded-lg px-3 py-1.5 {{ blank($statusFilter) ? 'bg-school-dark text-white' : 'bg-white text-school-dark border border-slate-200' }}">All</a>
        <a href="{{ route('admin.modules.index', ['status' => 'draft']) }}" class="rounded-lg px-3 py-1.5 {{ $statusFilter === 'draft' ? 'bg-school-dark text-white' : 'bg-white text-school-dark border border-slate-200' }}">Draft</a>
        <a href="{{ route('admin.modules.index', ['status' => 'published']) }}" class="rounded-lg px-3 py-1.5 {{ $statusFilter === 'published' ? 'bg-school-dark text-white' : 'bg-white text-school-dark border border-slate-200' }}">Published</a>
        <a href="{{ route('admin.modules.index', ['status' => 'archived']) }}" class="rounded-lg px-3 py-1.5 {{ $statusFilter === 'archived' ? 'bg-school-dark text-white' : 'bg-white text-school-dark border border-slate-200' }}">Archived</a>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-school-surface text-xs uppercase tracking-wide text-school-muted">
                <tr>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Opens (WIB)</th>
                    <th class="px-4 py-3">Closes (WIB)</th>
                    <th class="px-4 py-3">BE/FE</th>
                    <th class="px-4 py-3">Ver.</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($modules as $module)
                    <tr>
                        <td class="px-4 py-3 font-medium text-school-dark">{{ $module->title }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ match ($module->status) {
                                \App\Enums\ModuleStatus::Published => 'bg-emerald-100 text-emerald-800',
                                \App\Enums\ModuleStatus::Archived => 'bg-amber-100 text-amber-800',
                                default => 'bg-slate-100 text-slate-700',
                            } }}">
                                {{ ucfirst($module->status->value) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-school-muted">
                            {{ $module->opens_at?->copy()->timezone($displayTimezone)->format('d M Y H:i') ?? 'Not scheduled' }}
                        </td>
                        <td class="px-4 py-3 text-school-muted">
                            {{ $module->closes_at?->copy()->timezone($displayTimezone)->format('d M Y H:i') ?? 'Not scheduled' }}
                        </td>
                        <td class="px-4 py-3 tabular-nums text-school-muted">{{ $module->backend_weight }}/{{ $module->frontend_weight }}</td>
                        <td class="px-4 py-3 tabular-nums text-school-muted">v{{ $module->version }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('admin.modules.edit', $module) }}" class="rounded border border-slate-300 px-2.5 py-1 text-xs font-medium text-school-dark hover:bg-school-surface">
                                    Edit
                                </a>
                                @if ($module->status === \App\Enums\ModuleStatus::Draft)
                                    <form method="POST" action="{{ route('admin.modules.publish', $module) }}">
                                        @csrf
                                        <button type="submit" class="rounded border border-emerald-300 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-900 hover:bg-emerald-100">
                                            Publish
                                        </button>
                                    </form>
                                @endif
                                @if ($module->status !== \App\Enums\ModuleStatus::Archived)
                                    <form method="POST" action="{{ route('admin.modules.archive', $module) }}">
                                        @csrf
                                        <button type="submit" class="rounded border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-900 hover:bg-amber-100">
                                            Archive
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-school-muted">No modules yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endcomponent
