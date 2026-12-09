<?php

namespace App\Enums;

enum QuoteStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Approved => 'معتمد',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-amber-100 text-amber-800 border-amber-200',
            self::Approved => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        };
    }
}
