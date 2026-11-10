<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Tentukan apakah user dapat melihat daftar riwayat pembayaran di panel admin.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdminKegiatan();
    }

    /**
     * Tentukan apakah user dapat melihat detail pembayaran.
     * Peserta HANYA dapat melihat pembayarannya sendiri.
     */
    public function view(User $user, Payment $payment): bool
    {
        if ($user->isAdminKegiatan()) {
            return true;
        }

        return $user->id === $payment->user_id;
    }

    /**
     * Tentukan apakah peserta dapat membatalkan pembayaran ini.
     */
    public function cancel(User $user, Payment $payment): bool
    {
        return $user->id === $payment->user_id && $payment->canBeCancelled();
    }
}
