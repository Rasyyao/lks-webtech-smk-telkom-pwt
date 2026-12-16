<?php

namespace App\Models;

use App\Enums\StageStatus;
use Database\Factories\StageResultFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageResult extends Model
{
    /** @use HasFactory<StageResultFactory> */
    use HasFactory;

    protected $fillable = [
        'submission_id',
        'stage',
        'status',
        'duration_ms',
        'log_path',
    ];

    protected function casts(): array
    {
        return [
            'status' => StageStatus::class,
            'duration_ms' => 'integer',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
