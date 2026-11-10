<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case MenungguPembayaran = 'menunggu_pembayaran';
    case Menunggu = 'menunggu';
    case Aktif = 'aktif';
    case Ditolak = 'ditolak';
    case Selesai = 'selesai';
    case Kedaluwarsa = 'kedaluwarsa';

    // Alias kompatibilitas
    public const MenungguVerifikasi = self::Menunggu;

    public function label(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'Menunggu pembayaran',
            self::Menunggu => 'Menunggu diperiksa',
            self::Aktif => 'Diterima',
            self::Ditolak => 'Tidak diterima',
            self::Selesai => 'Selesai',
            self::Kedaluwarsa => 'Kedaluwarsa',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 border border-indigo-300 dark:border-indigo-700',
            self::Menunggu => 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 border border-amber-300 dark:border-amber-700',
            self::Aktif => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700',
            self::Ditolak => 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 border border-rose-300 dark:border-rose-700',
            self::Selesai => 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-300 border border-slate-300 dark:border-slate-700',
            self::Kedaluwarsa => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400 border border-gray-300 dark:border-gray-700',
        };
    }

    public function filamentColor(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'info',
            self::Menunggu => 'warning',
            self::Aktif => 'success',
            self::Ditolak => 'danger',
            self::Selesai => 'gray',
            self::Kedaluwarsa => 'gray',
        };
    }
}
