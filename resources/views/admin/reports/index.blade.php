@component('layouts.admin', ['title' => 'Reports'])
    <div>
        <h1 class="text-2xl font-bold text-school-dark">Reports</h1>
        <p class="mt-1 text-sm text-school-muted">Export one-student or all-students progress reports as CSV or PDF. Rankings appear only in all-students reports.</p>
    </div>

    <form method="GET" action="{{ route('admin.reports.csv') }}" class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="student_id" class="block text-sm font-medium text-school-dark">Student</label>
                <select id="student_id" name="student_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark">
                    <option value="">All students (includes ranking)</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="module_id" class="block text-sm font-medium text-school-dark">Module</label>
                <select id="module_id" name="module_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark">
                    <option value="">All published modules</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module->id }}">{{ $module->title }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="from" class="block text-sm font-medium text-school-dark">From date (WIB)</label>
                <input id="from" name="from" type="date" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark">
            </div>

            <div>
                <label for="to" class="block text-sm font-medium text-school-dark">To date (WIB)</label>
                <input id="to" name="to" type="date" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark">
            </div>
        </div>

        <div>
            <label for="coach_note" class="block text-sm font-medium text-school-dark">Coach note (included in PDF)</label>
            <textarea id="coach_note" name="coach_note" rows="3" placeholder="Optional note for this report..." class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark"></textarea>
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-school-dark px-4 py-2 text-sm font-medium text-white hover:bg-school-primary">
                Download CSV
            </button>
            <button type="submit" formaction="{{ route('admin.reports.pdf') }}" class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark">
                Download PDF
            </button>
        </div>
    </form>
@endcomponent
