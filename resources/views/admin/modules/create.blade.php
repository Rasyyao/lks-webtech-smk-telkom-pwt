@component('layouts.admin', ['title' => 'New Module'])
    <div class="border-b border-school-border pb-6">
        <a href="{{ route('admin.modules.index') }}" class="text-xs font-medium text-school-muted hover:text-school-dark">&larr; Back to modules</a>
        <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-school-dark">New Module</h1>
        <p class="mt-1 text-sm text-school-muted">Configure module details, schedule in Asia/Jakarta (WIB), and attach the Soal PDF (with frontend design), Media ZIP package, and grader database dump.</p>
    </div>

    <form method="POST" action="{{ route('admin.modules.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <div class="grid gap-6 xl:grid-cols-12 xl:items-start">
            <section class="space-y-5 rounded-lg border border-school-border bg-white p-6 xl:col-span-7">
                <div>
                    <h2 class="text-sm font-semibold text-school-dark">Module Details &amp; Schedule</h2>
                    <p class="mt-0.5 text-xs text-school-muted">Backend and frontend weights must total 100. Times use Asia/Jakarta (WIB).</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="title" class="block text-sm font-medium text-school-dark">Title</label>
                        <input id="title" name="title" type="text" value="{{ old('title') }}" required placeholder="Module title" class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark">
                    </div>
                    <div>
                        <label for="slug" class="block text-sm font-medium text-school-dark">Slug (optional)</label>
                        <input id="slug" name="slug" type="text" value="{{ old('slug') }}" placeholder="module-01" class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark">
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-school-dark">Description</label>
                    <textarea id="description" name="description" rows="4" placeholder="Summary shown to students when the module opens." class="mt-1.5 block w-full rounded-md border border-school-border bg-white px-3.5 py-2.5 text-sm text-school-dark">{{ old('description') }}</textarea>
                </div>

                <div class="grid gap-5 sm:grid-cols-3">
                    <div>
                        <label for="status" class="block text-sm font-medium text-school-dark">Status</label>
                        <select id="status" name="status" class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', 'draft') === $status->value)>{{ ucfirst($status->value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="opens_at" class="block text-sm font-medium text-school-dark">Opens at (WIB)</label>
                        <input id="opens_at" name="opens_at" type="datetime-local" value="{{ old('opens_at') }}" class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    </div>
                    <div>
                        <label for="closes_at" class="block text-sm font-medium text-school-dark">Closes at (WIB)</label>
                        <input id="closes_at" name="closes_at" type="datetime-local" value="{{ old('closes_at') }}" class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3 py-2 text-sm text-school-dark">
                    </div>
                </div>

                <div class="grid gap-5 border-t border-school-border pt-5 sm:grid-cols-2">
                    <div>
                        <label for="backend_weight" class="block text-sm font-medium text-school-dark">Backend weight (%)</label>
                        <input id="backend_weight" name="backend_weight" type="number" min="0" max="100" value="{{ old('backend_weight', 50) }}" required class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm tabular-nums text-school-dark">
                    </div>
                    <div>
                        <label for="frontend_weight" class="block text-sm font-medium text-school-dark">Frontend weight (%)</label>
                        <input id="frontend_weight" name="frontend_weight" type="number" min="0" max="100" value="{{ old('frontend_weight', 50) }}" required class="mt-1.5 block min-h-11 w-full rounded-md border border-school-border bg-white px-3.5 py-2 text-sm tabular-nums text-school-dark">
                    </div>
                </div>
            </section>

            <section class="space-y-4 rounded-lg border border-school-border bg-white p-6 xl:col-span-5">
                <div>
                    <h2 class="text-sm font-semibold text-school-dark">Module Files (Optional, max 50 MB each)</h2>
                    <p class="mt-0.5 text-xs text-school-muted">Stored privately and unlocked automatically once the module opens.</p>
                </div>

                @if (\App\Support\UploadDiagnostics::isBelowRecommendedLimit())
                    <div class="rounded-md border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-950">
                        <p class="font-semibold">{{ \App\Support\UploadDiagnostics::serverLimitsSummary() }}</p>
                        <p class="mt-0.5 text-amber-900">Files larger than PHP's limit will be rejected until you raise <code class="font-mono">upload_max_filesize</code> and <code class="font-mono">post_max_size</code> in <code class="font-mono">php.ini</code>.</p>
                    </div>
                @endif

                <div class="space-y-4">
                    <div>
                        <label for="soal_file" class="block text-xs font-semibold text-school-dark">Soal &amp; Frontend Design (PDF)</label>
                        <p class="mt-0.5 text-xs text-school-muted">Complete task brief, API spec, ERD, and frontend UI design screenshots (.pdf)</p>
                        <input id="soal_file" name="soal_file" type="file" accept=".pdf,application/pdf" class="mt-1.5 block min-h-11 w-full rounded-md border border-dashed border-school-border bg-school-subtle px-3 py-2 text-xs text-school-dark file:mr-3 file:rounded file:border-0 file:bg-school-dark file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        @error('soal_file')
                            <p class="mt-1.5 text-xs font-medium text-school-primary">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="media_file" class="block text-xs font-semibold text-school-dark">Media Package (ZIP)</label>
                        <p class="mt-0.5 text-xs text-school-muted">Student media bundle containing starter template, db-dump.sql, db-diagram, Postman collection, and assets (.zip)</p>
                        <input id="media_file" name="media_file" type="file" accept=".zip,application/zip" class="mt-1.5 block min-h-11 w-full rounded-md border border-dashed border-school-border bg-school-subtle px-3 py-2 text-xs text-school-dark file:mr-3 file:rounded file:border-0 file:bg-school-dark file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        @error('media_file')
                            <p class="mt-1.5 text-xs font-medium text-school-primary">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="dump_file" class="block text-xs font-semibold text-school-dark">Database Dump for Grader (.sql / .dump)</label>
                        <p class="mt-0.5 text-xs text-school-muted">Raw SQL dump used by the automated grader to reset grading_db before each run</p>
                        <input id="dump_file" name="dump_file" type="file" accept=".sql,.dump,.txt" class="mt-1.5 block min-h-11 w-full rounded-md border border-dashed border-school-border bg-school-subtle px-3 py-2 text-xs text-school-dark file:mr-3 file:rounded file:border-0 file:bg-school-dark file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        @error('dump_file')
                            <p class="mt-1.5 text-xs font-medium text-school-primary">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="public_collection_file" class="block text-xs font-semibold text-school-dark">Postman Collection for Students (JSON)</label>
                        <p class="mt-0.5 text-xs text-school-muted">Public Postman v2.1 collection students can download, import into Postman, and run directly</p>
                        <input id="public_collection_file" name="public_collection_file" type="file" accept=".json,application/json" class="mt-1.5 block min-h-11 w-full rounded-md border border-dashed border-school-border bg-school-subtle px-3 py-2 text-xs text-school-dark file:mr-3 file:rounded file:border-0 file:bg-school-dark file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        @error('public_collection_file')
                            <p class="mt-1.5 text-xs font-medium text-school-primary">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-school-border bg-white px-6 py-4">
            <p class="text-xs text-school-muted">After creating the module, you can import private grading suites (Postman collection &amp; Playwright spec) and run a module check.</p>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.modules.index') }}" class="inline-flex min-h-11 items-center rounded-md border border-school-border bg-white px-4 py-2 text-sm font-medium text-school-dark hover:bg-school-subtle">
                    Cancel
                </a>
                <button type="submit" class="inline-flex min-h-11 items-center rounded-md bg-school-primary px-6 py-2 text-sm font-semibold text-white hover:bg-school-primary-dark">
                    Create module
                </button>
            </div>
        </div>
    </form>
@endcomponent
