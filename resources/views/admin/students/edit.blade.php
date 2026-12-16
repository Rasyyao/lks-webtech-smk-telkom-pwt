@component('layouts.admin', ['title' => 'Edit Student'])
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-school-dark">Edit Student</h1>
            <p class="mt-1 text-sm text-school-muted">Code version: v{{ $student->code_version }}</p>
        </div>
        <form method="POST" action="{{ route('admin.students.replace-code', $student) }}">
            @csrf
            <button type="submit" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-900 hover:bg-amber-100">
                Replace access code
            </button>
        </form>
    </div>

    <form method="POST" action="{{ route('admin.students.update', $student) }}" class="max-w-lg space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @method('PUT')

        <div>
            <label for="name" class="block text-sm font-medium text-school-dark">Name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $student->name) }}"
                required
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none"
            >
        </div>

        <label class="flex items-center gap-2 text-sm text-school-dark">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $student->is_active)) class="rounded border-slate-300">
            Active
        </label>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark">
                Save changes
            </button>
            <a href="{{ route('admin.students.index') }}" class="text-sm text-school-muted hover:text-school-dark">Back</a>
        </div>
    </form>
@endcomponent
