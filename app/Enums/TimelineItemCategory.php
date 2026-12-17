<?php

namespace App\Enums;

enum TimelineItemCategory: string
{
    case Assignment = 'assignment';
    case Practice = 'practice';
    case Checkpoint = 'checkpoint';
    case Milestone = 'milestone';

    public function label(): string
    {
        return match ($this) {
            self::Assignment => 'Assignment',
            self::Practice => 'Practice',
            self::Checkpoint => 'Checkpoint',
            self::Milestone => 'Milestone',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Assignment => 'border-school-primary/30 bg-school-primary/10 text-school-primary',
            self::Practice => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            self::Checkpoint => 'border-amber-200 bg-amber-50 text-amber-900',
            self::Milestone => 'border-school-dark/20 bg-school-dark text-white',
        };
    }

    public function dotClass(): string
    {
        return match ($this) {
            self::Assignment => 'bg-school-primary',
            self::Practice => 'bg-emerald-600',
            self::Checkpoint => 'bg-amber-500',
            self::Milestone => 'bg-school-dark',
        };
    }
}
