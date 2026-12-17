@component('layouts.admin', ['title' => 'Edit Student'])
    <div class="border-b border-school-border pb-6">
        <a href="{{ route('admin.students.index') }}" class="text-xs font-medium text-school-muted hover:text-school-dark">&larr; Back to students</a>
        <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-school-dark">Edit Student: {{ $student->name }}</h1>
        <p class="mt-1 text-sm text-school-muted">Manage student profile status and access code rotation.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
        <form method="POST" action="{{ route('admin.students.update', $student) }}" class="space-y-5 rounded-lg border border-school-border bg-white p-6 lg:col-span-7">
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-sm font-semibold text-school-dark">Student Profile</h2>
                <p class="mt-0.5 text-xs text-school-muted">Deactivating a student blocks new uploads while preserving past submission records.</p>
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-school-dark">Student name</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $student->name) }}"
                    required
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                >
            </div>

            <label class="flex min-h-11 items-center gap-2.5 rounded-md border border-school-border bg-school-subtle px-4 py-2.5 text-sm text-school-dark">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $student->is_active)) class="h-4 w-4 rounded border-school-border">
                <span>Active (allowed to submit work and view personal dashboard)</span>
            </label>

            <div class="flex items-center justify-end gap-3 border-t border-school-border pt-5">
                <a href="{{ route('admin.students.index') }}" class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-subtle">
                    Back
                </a>
                <button type="submit" class="inline-flex min-h-11 items-center rounded-md bg-school-primary px-6 py-2 text-sm font-semibold text-white hover:bg-school-primary-dark">
                    Save changes
                </button>
            </div>
        </form>

        <aside class="space-y-5 rounded-lg border border-school-border bg-white p-6 lg:col-span-5">
            <div>
                <h2 class="text-sm font-semibold text-school-dark">Access Code &amp; Sessions</h2>
                <p class="mt-1 text-xs leading-relaxed text-school-muted">
                    Replacing the access code increments the code version and immediately signs the student out of all active browser sessions.
                </p>
            </div>

            <dl class="divide-y divide-school-border rounded-md border border-school-border bg-school-subtle text-xs">
                <div class="flex items-center justify-between px-4 py-3">
                    <dt class="text-school-muted">Current code version</dt>
                    <dd class="font-mono font-semibold text-school-dark">v{{ $student->code_version }}</dd>
                </div>
                <div class="flex items-center justify-between px-4 py-3">
                    <dt class="text-school-muted">Account status</dt>
                    <dd class="font-semibold {{ $student->is_active ? 'text-emerald-800' : 'text-school-muted' }}">
                        {{ $student->is_active ? 'Active' : 'Inactive' }}
                    </dd>
                </div>
            </dl>

            <form method="POST" action="{{ route('admin.students.replace-code', $student) }}" data-confirm="Generate a new access code for {{ $student->name }}? Their previous code will stop working immediately." data-confirm-title="Replace access code" data-confirm-button="Replace code" data-confirm-tone="danger">
                @csrf
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-950 hover:bg-amber-100">
                    Replace access code
                </button>
            </form>
        </aside>
    </div>
@endcomponent
