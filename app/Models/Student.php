<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'access_code_hash',
        'code_version',
        'is_active',
    ];

    protected $hidden = [
        'access_code_hash',
    ];

    protected function casts(): array
    {
        return [
            'code_version' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function hashAccessCode(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
