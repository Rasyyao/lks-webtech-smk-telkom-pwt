<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Settings\EventSettingsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminEventSettingsController extends Controller
{
    public function __construct(
        private readonly EventSettingsService $eventSettingsService,
    ) {}

    public function edit(): View
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $setting = Setting::current();

        return view('admin.event-settings.edit', [
            'setting' => $setting,
            'eventAtInput' => $setting->event_at?->copy()->timezone($displayTimezone)->format('Y-m-d\TH:i'),
            'finalDeadlineInput' => $setting->final_deadline_at?->copy()->timezone($displayTimezone)->format('Y-m-d\TH:i'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        $validated = $request->validate([
            'event_name' => ['required', 'string', 'max:255'],
            'event_at' => ['required', 'date'],
            'final_deadline_at' => ['required', 'date'],
        ]);

        $this->eventSettingsService->updateEventDates(
            eventName: $validated['event_name'],
            eventAtUtc: Carbon::parse($validated['event_at'], $displayTimezone)->utc(),
            finalDeadlineAtUtc: Carbon::parse($validated['final_deadline_at'], $displayTimezone)->utc(),
        );

        return redirect()
            ->route('admin.event-settings.edit')
            ->with('status', 'Event settings saved.');
    }
}
