<?php

namespace App\Models;

use Database\Factories\ItemResultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemResult extends Model
{
    /** @use HasFactory<ItemResultFactory> */
    use HasFactory;

    protected $fillable = [
        'submission_id',
        'test_item_id',
        'passed_checks',
        'checks',
    ];

    protected function casts(): array
    {
        return [
            'passed_checks' => 'integer',
            'checks' => 'array',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function testItem(): BelongsTo
    {
        return $this->belongsTo(TestItem::class);
    }
}
