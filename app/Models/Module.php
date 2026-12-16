<?php

namespace App\Models;

use App\Enums\ModuleStatus;
use Database\Factories\ModuleFactory;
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
