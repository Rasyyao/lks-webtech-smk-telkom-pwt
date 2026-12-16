@component('layouts.admin', ['title' => 'Add Student'])
    <div>
        <h1 class="text-2xl font-bold text-school-dark">Add Student</h1>
        <p class="mt-1 text-sm text-school-muted">A random 8-character access code will be generated and shown once.</p>
    </div>

    <form method="POST" action="{{ route('admin.students.store') }}" class="max-w-lg space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-school-dark">Name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                required
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none"
            >
        </div>

        <label class="flex items-center gap-2 text-sm text-school-dark">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-slate-300">
            Active
        </label>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark">
                Create student
            </button>
            <a href="{{ route('admin.students.index') }}" class="text-sm text-school-muted hover:text-school-dark">Cancel</a>
        </div>
    </form>
@endcomponent
