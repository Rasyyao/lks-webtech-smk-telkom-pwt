@component('layouts.admin', ['title' => 'Students'])
    <div class="flex flex-col gap-4 border-b border-school-border pb-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-school-dark">Students</h1>
            <p class="mt-1 text-sm text-school-muted">Create student records, replace lost access codes, or deactivate inactive participants.</p>
        </div>
        <a
            href="{{ route('admin.students.create') }}"
            class="inline-flex min-h-11 items-center rounded-md bg-school-primary px-4 py-2 text-sm font-semibold text-white hover:bg-school-primary-dark"
        >
            Add student
        </a>
    </div>

    <div class="flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.students.index') }}" class="inline-flex min-h-10 items-center rounded-md px-3.5 py-1.5 font-medium {{ $statusFilter === null ? 'bg-school-dark text-white' : 'border border-school-border bg-white text-school-dark hover:bg-school-subtle' }}">All</a>
        <a href="{{ route('admin.students.index', ['status' => 'active']) }}" class="inline-flex min-h-10 items-center rounded-md px-3.5 py-1.5 font-medium {{ $statusFilter === 'active' ? 'bg-school-dark text-white' : 'border border-school-border bg-white text-school-dark hover:bg-school-subtle' }}">Active</a>
        <a href="{{ route('admin.students.index', ['status' => 'inactive']) }}" class="inline-flex min-h-10 items-center rounded-md px-3.5 py-1.5 font-medium {{ $statusFilter === 'inactive' ? 'bg-school-dark text-white' : 'border border-school-border bg-white text-school-dark hover:bg-school-subtle' }}">Inactive</a>
    </div>

    <div class="overflow-x-auto rounded-lg border border-school-border bg-white">
        <table class="min-w-full divide-y divide-school-border text-left text-sm">
            <thead class="bg-school-subtle text-xs font-medium text-school-muted">
                <tr>
                    <th class="px-6 py-3.5">Name</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-4 py-3.5">Code Version</th>
                    <th class="px-4 py-3.5">Created (WIB)</th>
                    <th class="px-6 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-school-border">
                @forelse ($students as $student)
                    <tr class="hover:bg-school-subtle">
                        <td class="px-6 py-4 font-medium text-school-dark">{{ $student->name }}</td>
                        <td class="px-4 py-4">
                            @if ($student->is_active)
                                <span class="inline-flex rounded bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-900 ring-1 ring-inset ring-emerald-200">Active</span>
                            @else
                                <span class="inline-flex rounded bg-school-surface px-2 py-0.5 text-xs font-medium text-school-muted ring-1 ring-inset ring-school-border">Inactive</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 tabular-nums text-school-muted">v{{ $student->code_version }}</td>
                        <td class="px-4 py-4 tabular-nums text-school-muted">
                            {{ $student->created_at?->copy()->timezone($displayTimezone)->format('d M Y, H:i') }}
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                <a href="{{ route('admin.students.edit', $student) }}" class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-medium text-school-dark hover:bg-school-surface">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('admin.students.replace-code', $student) }}" data-confirm="Generate a new access code for {{ $student->name }}? Their previous code will stop working immediately." data-confirm-title="Replace access code" data-confirm-button="Replace code" data-confirm-tone="danger">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-10 items-center rounded-md border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-950 hover:bg-amber-100">
                                        Replace code
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.students.toggle-active', $student) }}" data-confirm="{{ $student->is_active ? 'Deactivate '.$student->name.'? They will not be able to submit until reactivated.' : 'Reactivate '.$student->name.' so they can submit again?' }}" data-confirm-title="{{ $student->is_active ? 'Deactivate student' : 'Activate student' }}" data-confirm-button="{{ $student->is_active ? 'Deactivate' : 'Activate' }}" data-confirm-tone="{{ $student->is_active ? 'danger' : 'dark' }}">
                                    @csrf
                                    <button type="submit" class="inline-flex min-h-10 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-medium text-school-dark hover:bg-school-surface">
                                        {{ $student->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center">
                            <p class="text-sm font-medium text-school-dark">No students found.</p>
                            <p class="mt-1 text-xs text-school-muted">Add a student to generate their personal 8-character access code.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endcomponent
