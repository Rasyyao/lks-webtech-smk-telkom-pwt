<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionCodeComment extends Model
{
    protected $fillable = [
        'submission_id',
        'user_id',
        'part',
        'file_path',
        'line_number',
        'body',
    ];

    protected function casts(): array
    {
        return [
            'line_number' => 'integer',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
