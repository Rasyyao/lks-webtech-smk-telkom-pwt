<?php

namespace App\Models;

use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    protected $fillable = [
        'event_name',
        'event_at',
        'final_deadline_at',
        'announcement',
        'announcement_at',
        'worker_last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'event_at' => 'datetime',
            'final_deadline_at' => 'datetime',
            'announcement_at' => 'datetime',
            'worker_last_seen_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'event_name' => 'LKS Banyumas',
            'event_at' => '2027-01-17 17:00:00',
        ]);
    }
}
