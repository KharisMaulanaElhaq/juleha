<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Tentukan apakah user dapat melihat daftar riwayat pembayaran di panel admin.
     * Hanya super_admin dan admin_kegiatan; editor_konten dan peserta 403.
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
     * Pencatatan manual hanya dapat dilakukan oleh super_admin dan admin_kegiatan.
     */
    public function create(User $user): bool
    {
        return $user->isAdminKegiatan();
    }

    /**
     * Sinkronisasi dan pembaruan pembayaran.
     */
    public function update(User $user, Payment $payment): bool
    {
        return $user->isAdminKegiatan();
    }

    /**
     * Penghapusan hanya oleh super_admin.
     */
    public function delete(User $user, Payment $payment): bool
    {
        return $user->isSuperAdmin();
    }

    /**
     * Tentukan apakah peserta dapat membatalkan pembayaran ini.
     */
    public function cancel(User $user, Payment $payment): bool
    {
        return $user->id === $payment->user_id && $payment->canBeCancelled();
    }
}
