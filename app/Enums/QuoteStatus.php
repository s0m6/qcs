<?php

namespace App\Enums;

enum QuoteStatus: string
{
    case Open = 'open';
    case Locked = 'locked';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'مفتوح',
            self::Locked => 'مقفل',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Open => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Locked => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        };
    }
}
