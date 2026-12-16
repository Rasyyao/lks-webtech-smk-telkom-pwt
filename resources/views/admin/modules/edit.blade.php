@component('layouts.admin', ['title' => 'Edit Module'])
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-school-dark">{{ $module->title }}</h1>
            <p class="mt-1 text-sm text-school-muted">Version v{{ $module->version }} · Status: {{ ucfirst($module->status->value) }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.modules.check', $module) }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-surface">
                    Check module
                </button>
            </form>
            @if ($module->status === \App\Enums\ModuleStatus::Draft)
                <form method="POST" action="{{ route('admin.modules.publish', $module) }}">
                    @csrf
                    <button
                        type="submit"
                        @disabled($module->checked_version !== $module->version)
                        class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-900 hover:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Publish
                    </button>
                </form>
            @endif
            @if ($module->status !== \App\Enums\ModuleStatus::Archived)
                <form method="POST" action="{{ route('admin.modules.archive', $module) }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-900 hover:bg-amber-100">
                        Archive
                    </button>
                </form>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('admin.modules.update', $module) }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="title" class="block text-sm font-medium text-school-dark">Title</label>
                <input id="title" name="title" type="text" value="{{ old('title', $module->title) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
            <div>
                <label for="slug" class="block text-sm font-medium text-school-dark">Slug</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $module->slug) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-school-dark">Description</label>
            <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">{{ old('description', $module->description) }}</textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="status" class="block text-sm font-medium text-school-dark">Status</label>
                <select id="status" name="status" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $module->status->value) === $status->value)>{{ ucfirst($status->value) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="opens_at" class="block text-sm font-medium text-school-dark">Opens at (WIB)</label>
                <input id="opens_at" name="opens_at" type="datetime-local" value="{{ old('opens_at', $module->opens_at?->copy()->timezone($displayTimezone)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
            <div>
                <label for="closes_at" class="block text-sm font-medium text-school-dark">Closes at (WIB)</label>
                <input id="closes_at" name="closes_at" type="datetime-local" value="{{ old('closes_at', $module->closes_at?->copy()->timezone($displayTimezone)->format('Y-m-d\TH:i')) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="backend_weight" class="block text-sm font-medium text-school-dark">Backend weight (%)</label>
                <input id="backend_weight" name="backend_weight" type="number" min="0" max="100" value="{{ old('backend_weight', $module->backend_weight) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
            <div>
                <label for="frontend_weight" class="block text-sm font-medium text-school-dark">Frontend weight (%)</label>
                <input id="frontend_weight" name="frontend_weight" type="number" min="0" max="100" value="{{ old('frontend_weight', $module->frontend_weight) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none">
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark">
                Save changes
            </button>
            <a href="{{ route('admin.modules.index') }}" class="text-sm text-school-muted hover:text-school-dark">Back</a>
        </div>
    </form>

    <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <div>
            <h2 class="text-lg font-semibold text-school-dark">Module Files</h2>
            <p class="text-xs text-school-muted">Stored on the private disk. Only soal, media, dump, and public_collection are downloadable once the module opens.</p>
        </div>

        <form method="POST" action="{{ route('admin.modules.files.store', $module) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="type" class="block text-xs font-medium text-school-dark">Type</label>
                <select id="type" name="type" required class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark">
                    @foreach ($fileTypes as $type)
                        <option value="{{ $type->value }}">{{ $type->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1">
                <label for="file" class="block text-xs font-medium text-school-dark">File (max 50 MB)</label>
                <input id="file" name="file" type="file" required class="mt-1 block w-full text-sm text-school-dark">
            </div>
            <button type="submit" class="rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white hover:bg-school-primary">
                Upload
            </button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-school-surface text-xs uppercase tracking-wide text-school-muted">
                    <tr>
                        <th class="px-3 py-2">Type</th>
                        <th class="px-3 py-2">File Name</th>
                        <th class="px-3 py-2">Uploaded (WIB)</th>
                        <th class="px-3 py-2 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($module->files as $file)
                        <tr>
                            <td class="px-3 py-2 font-mono text-xs text-school-dark">{{ $file->type->value }}</td>
                            <td class="px-3 py-2 text-school-dark">{{ $file->original_name }}</td>
                            <td class="px-3 py-2 text-school-muted">{{ $file->created_at?->copy()->timezone($displayTimezone)->format('d M Y H:i') }}</td>
                            <td class="px-3 py-2 text-right">
                                <form method="POST" action="{{ route('admin.modules.files.destroy', [$module, $file]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-school-primary hover:text-school-primary-dark">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-4 text-center text-school-muted">No files uploaded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold text-school-dark">Postman Collection &amp; Test Item Weights</h2>
                <p class="text-xs text-school-muted">
                    @if ($module->checked_version === $module->version)
                        Module check passed for v{{ $module->version }}. Ready to publish.
                    @else
                        Module check required for v{{ $module->version }} before publishing.
                    @endif
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.modules.import-collection', $module) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1">
                <label for="collection" class="block text-xs font-medium text-school-dark">Import Postman v2.1 Collection (JSON)</label>
                <input id="collection" name="collection" type="file" accept=".json,application/json" required class="mt-1 block w-full text-sm text-school-dark">
            </div>
            <button type="submit" class="rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white hover:bg-school-primary">
                Import collection
            </button>
        </form>

        <form method="POST" action="{{ route('admin.modules.import-spec', $module) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 border-t border-slate-200 pt-4">
            @csrf
            <div class="flex-1">
                <label for="spec" class="block text-xs font-medium text-school-dark">Import Playwright Spec (.spec.ts / .spec.js)</label>
                <input id="spec" name="spec" type="file" accept=".ts,.js" required class="mt-1 block w-full text-sm text-school-dark">
            </div>
            <button type="submit" class="rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white hover:bg-school-primary">
                Import spec
            </button>
        </form>

        @if ($module->testItems->isNotEmpty())
            <form method="POST" action="{{ route('admin.modules.test-items.update', $module) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-school-surface text-xs uppercase tracking-wide text-school-muted">
                            <tr>
                                <th class="px-3 py-2">Code</th>
                                <th class="px-3 py-2">Name</th>
                                <th class="px-3 py-2">Expected</th>
                                <th class="px-3 py-2">Weight</th>
                                <th class="px-3 py-2">Hint</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($module->testItems as $item)
                                <tr>
                                    <td class="px-3 py-2 font-mono text-xs font-semibold text-school-dark">{{ $item->code }}</td>
                                    <td class="px-3 py-2 text-school-dark">{{ $item->name }}</td>
                                    <td class="px-3 py-2 tabular-nums text-school-muted">{{ $item->expected_checks ?? '—' }}</td>
                                    <td class="px-3 py-2">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            name="items[{{ $item->id }}][weight]"
                                            value="{{ old("items.{$item->id}.weight", $item->weight) }}"
                                            class="w-24 rounded border border-slate-300 px-2 py-1 text-sm text-school-dark"
                                        >
                                    </td>
                                    <td class="px-3 py-2">
                                        <input
                                            type="text"
                                            name="items[{{ $item->id }}][hint]"
                                            value="{{ old("items.{$item->id}.hint", $item->hint) }}"
                                            placeholder="Optional hint on failure"
                                            class="w-full rounded border border-slate-300 px-2 py-1 text-sm text-school-dark"
                                        >
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark">
                    Save weights &amp; hints
                </button>
            </form>
        @endif
    </section>
@endcomponent
