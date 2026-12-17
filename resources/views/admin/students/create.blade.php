@component('layouts.admin', ['title' => 'Add Student'])
    <div class="border-b border-school-border pb-6">
        <a href="{{ route('admin.students.index') }}" class="text-xs font-medium text-school-muted hover:text-school-dark">&larr; Back to students</a>
        <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-school-dark">Add Student</h1>
        <p class="mt-1 text-sm text-school-muted">Register a student and generate a one-time 8-character personal access code.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">
        <form method="POST" action="{{ route('admin.students.store') }}" class="space-y-5 rounded-lg border border-school-border bg-white p-6 lg:col-span-7">
            @csrf

            <div>
                <h2 class="text-sm font-semibold text-school-dark">Student Profile</h2>
                <p class="mt-0.5 text-xs text-school-muted">Students sign in with their access code only; no email or password is required.</p>
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-school-dark">Student name</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    required
                    placeholder="Full name"
                    class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                >
            </div>

            <label class="flex min-h-11 items-center gap-2.5 rounded-md border border-school-border bg-school-subtle px-4 py-2.5 text-sm text-school-dark">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="h-4 w-4 rounded border-school-border">
                <span>Active (allowed to submit work and view personal dashboard)</span>
            </label>

            <div class="flex items-center justify-end gap-3 border-t border-school-border pt-5">
                <a href="{{ route('admin.students.index') }}" class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-subtle">
                    Cancel
                </a>
                <button type="submit" class="inline-flex min-h-11 items-center rounded-md bg-school-primary px-6 py-2 text-sm font-semibold text-white hover:bg-school-primary-dark">
                    Create student
                </button>
            </div>
        </form>

        <aside class="rounded-lg border border-school-border bg-white p-6 lg:col-span-5">
            <h2 class="text-sm font-semibold text-school-dark">Access Code Security</h2>
            <dl class="mt-4 space-y-4 text-xs leading-relaxed">
                <div class="border-b border-school-border pb-4">
                    <dt class="font-semibold text-school-dark">Shown once on creation</dt>
                    <dd class="mt-1 text-school-muted">Copy the generated 8-character code right after saving and share it privately with the student.</dd>
                </div>
                <div class="border-b border-school-border pb-4">
                    <dt class="font-semibold text-school-dark">Hashed storage</dt>
                    <dd class="mt-1 text-school-muted">Only the HMAC-SHA256 hash is stored in the database. Plaintext codes cannot be retrieved later.</dd>
                </div>
                <div>
                    <dt class="font-semibold text-school-dark">Instant replacement</dt>
                    <dd class="mt-1 text-school-muted">If a student loses or leaks their code, generate a replacement anytime from the Edit Student page.</dd>
                </div>
            </dl>
        </aside>
    </div>
@endcomponent
