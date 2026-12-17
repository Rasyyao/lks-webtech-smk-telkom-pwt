@component('layouts.admin', ['title' => 'Event Settings'])
    <div class="border-b border-school-border pb-6">
        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-school-muted">Configuration</p>
        <h1 class="mt-1.5 text-2xl font-semibold tracking-tight text-school-dark sm:text-3xl">Event Settings</h1>
        <p class="mt-1 text-sm text-school-muted">Configure the LKS Banyumas countdown date, final submission deadline, and home page announcement in Asia/Jakarta (WIB).</p>
    </div>

    <form method="POST" action="{{ route('admin.event-settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid gap-6 lg:grid-cols-12 lg:items-stretch">
            <section class="flex flex-col justify-between space-y-5 rounded-lg border border-school-border bg-white p-6 lg:col-span-7">
                <div class="space-y-5">
                    <div>
                        <h2 class="text-sm font-semibold text-school-dark">Competition Schedule</h2>
                        <p class="mt-1 text-xs text-school-muted">All dates are converted to UTC on save and displayed in WIB across countdowns and deadlines.</p>
                    </div>

                    <div>
                        <label for="event_name" class="block text-xs font-medium text-school-muted">Event name</label>
                        <input
                            id="event_name"
                            name="event_name"
                            type="text"
                            value="{{ old('event_name', $setting->event_name) }}"
                            required
                            class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                        >
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="event_at" class="block text-xs font-medium text-school-muted">Event date &amp; time (WIB)</label>
                            <input
                                id="event_at"
                                name="event_at"
                                type="datetime-local"
                                value="{{ old('event_at', $eventAtInput) }}"
                                required
                                class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                            >
                        </div>

                        <div>
                            <label for="final_deadline_at" class="block text-xs font-medium text-school-muted">Final submission deadline (WIB)</label>
                            <input
                                id="final_deadline_at"
                                name="final_deadline_at"
                                type="datetime-local"
                                value="{{ old('final_deadline_at', $finalDeadlineInput) }}"
                                required
                                class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                            >
                        </div>
                    </div>
                </div>

                <div class="rounded-md border border-school-border bg-school-subtle px-4 py-3 text-xs leading-relaxed text-school-muted">
                    Final submission deadline is required before publishing any module. No module closing time may exceed this deadline. Default target: 17 January 2027.
                </div>
            </section>

            <section class="flex flex-col justify-between space-y-5 rounded-lg border border-school-border bg-white p-6 lg:col-span-5">
                <div class="space-y-5">
                    <div>
                        <h2 class="text-sm font-semibold text-school-dark">Home Page Announcement</h2>
                        <p class="mt-1 text-xs text-school-muted">Plain text only. Appears at the top of the public home page once the scheduled time arrives.</p>
                    </div>

                    <div>
                        <label for="announcement" class="block text-xs font-medium text-school-muted">Announcement message</label>
                        <textarea
                            id="announcement"
                            name="announcement"
                            rows="5"
                            placeholder="Optional notice for students on the home page."
                            class="mt-1.5 block w-full rounded-lg border border-school-border bg-white px-3.5 py-2.5 text-sm text-school-dark"
                        >{{ old('announcement', $setting->announcement) }}</textarea>
                    </div>

                    <div>
                        <label for="announcement_at" class="block text-xs font-medium text-school-muted">Show announcement at (WIB)</label>
                        <input
                            id="announcement_at"
                            name="announcement_at"
                            type="datetime-local"
                            value="{{ old('announcement_at', $announcementAtInput) }}"
                            class="mt-1.5 block min-h-11 w-full rounded-lg border border-school-border bg-white px-3.5 py-2 text-sm text-school-dark"
                        >
                    </div>
                </div>
            </section>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-school-border bg-white px-6 py-4">
            <p class="text-xs text-school-muted">Changes take effect immediately on the public countdown and module schedule checks.</p>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-school-primary px-6 py-2 text-sm font-semibold text-white transition-colors hover:bg-school-primary-dark">
                Save settings
            </button>
        </div>
    </form>
@endcomponent
