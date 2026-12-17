<?php

namespace App\Models;

use App\Enums\TimelineItemCategory;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimelineItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'scheduled_date',
        'title',
        'category',
        'description',
        'due_time',
        'module_id',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'category' => TimelineItemCategory::class,
            'is_published' => 'boolean',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * @param  Builder<TimelineItem>  $query
     * @return Builder<TimelineItem>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @param  Builder<TimelineItem>  $query
     * @return Builder<TimelineItem>
     */
    public function scopeForMonth(Builder $query, int $year, int $month): Builder
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
        $end = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        return $query->whereBetween('scheduled_date', [$start, $end]);
    }
}
