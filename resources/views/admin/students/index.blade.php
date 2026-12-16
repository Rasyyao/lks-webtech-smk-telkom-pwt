@component('layouts.admin', ['title' => 'Students'])
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-school-dark">Students</h1>
            <p class="mt-1 text-sm text-school-muted">Manage student access codes and active status.</p>
        </div>
        <a
            href="{{ route('admin.students.create') }}"
            class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark"
        >
            Add student
        </a>
    </div>

    <div class="flex gap-2 text-sm">
        <a href="{{ route('admin.students.index') }}" class="rounded-lg px-3 py-1.5 {{ $statusFilter === null ? 'bg-school-dark text-white' : 'bg-white text-school-dark border border-slate-200' }}">All</a>
        <a href="{{ route('admin.students.index', ['status' => 'active']) }}" class="rounded-lg px-3 py-1.5 {{ $statusFilter === 'active' ? 'bg-school-dark text-white' : 'bg-white text-school-dark border border-slate-200' }}">Active</a>
        <a href="{{ route('admin.students.index', ['status' => 'inactive']) }}" class="rounded-lg px-3 py-1.5 {{ $statusFilter === 'inactive' ? 'bg-school-dark text-white' : 'bg-white text-school-dark border border-slate-200' }}">Inactive</a>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-school-surface text-xs uppercase tracking-wide text-school-muted">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Code Ver.</th>
                    <th class="px-4 py-3">Created (WIB)</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($students as $student)
                    <tr>
                        <td class="px-4 py-3 font-medium text-school-dark">{{ $student->name }}</td>
                        <td class="px-4 py-3">
                            @if ($student->is_active)
                                <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-800">Active</span>
                            @else
                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">Inactive</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 tabular-nums text-school-muted">v{{ $student->code_version }}</td>
                        <td class="px-4 py-3 text-school-muted">
                            {{ $student->created_at?->copy()->timezone($displayTimezone)->format('d M Y H:i') }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('admin.students.edit', $student) }}" class="rounded border border-slate-300 px-2.5 py-1 text-xs font-medium text-school-dark hover:bg-school-surface">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('admin.students.replace-code', $student) }}">
                                    @csrf
                                    <button type="submit" class="rounded border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-900 hover:bg-amber-100">
                                        Replace code
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.students.toggle-active', $student) }}">
                                    @csrf
                                    <button type="submit" class="rounded border border-slate-300 px-2.5 py-1 text-xs font-medium text-school-dark hover:bg-school-surface">
                                        {{ $student->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-school-muted">No students yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endcomponent
