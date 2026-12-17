<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TimelineItemCategory;
use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\TimelineItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminTimelineController extends Controller
{
    public function index(Request $request): View
    {
        $displayTimezone = (string) config('app.display_timezone', 'Asia/Jakarta');
        $monthFilter = $request->query('month');

        $query = TimelineItem::query()
            ->with('module:id,title,status')
            ->orderBy('scheduled_date')
            ->orderBy('due_time')
            ->orderBy('id');

        if (is_string($monthFilter) && preg_match('/^\d{4}-\d{2}$/', $monthFilter) === 1) {
            [$year, $month] = array_map('intval', explode('-', $monthFilter));
            if ($month >= 1 && $month <= 12) {
                $query->forMonth($year, $month);
            }
        }

        return view('admin.timeline.index', [
            'items' => $query->get(),
            'categories' => TimelineItemCategory::cases(),
            'modules' => Module::query()->orderByDesc('opens_at')->orderByDesc('id')->get(['id', 'title', 'status']),
            'monthFilter' => is_string($monthFilter) ? $monthFilter : '',
            'todayWibDate' => now()->timezone($displayTimezone)->toDateString(),
            'displayTimezone' => $displayTimezone,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request);

        $item = TimelineItem::query()->create($validated);

        return back()->with('status', "Added \"{$item->title}\" to {$item->scheduled_date->format('j M Y')}.");
    }

    public function update(Request $request, TimelineItem $timelineItem): RedirectResponse
    {
        $validated = $this->validateItem($request);

        $timelineItem->update($validated);

        return back()->with('status', "Updated \"{$timelineItem->title}\".");
    }

    public function destroy(TimelineItem $timelineItem): RedirectResponse
    {
        $title = $timelineItem->title;
        $timelineItem->delete();

        return back()->with('status', "Removed \"{$title}\" from the training timeline.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateItem(Request $request): array
    {
        $validated = $request->validate([
            'scheduled_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(TimelineItemCategory::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'due_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'module_id' => ['nullable', 'integer', 'exists:modules,id'],
            'is_published' => ['nullable', 'boolean'],
        ]);

        return [
            'scheduled_date' => $validated['scheduled_date'],
            'title' => trim($validated['title']),
            'category' => TimelineItemCategory::from($validated['category']),
            'description' => filled($validated['description'] ?? null) ? trim((string) $validated['description']) : null,
            'due_time' => filled($validated['due_time'] ?? null) ? $validated['due_time'] : null,
            'module_id' => $validated['module_id'] ?? null,
            'is_published' => $request->boolean('is_published', true),
        ];
    }
}
