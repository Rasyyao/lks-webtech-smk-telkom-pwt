@component('layouts.admin', ['title' => 'Event Settings'])
    <div>
        <h1 class="text-2xl font-bold text-school-dark">Event Settings</h1>
        <p class="mt-1 text-sm text-school-muted">Configure the LKS Banyumas countdown date and final submission deadline in Asia/Jakarta (WIB).</p>
    </div>

    <form method="POST" action="{{ route('admin.event-settings.update') }}" class="max-w-lg space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @method('PUT')

        <div>
            <label for="event_name" class="block text-sm font-medium text-school-dark">Event name</label>
            <input
                id="event_name"
                name="event_name"
                type="text"
                value="{{ old('event_name', $setting->event_name) }}"
                required
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none"
            >
        </div>

        <div>
            <label for="event_at" class="block text-sm font-medium text-school-dark">Event date &amp; time (WIB)</label>
            <input
                id="event_at"
                name="event_at"
                type="datetime-local"
                value="{{ old('event_at', $eventAtInput) }}"
                required
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none"
            >
        </div>

        <div>
            <label for="final_deadline_at" class="block text-sm font-medium text-school-dark">Final submission deadline (WIB)</label>
            <input
                id="final_deadline_at"
                name="final_deadline_at"
                type="datetime-local"
                value="{{ old('final_deadline_at', $finalDeadlineInput) }}"
                required
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none"
            >
            <p class="mt-1 text-xs text-school-muted">Required before publishing any module. Default target: 17 January 2027.</p>
        </div>

        <div class="border-t border-slate-200 pt-4">
            <label for="announcement" class="block text-sm font-medium text-school-dark">Home page announcement (plain text)</label>
            <textarea
                id="announcement"
                name="announcement"
                rows="4"
                placeholder="Optional announcement displayed at the top of the home page once scheduled time arrives."
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none"
            >{{ old('announcement', $setting->announcement) }}</textarea>
        </div>

        <div>
            <label for="announcement_at" class="block text-sm font-medium text-school-dark">Show announcement at (WIB)</label>
            <input
                id="announcement_at"
                name="announcement_at"
                type="datetime-local"
                value="{{ old('announcement_at', $announcementAtInput) }}"
                class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-school-dark focus:border-school-primary focus:outline-none"
            >
        </div>

        <button type="submit" class="rounded-lg bg-school-primary px-4 py-2 text-sm font-medium text-white hover:bg-school-primary-dark">
            Save settings
        </button>
    </form>
@endcomponent
