<?php

namespace App\Enums;

enum RefundType: string
{
    case DitolakPanitia = 'ditolak_panitia';
    case DibatalkanPeserta = 'dibatalkan_peserta';
    case KegiatanDibatalkan = 'kegiatan_dibatalkan';
    case Ganda = 'ganda';

    public function label(): string
    {
        return match ($this) {
            self::DitolakPanitia => 'Ditolak Panitia',
            self::DibatalkanPeserta => 'Dibatalkan Peserta',
            self::KegiatanDibatalkan => 'Kegiatan Dibatalkan',
            self::Ganda => 'Pembayaran Ganda',
        };
    }
}

