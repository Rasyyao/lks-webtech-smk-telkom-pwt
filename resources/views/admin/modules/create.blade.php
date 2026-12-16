@component('layouts.admin', ['title' => 'New Module'])
    <div>
        <h1 class="text-2xl font-bold text-school-dark">New Module</h1>
        <p class="mt-1 text-sm text-school-muted">Enter schedule times in Asia/Jakarta (WIB). Weights must total 100.</p>
    </div>

    <form method="POST" action="{{ route('admin.modules.store') }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="title" class="block text-sm font-medium text-school-dark">Title</label>
                <input id="title" name="title" type="text" value="{{ old('title') }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
            <div>
                <label for="slug" class="block text-sm font-medium text-school-dark">Slug (optional)</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug') }}" placeholder="product-catalog" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-school-dark">Description</label>
            <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">{{ old('description') }}</textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="status" class="block text-sm font-medium text-school-dark">Status</label>
                <select id="status" name="status" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', 'draft') === $status->value)>{{ ucfirst($status->value) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="opens_at" class="block text-sm font-medium text-school-dark">Opens at (WIB)</label>
                <input id="opens_at" name="opens_at" type="datetime-local" value="{{ old('opens_at') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
            <div>
                <label for="closes_at" class="block text-sm font-medium text-school-dark">Closes at (WIB)</label>
                <input id="closes_at" name="closes_at" type="datetime-local" value="{{ old('closes_at') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="backend_weight" class="block text-sm font-medium text-school-dark">Backend weight (%)</label>
                <input id="backend_weight" name="backend_weight" type="number" min="0" max="100" value="{{ old('backend_weight', 50) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
            <div>
                <label for="frontend_weight" class="block text-sm font-medium text-school-dark">Frontend weight (%)</label>
                <input id="frontend_weight" name="frontend_weight" type="number" min="0" max="100" value="{{ old('frontend_weight', 50) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark">
                Create module
            </button>
            <a href="{{ route('admin.modules.index') }}" class="text-sm text-school-muted hover:text-school-dark">Cancel</a>
        </div>
    </form>
@endcomponent
