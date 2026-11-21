<?php

namespace App\Policies;

use App\Models\Refund;
use App\Models\User;

class RefundPolicy
{
    /**
     * Tentukan apakah user dapat melihat daftar pengembalian dana di panel admin.
     * Hanya super_admin dan admin_kegiatan; editor_konten 403.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdminKegiatan();
    }

    /**
     * Tentukan apakah user dapat melihat detail refund.
     * Peserta hanya dapat melihat refund miliknya sendiri.
     */
    public function view(User $user, Refund $refund): bool
    {
        if ($user->isAdminKegiatan()) {
            return true;
        }

        return $user->id === $refund->user_id;
    }

    /**
     * Hanya admin yang dapat membuat / memproses pengembalian dana.
     */
    public function create(User $user): bool
    {
        return $user->isAdminKegiatan();
    }

    /**
     * Pembaruan status refund (proses / selesai).
     */
    public function update(User $user, Refund $refund): bool
    {
        return $user->isAdminKegiatan();
    }

    /**
     * Penghapusan hanya oleh super_admin.
     */
    public function delete(User $user, Refund $refund): bool
    {
        return $user->isSuperAdmin();
    }
}

