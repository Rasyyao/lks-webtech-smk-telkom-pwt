<?php

namespace App\Livewire;

use App\Enums\ModuleFileType;
use App\Models\Module;
use App\Models\ModuleFile;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Submission;
use App\Models\TimelineItem;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Component;

class HomePage extends Component
{
    public int $calendarYear;

    public int $calendarMonth;

    public string $selectedDate = '';

    public function mount(): void
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $nowWib = now()->timezone($displayTimezone);

        $this->calendarYear = (int) $nowWib->year;
        $this->calendarMonth = (int) $nowWib->month;
        $this->selectedDate = $nowWib->toDateString();
    }

    public function previousMonth(): void
    {
        $cursor = Carbon::create($this->calendarYear, $this->calendarMonth, 1)->subMonthNoOverflow();
        $this->calendarYear = (int) $cursor->year;
        $this->calendarMonth = (int) $cursor->month;
        $this->syncSelectedDateToMonth($cursor);
    }

    public function nextMonth(): void
    {
        $cursor = Carbon::create($this->calendarYear, $this->calendarMonth, 1)->addMonthNoOverflow();
        $this->calendarYear = (int) $cursor->year;
        $this->calendarMonth = (int) $cursor->month;
        $this->syncSelectedDateToMonth($cursor);
    }

    public function goToToday(): void
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $nowWib = now()->timezone($displayTimezone);

        $this->calendarYear = (int) $nowWib->year;
        $this->calendarMonth = (int) $nowWib->month;
        $this->selectedDate = $nowWib->toDateString();
    }

    public function selectDate(string $date): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return;
        }

        $parsed = Carbon::createFromFormat('Y-m-d', $date);
        if ($parsed === false) {
            return;
        }

        $this->selectedDate = $parsed->toDateString();
        $this->calendarYear = (int) $parsed->year;
        $this->calendarMonth = (int) $parsed->month;
    }

    public function render(): View
    {
        $nowUtc = now()->utc();
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $nowWib = $nowUtc->copy()->timezone($displayTimezone);
        $todayDateKey = $nowWib->toDateString();

        $setting = Setting::current();

        $eventRemainingSeconds = $setting->event_at !== null
            ? max(0, (int) $nowUtc->diffInSeconds($setting->event_at->copy()->utc(), false))
            : 0;

        $eventAtFormatted = $setting->event_at !== null
            ? $setting->event_at->copy()->timezone($displayTimezone)->format('j F Y, H:i').' WIB'
            : null;

        $finalDeadlineFormatted = $setting->final_deadline_at !== null
            ? $setting->final_deadline_at->copy()->timezone($displayTimezone)->format('j F Y, H:i').' WIB'
            : null;

        $eventDateKey = $setting->event_at?->copy()->timezone($displayTimezone)->toDateString();
        $finalDeadlineDateKey = $setting->final_deadline_at?->copy()->timezone($displayTimezone)->toDateString();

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

        $todayStartUtc = $nowWib->copy()->startOfDay()->utc();
        $todayEndUtc = $nowWib->copy()->endOfDay()->utc();

        $activeStudents = Student::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $todaySubmissionsByStudent = $activeStudents->isNotEmpty()
            ? Submission::query()
                ->where('is_module_check', false)
                ->whereIn('student_id', $activeStudents->pluck('id'))
                ->whereBetween('created_at', [$todayStartUtc, $todayEndUtc])
                ->orderByDesc('created_at')
                ->get(['student_id', 'created_at'])
                ->groupBy('student_id')
            : collect();

        $participants = $activeStudents->map(function (Student $student) use ($todaySubmissionsByStudent, $displayTimezone): array {
            /** @var Submission|null $latestToday */
            $latestToday = $todaySubmissionsByStudent->get($student->id)?->first();
            $words = preg_split('/\s+/', trim($student->name)) ?: [];
            $initials = collect($words)
                ->filter()
                ->take(2)
                ->map(fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))
                ->implode('');

            return [
                'name' => $student->name,
                'initials' => $initials !== '' ? $initials : 'S',
                'submitted_today' => $latestToday !== null,
                'submitted_at_wib' => $latestToday?->created_at?->copy()->timezone($displayTimezone)->format('H:i').($latestToday !== null ? ' WIB' : ''),
            ];
        });

        $submittedTodayCount = $participants->where('submitted_today', true)->count();

        // Build Monthly Calendar Grid (Monday -> Sunday)
        $monthStart = Carbon::create($this->calendarYear, $this->calendarMonth, 1);
        $gridStart = $monthStart->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthStart->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $gridItems = TimelineItem::query()
            ->published()
            ->with('module')
            ->whereBetween('scheduled_date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->orderBy('scheduled_date')
            ->orderBy('due_time')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (TimelineItem $item): string => $item->scheduled_date->toDateString());

        $calendarDays = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $dateKey = $cursor->toDateString();
            $dayItems = $gridItems->get($dateKey, collect());

            $calendarDays[] = [
                'date' => $dateKey,
                'day' => $cursor->day,
                'in_month' => $cursor->month === $this->calendarMonth,
                'is_today' => $dateKey === $todayDateKey,
                'is_selected' => $dateKey === $this->selectedDate,
                'is_event_day' => $eventDateKey !== null && $dateKey === $eventDateKey,
                'is_final_deadline' => $finalDeadlineDateKey !== null && $dateKey === $finalDeadlineDateKey,
                'items' => $dayItems,
            ];

            $cursor->addDay();
        }

        $selectedCarbon = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->selectedDate) === 1
            ? Carbon::createFromFormat('Y-m-d', $this->selectedDate)
            : $nowWib->copy();
        $selectedDateKey = $selectedCarbon->toDateString();

        $selectedDayItems = TimelineItem::query()
            ->published()
            ->with('module')
            ->whereDate('scheduled_date', $selectedDateKey)
            ->orderBy('due_time')
            ->orderBy('id')
            ->get();

        $upcomingTimeline = TimelineItem::query()
            ->published()
            ->with('module')
            ->whereDate('scheduled_date', '>=', $todayDateKey)
            ->orderBy('scheduled_date')
            ->orderBy('due_time')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $monthItemCount = TimelineItem::query()
            ->published()
            ->forMonth($this->calendarYear, $this->calendarMonth)
            ->count();

        return view('livewire.home-page', [
            'eventName' => $setting->event_name,
            'eventAtFormatted' => $eventAtFormatted,
            'eventRemainingSeconds' => $eventRemainingSeconds,
            'finalDeadlineFormatted' => $finalDeadlineFormatted,
            'announcement' => $visibleAnnouncement,
            'ongoingModule' => $ongoingModule,
            'soalFiles' => $soalFiles,
            'otherPublicFiles' => $otherPublicFiles,
            'moduleRemainingSeconds' => $moduleRemainingSeconds,
            'moduleClosesAtFormatted' => $moduleClosesAtFormatted,
            'nextOpensAtFormatted' => $nextOpensAtFormatted,
            'participants' => $participants,
            'submittedTodayCount' => $submittedTodayCount,
            'totalParticipantsCount' => $participants->count(),
            'todayDateFormatted' => $nowWib->format('j F Y'),
            'calendarMonthLabel' => $monthStart->format('F Y'),
            'calendarDays' => $calendarDays,
            'monthItemCount' => $monthItemCount,
            'selectedDateLabel' => $selectedCarbon->format('l, j F Y'),
            'selectedDateKey' => $selectedDateKey,
            'selectedIsToday' => $selectedDateKey === $todayDateKey,
            'selectedIsEventDay' => $eventDateKey !== null && $selectedDateKey === $eventDateKey,
            'selectedIsFinalDeadline' => $finalDeadlineDateKey !== null && $selectedDateKey === $finalDeadlineDateKey,
            'selectedDayItems' => $selectedDayItems,
            'upcomingTimeline' => $upcomingTimeline,
            'nowUtc' => $nowUtc,
        ])->layout('layouts.app', [
            'title' => $setting->event_name,
        ]);
    }

    private function syncSelectedDateToMonth(Carbon $monthStart): void
    {
        $firstItem = TimelineItem::query()
            ->published()
            ->forMonth((int) $monthStart->year, (int) $monthStart->month)
            ->orderBy('scheduled_date')
            ->first();

        $this->selectedDate = $firstItem !== null
            ? $firstItem->scheduled_date->toDateString()
            : $monthStart->copy()->startOfMonth()->toDateString();
    }
}
