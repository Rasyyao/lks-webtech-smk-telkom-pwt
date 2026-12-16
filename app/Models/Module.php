<?php

namespace App\Models;

use App\Enums\ModuleStatus;
use Carbon\CarbonInterface;
use Database\Factories\ModuleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    /** @use HasFactory<ModuleFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'status',
        'opens_at',
        'closes_at',
        'backend_weight',
        'frontend_weight',
        'config',
        'version',
        'checked_version',
    ];

    protected function casts(): array
    {
        return [
            'status' => ModuleStatus::class,
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'backend_weight' => 'integer',
            'frontend_weight' => 'integer',
            'config' => 'array',
            'version' => 'integer',
            'checked_version' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ModuleStatus::Published);
    }

    public function scopeOngoing(Builder $query, ?CarbonInterface $now = null): Builder
    {
        $timestamp = ($now ?? now())->utc();

        return $query
            ->published()
            ->whereNotNull('opens_at')
            ->whereNotNull('closes_at')
            ->where('opens_at', '<=', $timestamp)
            ->where('closes_at', '>', $timestamp);
    }

    public function scopeUpcoming(Builder $query, ?CarbonInterface $now = null): Builder
    {
        $timestamp = ($now ?? now())->utc();

        return $query
            ->published()
            ->whereNotNull('opens_at')
            ->where('opens_at', '>', $timestamp)
            ->orderBy('opens_at');
    }

    public function isOpen(?CarbonInterface $now = null): bool
    {
        if ($this->status !== ModuleStatus::Published || $this->opens_at === null) {
            return false;
        }

        $timestamp = ($now ?? now())->utc();

        return $this->opens_at->lte($timestamp);
    }

    public function isOngoing(?CarbonInterface $now = null): bool
    {
        if (! $this->isOpen($now) || $this->closes_at === null) {
            return false;
        }

        $timestamp = ($now ?? now())->utc();

        return $this->closes_at->gt($timestamp);
    }

    public function files(): HasMany
    {
        return $this->hasMany(ModuleFile::class);
    }

    public function testItems(): HasMany
    {
        return $this->hasMany(TestItem::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
