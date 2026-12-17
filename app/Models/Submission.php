<?php

namespace App\Models;

use App\Enums\ConnectionStatus;
use App\Enums\SubmissionStatus;
use Database\Factories\SubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Submission extends Model
{
    /** @use HasFactory<SubmissionFactory> */
    use HasFactory;

    protected $fillable = [
        'student_id',
        'module_id',
        'module_version',
        'is_module_check',
        'is_late',
        'backend_path',
        'frontend_path',
        'status',
        'current_stage',
        'status_message',
        'backend_score',
        'frontend_auto_score',
        'design_rating',
        'connection_status',
        'backend_override',
        'frontend_override',
        'override_reason',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'module_version' => 'integer',
            'is_module_check' => 'boolean',
            'is_late' => 'boolean',
            'status' => SubmissionStatus::class,
            'backend_score' => 'decimal:2',
            'frontend_auto_score' => 'decimal:2',
            'design_rating' => 'integer',
            'connection_status' => ConnectionStatus::class,
            'backend_override' => 'decimal:2',
            'frontend_override' => 'decimal:2',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function stageResults(): HasMany
    {
        return $this->hasMany(StageResult::class);
    }

    public function itemResults(): HasMany
    {
        return $this->hasMany(ItemResult::class);
    }

    public function screenshots(): HasMany
    {
        return $this->hasMany(Screenshot::class);
    }

    public function codeComments(): HasMany
    {
        return $this->hasMany(SubmissionCodeComment::class);
    }
}
