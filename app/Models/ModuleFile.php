<?php

namespace App\Models;

use App\Enums\ModuleFileType;
use Database\Factories\ModuleFileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModuleFile extends Model
{
    /** @use HasFactory<ModuleFileFactory> */
    use HasFactory;

    protected $fillable = [
        'module_id',
        'type',
        'path',
        'original_name',
    ];

    protected function casts(): array
    {
        return [
            'type' => ModuleFileType::class,
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}
