<?php

namespace App\Models;

use App\Enums\ScreenshotViewport;
use Database\Factories\ScreenshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Screenshot extends Model
{
    /** @use HasFactory<ScreenshotFactory> */
    use HasFactory;

    protected $fillable = [
        'submission_id',
        'page',
        'viewport',
        'path',
    ];

    protected function casts(): array
    {
        return [
            'viewport' => ScreenshotViewport::class,
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
