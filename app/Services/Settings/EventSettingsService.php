<?php

namespace App\Services\Settings;

use App\Models\Module;
use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class EventSettingsService
{
    public function updateEventDates(
        string $eventName,
        CarbonInterface $eventAtUtc,
        ?CarbonInterface $finalDeadlineAtUtc,
        ?string $announcement = null,
        ?CarbonInterface $announcementAtUtc = null,
    ): Setting {
        $eventAt = $eventAtUtc->copy()->utc();
        $finalDeadlineAt = $finalDeadlineAtUtc?->copy()->utc();
        $announcementAt = $announcementAtUtc?->copy()->utc();

        if ($finalDeadlineAt !== null && $finalDeadlineAt->gt($eventAt)) {
            throw ValidationException::withMessages([
                'final_deadline_at' => 'Final deadline cannot be after the event date.',
            ]);
        }

        if ($finalDeadlineAt !== null) {
            $conflictingModule = Module::query()
                ->whereNotNull('closes_at')
                ->where('closes_at', '>', $finalDeadlineAt)
                ->first();

            if ($conflictingModule !== null) {
                throw ValidationException::withMessages([
                    'final_deadline_at' => "Final deadline cannot be earlier than module \"{$conflictingModule->title}\"'s closing time.",
                ]);
            }
        }

        $setting = Setting::current();
        $setting->forceFill([
            'event_name' => $eventName,
            'event_at' => $eventAt,
            'final_deadline_at' => $finalDeadlineAt,
            'announcement' => filled($announcement) ? trim((string) $announcement) : null,
            'announcement_at' => filled($announcement) ? $announcementAt : null,
        ])->save();

        return $setting->refresh();
    }
}
