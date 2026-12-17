@component('layouts.admin', ['title' => 'Edit Module'])
    <div class="flex flex-col gap-4 border-b border-school-border pb-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <a href="{{ route('admin.modules.index') }}" class="text-xs font-medium text-school-muted hover:text-school-dark">Back to modules</a>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-school-dark">{{ $module->title }}</h1>
            <p class="mt-1 text-sm text-school-muted">
                Version v{{ $module->version }}, Status: {{ ucfirst($module->status->value) }}
                @if ($module->checked_version === $module->version)
                    (Module check passed)
                @else
                    (Module check required before publishing)
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2.5">
            @if ($latestCheck !== null)
                <a
                    href="{{ route('admin.worker.index', ['run' => $latestCheck->id]) }}"
                    class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-school-subtle px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-surface"
                >
                    Track check #{{ $latestCheck->id }} ({{ str_replace('_', ' ', $latestCheck->status->value) }})
                </a>
            @endif
            <form method="POST" action="{{ route('admin.modules.check', $module) }}">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-subtle">
                    Check module
                </button>
            </form>
            @if ($module->status === \App\Enums\ModuleStatus::Draft)
                <form method="POST" action="{{ route('admin.modules.publish', $module) }}" data-confirm="Publish {{ $module->title }} now?" data-confirm-title="Publish module" data-confirm-button="Publish" data-confirm-tone="dark">
                    @csrf
                    <button
                        type="submit"
                        @disabled(! $readiness['can_publish'])
                        class="inline-flex min-h-11 items-center rounded-md border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-900 hover:bg-emerald-100 disabled:opacity-50"
                    >
                        Publish
                    </button>
                </form>
            @endif
            @if ($module->status !== \App\Enums\ModuleStatus::Archived)
                <form method="POST" action="{{ route('admin.modules.archive', $module) }}" data-confirm="Archive {{ $module->title }}? Students will no longer see it as open." data-confirm-title="Archive module" data-confirm-button="Archive" data-confirm-tone="danger">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-md border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-950 hover:bg-amber-100">
                        Archive
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Publish Readiness & Latest Check Checklist --}}
    <section class="overflow-hidden rounded-lg border border-school-border bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-school-border {{ $readiness['can_publish'] || $readiness['is_published'] ? 'bg-emerald-50/70' : 'bg-school-subtle' }} px-6 py-4">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-sm font-bold text-school-dark">Publish Readiness (v{{ $readiness['version'] }})</h2>
                @if ($readiness['is_published'])
                    <span class="rounded border border-emerald-300 bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-900">Published</span>
                @elseif ($readiness['can_publish'])
                    <span class="rounded border border-emerald-300 bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-900">All checks passed, ready to publish</span>
                @else
                    <span class="rounded border border-amber-300 bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-950">
                        {{ count($readiness['blockers']) }} requirement(s) pending
                    </span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($latestCheck !== null)
                    <a
                        href="{{ route('admin.worker.index', ['run' => $latestCheck->id]) }}"
                        class="inline-flex min-h-9 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-semibold text-school-dark hover:bg-school-surface"
                    >
                        Inspect check #{{ $latestCheck->id }} results
                    </a>
                @endif
                <a
                    href="{{ route('admin.event-settings.edit') }}"
                    class="inline-flex min-h-9 items-center rounded-md border border-school-border bg-white px-3 py-1.5 text-xs font-semibold text-school-dark hover:bg-school-surface"
                >
                    Event settings
                </a>
            </div>
        </div>

        <ul class="grid divide-y divide-school-border sm:grid-cols-2 lg:grid-cols-5 lg:divide-x lg:divide-y-0">
            @foreach ($readiness['checks'] as $rCheck)
                <li class="flex items-start gap-2.5 px-5 py-4 text-xs">
                    <span class="mt-0.5 shrink-0 font-bold {{ $rCheck['passed'] ? 'text-emerald-700' : 'text-school-primary' }}" aria-hidden="true">
                        {{ $rCheck['passed'] ? '✓' : '✗' }}
                    </span>
                    <div class="min-w-0">
                        <p class="font-semibold text-school-dark">{{ $rCheck['label'] }}</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-school-muted">{{ $rCheck['detail'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($readiness['playwright_missing'])
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-amber-200 bg-amber-50 px-6 py-3.5 text-xs text-amber-950">
                <p>
                    <strong>Playwright is not installed in grader/.</strong> Run this once to enable automated frontend &amp; connection checks, then click <strong>Check module</strong>:
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <code id="edit-pw-install-cmd" class="rounded border border-amber-300 bg-white px-2.5 py-1.5 font-mono text-[11px] font-semibold text-school-dark">cd grader &amp;&amp; npm install @playwright/test &amp;&amp; npx playwright install chromium</code>
                    <button
                        type="button"
                        data-copy-target="edit-pw-install-cmd"
                        class="inline-flex min-h-9 items-center rounded-md bg-school-dark px-3 py-1.5 text-xs font-semibold text-white hover:bg-school-primary"
                    >
                        Copy
                    </button>
                </div>
            </div>
        @endif
    </section>

    <form method="POST" action="{{ route('admin.modules.update', $module) }}" class="space-y-5 rounded-lg border border-school-border bg-white p-6">
        @csrf
        @method('PUT')

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <label for="title" class="block text-sm font-medium text-school-dark">Title</label>
                <input id="title" name="title" type="text" value="{{ old('title', $module->title) }}" required class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark">
            </div>
            <div class="lg:col-span-4">
                <label for="slug" class="block text-sm font-medium text-school-dark">Slug</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $module->slug) }}" required class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark">
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <label for="status" class="block text-sm font-medium text-school-dark">Status</label>
                <select id="status" name="status" class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $module->status->value) === $status->value)>{{ ucfirst($status->value) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-school-dark">Description</label>
            <textarea id="description" name="description" rows="3" class="mt-1.5 block w-full rounded-md border border-school-border bg-white px-3.5 py-2.5 text-sm text-school-dark">{{ old('description', $module->description) }}</textarea>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="opens_at" class="block text-sm font-medium text-school-dark">Opens at (WIB)</label>
                <input id="opens_at" name="opens_at" type="datetime-local" value="{{ old('opens_at', $module->opens_at?->copy()->timezone($displayTimezone)->format('Y-m-d\TH:i')) }}" class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
            </div>
            <div>
                <label for="closes_at" class="block text-sm font-medium text-school-dark">Closes at (WIB)</label>
                <input id="closes_at" name="closes_at" type="datetime-local" value="{{ old('closes_at', $module->closes_at?->copy()->timezone($displayTimezone)->format('Y-m-d\TH:i')) }}" class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
            </div>
            <div>
                <label for="backend_weight" class="block text-sm font-medium text-school-dark">Backend weight (%)</label>
                <input id="backend_weight" name="backend_weight" type="number" min="0" max="100" value="{{ old('backend_weight', $module->backend_weight) }}" required class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm tabular-nums text-school-dark">
            </div>
            <div>
                <label for="frontend_weight" class="block text-sm font-medium text-school-dark">Frontend weight (%)</label>
                <input id="frontend_weight" name="frontend_weight" type="number" min="0" max="100" value="{{ old('frontend_weight', $module->frontend_weight) }}" required class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm tabular-nums text-school-dark">
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-school-border pt-4">
            <a href="{{ route('admin.modules.index') }}" class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-subtle">Back</a>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-md bg-school-primary px-6 py-2 text-sm font-semibold text-white hover:bg-school-primary-dark">
                Save module
            </button>
        </div>
    </form>

    <section id="module-files" class="overflow-hidden rounded-lg border border-school-border bg-white">
        <div class="border-b border-school-border px-6 py-4">
            <h2 class="text-base font-semibold text-school-dark">Module Files &amp; Student Materials</h2>
            <p class="mt-0.5 text-xs text-school-muted">
                Stored on the private disk. Student materials (Soal &amp; Design PDF, Media Package ZIP containing template/dump/Postman collection/assets, Database Dump) unlock automatically once the module opens. Private grading files are never downloadable by students.
            </p>

            @php
                $attachedTypes = $module->files->pluck('type')->all();
            @endphp
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach (\App\Enums\ModuleFileType::publicCases() as $publicType)
                    @php
                        $isAttached = in_array($publicType, $attachedTypes, true);
                    @endphp
                    <span class="inline-flex items-center gap-1.5 rounded border px-2.5 py-1 text-xs font-medium {{ $isAttached ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-school-border bg-school-subtle text-school-muted' }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $isAttached ? 'bg-emerald-600' : 'bg-school-border' }}" aria-hidden="true"></span>
                        {{ $publicType->label() }}
                    </span>
                @endforeach
            </div>
        </div>

        <form method="POST" action="{{ route('admin.modules.files.store', $module) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-4 border-b border-school-border bg-school-subtle px-6 py-4">
            @csrf
            <div class="min-w-[220px]">
                <label for="type" class="block text-xs font-medium text-school-dark">File type</label>
                <select id="type" name="type" required class="mt-1 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    <optgroup label="Student Materials (Public when open)">
                        @foreach (\App\Enums\ModuleFileType::publicCases() as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Grading &amp; Reference (Private)">
                        @foreach (\App\Enums\ModuleFileType::privateCases() as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div class="min-w-[220px] flex-1">
                <label for="file" class="block text-xs font-medium text-school-dark">File (PDF, .sql, .dump, .zip, JSON; max 50 MB &middot; {{ \App\Support\UploadDiagnostics::serverLimitsSummary() }})</label>
                <input id="file" name="file" type="file" required class="mt-1 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                @error('file')
                    <p class="mt-1 text-xs font-medium text-school-primary">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-md bg-school-dark px-5 py-2 text-sm font-semibold text-white hover:bg-school-primary">
                Upload file
            </button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-school-border text-left text-sm">
                <thead class="bg-school-subtle text-xs font-medium text-school-muted">
                    <tr>
                        <th class="px-6 py-3">Type</th>
                        <th class="px-4 py-3">Visibility</th>
                        <th class="px-4 py-3">File Name</th>
                        <th class="px-4 py-3">Uploaded (WIB)</th>
                        <th class="px-6 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-school-border">
                    @forelse ($module->files as $file)
                        <tr class="hover:bg-school-subtle">
                            <td class="px-6 py-3.5 text-xs font-semibold text-school-dark">{{ $file->type->label() }}</td>
                            <td class="px-4 py-3.5">
                                @if ($file->type->isPublic())
                                    <span class="inline-flex rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-900">Public when open</span>
                                @else
                                    <span class="inline-flex rounded border border-school-border bg-school-subtle px-2 py-0.5 text-xs font-medium text-school-muted">Private</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-school-dark">{{ $file->original_name }}</td>
                            <td class="px-4 py-3.5 text-xs tabular-nums text-school-muted">{{ $file->created_at?->copy()->timezone($displayTimezone)->format('d M Y, H:i') }}</td>
                            <td class="px-6 py-3.5 text-right">
                                <div class="inline-flex items-center gap-3">
                                    @if (in_array($file->type, [\App\Enums\ModuleFileType::ReferenceBackend, \App\Enums\ModuleFileType::ReferenceFrontend], true))
                                        <a
                                            href="{{ route('admin.modules.reference-code', ['module' => $module, 'part' => $file->type === \App\Enums\ModuleFileType::ReferenceFrontend ? 'frontend' : 'backend']) }}"
                                            class="inline-flex min-h-10 items-center text-xs font-semibold text-school-dark underline underline-offset-2 hover:text-school-primary"
                                        >
                                            Review code
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.modules.files.download', [$module, $file]) }}" class="inline-flex min-h-10 items-center text-xs font-semibold text-school-dark hover:text-school-primary">
                                        Download
                                    </a>
                                    <form method="POST" action="{{ route('admin.modules.files.destroy', [$module, $file]) }}" data-confirm="Delete {{ $file->original_name }} from this module?" data-confirm-title="Delete file" data-confirm-button="Delete" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-10 items-center text-xs font-semibold text-school-primary hover:text-school-primary-dark">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-xs text-school-muted">No files uploaded yet. Attach the Soal &amp; Design PDF, Media Package ZIP, or Database Dump above.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-lg border border-school-border bg-white">
        <div class="border-b border-school-border px-6 py-4">
            <h2 class="text-base font-semibold text-school-dark">Test Suites &amp; Item Weights</h2>
            <p class="mt-0.5 text-xs text-school-muted">
                @if ($module->checked_version === $module->version)
                    Module check passed for v{{ $module->version }}. Ready to publish.
                @else
                    Module check required for v{{ $module->version }} before publishing.
                @endif
            </p>
        </div>

        <div class="grid gap-6 border-b border-school-border bg-school-subtle p-6 lg:grid-cols-2 lg:items-start">
            <form method="POST" action="{{ route('admin.modules.import-collection', $module) }}" enctype="multipart/form-data" class="space-y-2.5">
                @csrf
                <div class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[180px] flex-1">
                        <label for="collection" class="block text-xs font-medium text-school-dark">Postman v2.1 Collection (JSON)</label>
                        <input id="collection" name="collection" type="file" accept=".json,application/json" required class="mt-1 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    </div>
                    <button type="submit" class="inline-flex min-h-11 shrink-0 items-center rounded-md bg-school-dark px-4 py-2 text-xs font-semibold text-white hover:bg-school-primary">
                        Import collection
                    </button>
                </div>
                <label class="flex items-center gap-2 text-xs text-school-muted">
                    <input type="checkbox" name="publish_for_students" value="1" checked class="h-4 w-4 rounded border-school-border">
                    <span>Also publish student-ready Postman collection (keeps requests &amp; bodies, strips grading scripts)</span>
                </label>
            </form>

            <form method="POST" action="{{ route('admin.modules.import-spec', $module) }}" enctype="multipart/form-data" class="space-y-2.5">
                @csrf
                <div class="flex flex-wrap items-end gap-3">
                    <div class="min-w-[180px] flex-1">
                        <label for="spec" class="block text-xs font-medium text-school-dark">Playwright Spec (.spec.ts / .spec.js)</label>
                        <input id="spec" name="spec" type="file" accept=".ts,.js" required class="mt-1 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    </div>
                    <button type="submit" class="inline-flex min-h-11 shrink-0 items-center rounded-md bg-school-dark px-4 py-2 text-xs font-semibold text-white hover:bg-school-primary">
                        Import spec
                    </button>
                </div>
                <p class="text-xs text-school-muted">Private Playwright spec with [F#] frontend tests and [C#] @connection tests.</p>
            </form>
        </div>

        @if ($module->testItems->isNotEmpty())
            <form method="POST" action="{{ route('admin.modules.test-items.update', $module) }}">
                @csrf
                @method('PUT')
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-school-border text-left text-sm">
                        <thead class="bg-school-subtle text-xs font-medium text-school-muted">
                            <tr>
                                <th class="px-6 py-3">Code</th>
                                <th class="px-4 py-3">Part</th>
                                <th class="px-4 py-3">Name</th>
                                <th class="px-4 py-3">Expected</th>
                                <th class="px-4 py-3">Weight</th>
                                <th class="px-6 py-3">Hint</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-school-border">
                            @foreach ($module->testItems as $item)
                                <tr>
                                    <td class="px-6 py-3 font-mono text-xs font-semibold text-school-dark">{{ $item->code }}</td>
                                    <td class="px-4 py-3 text-xs text-school-muted">{{ ucfirst($item->part->value) }}</td>
                                    <td class="px-4 py-3 text-school-dark">{{ $item->name }}</td>
                                    <td class="px-4 py-3 tabular-nums text-school-muted">{{ $item->expected_checks ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            aria-label="Weight for {{ $item->code }}"
                                            name="items[{{ $item->id }}][weight]"
                                            value="{{ old("items.{$item->id}.weight", $item->weight) }}"
                                            class="min-h-10 w-24 rounded-md border border-school-border bg-white px-2.5 py-1 text-sm text-school-dark"
                                        >
                                    </td>
                                    <td class="px-6 py-3">
                                        <input
                                            type="text"
                                            aria-label="Hint for {{ $item->code }}"
                                            name="items[{{ $item->id }}][hint]"
                                            value="{{ old("items.{$item->id}.hint", $item->hint) }}"
                                            placeholder="Hint shown when this item fails"
                                            class="min-h-10 w-full rounded-md border border-school-border bg-white px-2.5 py-1 text-sm text-school-dark"
                                        >
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-school-border px-6 py-4">
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-md bg-school-primary px-5 py-2 text-sm font-semibold text-white hover:bg-school-primary-dark">
                        Save weights and hints
                    </button>
                </div>
            </form>
        @else
            <p class="px-6 py-6 text-center text-xs text-school-muted">Import a Postman collection or Playwright spec above to configure test item weights.</p>
        @endif
    </section>
@endcomponent
