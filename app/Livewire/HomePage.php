<?php

namespace App\Livewire;

use App\Enums\ModuleFileType;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class HomePage extends Component
{
    public function render(): View
    {
        $nowUtc = now()->utc();
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');

        $setting = Setting::current();

        $eventRemainingSeconds = $setting->event_at !== null
            ? max(0, (int) $nowUtc->diffInSeconds($setting->event_at->copy()->utc(), false))
            : 0;

        $finalDeadlineFormatted = $setting->final_deadline_at
            ?->copy()
            ->timezone($displayTimezone)
            ->format('j F Y, H:i').' WIB';

        if ($setting->final_deadline_at === null) {
            $finalDeadlineFormatted = null;
        }

        $ongoingModule = Module::query()
            ->ongoing($nowUtc)
            ->with('files')
            ->orderBy('opens_at')
            ->first();

        $soalFiles = collect();
        $otherPublicFiles = collect();
        $moduleRemainingSeconds = null;
        $moduleClosesAtFormatted = null;
        $nextOpensAtFormatted = null;

        if ($ongoingModule !== null) {
            $publicFiles = $ongoingModule->files
                ->filter(fn (ModuleFile $file): bool => $file->type->isPublic())
                ->values();

            $soalFiles = $publicFiles
                ->filter(fn (ModuleFile $file): bool => $file->type === ModuleFileType::Soal)
                ->values();

            $otherPublicFiles = $publicFiles
                ->filter(fn (ModuleFile $file): bool => $file->type !== ModuleFileType::Soal)
                ->values();

            $moduleRemainingSeconds = max(
                0,
                (int) $nowUtc->diffInSeconds($ongoingModule->closes_at->copy()->utc(), false),
            );

            $moduleClosesAtFormatted = $ongoingModule->closes_at
                ->copy()
                ->timezone($displayTimezone)
                ->format('j F Y, H:i').' WIB';
        } else {
            $upcomingModule = Module::query()
                ->upcoming($nowUtc)
                ->first();

            if ($upcomingModule !== null) {
                $nextOpensAtFormatted = $upcomingModule->opens_at
                    ->copy()
                    ->timezone($displayTimezone)
                    ->format('j F Y, H:i').' WIB';
            }
        }

        $visibleAnnouncement = (
            filled($setting->announcement)
            && $setting->announcement_at !== null
            && $nowUtc->gte($setting->announcement_at->copy()->utc())
        ) ? $setting->announcement : null;

        return view('livewire.home-page', [
            'eventName' => $setting->event_name,
            'eventRemainingSeconds' => $eventRemainingSeconds,
            'finalDeadlineFormatted' => $finalDeadlineFormatted,
            'announcement' => $visibleAnnouncement,
            'ongoingModule' => $ongoingModule,
            'soalFiles' => $soalFiles,
            'otherPublicFiles' => $otherPublicFiles,
            'moduleRemainingSeconds' => $moduleRemainingSeconds,
            'moduleClosesAtFormatted' => $moduleClosesAtFormatted,
            'nextOpensAtFormatted' => $nextOpensAtFormatted,
        ])->layout('layouts.app', [
            'title' => $setting->event_name,
        ]);
    }
}
