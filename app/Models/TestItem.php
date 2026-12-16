<?php

namespace App\Models;

use App\Enums\TestItemPart;
use Database\Factories\TestItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestItem extends Model
{
    /** @use HasFactory<TestItemFactory> */
    use HasFactory;

    protected $fillable = [
        'module_id',
        'part',
        'code',
        'name',
        'hint',
        'weight',
        'expected_checks',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'part' => TestItemPart::class,
            'weight' => 'decimal:2',
            'expected_checks' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function itemResults(): HasMany
    {
        return $this->hasMany(ItemResult::class);
    }
}
