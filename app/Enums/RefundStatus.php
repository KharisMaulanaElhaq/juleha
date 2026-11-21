<?php

namespace App\Enums;

enum RefundStatus: string
{
    case PerluDikembalikan = 'perlu_dikembalikan';
    case Diproses = 'diproses';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::PerluDikembalikan => 'Perlu Dikembalikan',
            self::Diproses => 'Diproses',
            self::Selesai => 'Selesai',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PerluDikembalikan => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 border border-amber-300 dark:border-amber-700',
            self::Diproses => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 border border-blue-300 dark:border-blue-700',
            self::Selesai => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700',
        };
    }

    public function filamentColor(): string
    {
        return match ($this) {
            self::PerluDikembalikan => 'warning',
            self::Diproses => 'info',
            self::Selesai => 'success',
        };
    }
}

