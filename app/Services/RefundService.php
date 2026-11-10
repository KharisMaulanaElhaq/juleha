<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Enums\RefundType;
use App\Mail\EnrollmentRefundNotification;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\Refund;
use App\Models\Setting;
use App\Models\User;
use DomainException;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RefundService
{
    /**
     * Buat catatan refund penuh saat panitia menolak pendaftaran yang sudah lunas.
     * Sesuai Keputusan Pengurus: Pengembalian PENUH (biaya pendaftaran + biaya layanan).
     */
    public function createRefundForRejectedEnrollment(Enrollment $enrollment, string $reason, ?int $actorId = null): ?Refund
    {
        $payment = $enrollment->payment;

        // Hanya jika pendaftaran memiliki pembayaran yang sudah lunas
        if (! $payment || ! $payment->isPaid()) {
            return null;
        }

        // Cek jika refund sudah pernah dibuat
        $existing = Refund::where('enrollment_id', $enrollment->id)
            ->where('payment_id', $payment->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        // Pengembalian PENUH: nominal pokok pendaftaran + biaya layanan (amount total)
        $refundAmount = $payment->amount;

        $refund = Refund::create([
            'payment_id' => $payment->id,
            'enrollment_id' => $enrollment->id,
            'user_id' => $enrollment->user_id,
            'amount' => $refundAmount,
            'reason' => $reason,
            'type' => RefundType::DitolakPanitia,
            'status' => RefundStatus::PerluDikembalikan,
        ]);

        // Catat Audit Log
        AuditLog::log('refund_created_rejected_enrollment', 'Refund', $refund->id, [
            'enrollment_id' => $enrollment->id,
            'payment_id' => $payment->id,
            'amount' => $refundAmount,
            'reason' => $reason,
            'type' => RefundType::DitolakPanitia->value,
        ], $actorId ?? auth()->id());

        // Kirim email notifikasi ke peserta
        $this->notifyParticipant($enrollment, $refund, 'ditolak_panitia');

        return $refund;
    }

    /**
     * Peserta mengajukan pembatalan kegiatan berbayar (maksimal H-7 sebelum hari pelaksanaan, zona Asia/Jakarta).
     *
     * @throws DomainException
     */
    public function requestCancellation(Enrollment $enrollment, User $user, string $reason): Enrollment
    {
        if ($enrollment->user_id !== $user->id) {
            throw new DomainException('Anda tidak berhak mengajukan pembatalan pendaftaran ini.');
        }

        if (! $enrollment->canRequestCancellation()) {
            if ($enrollment->isPastCancellationCutoff()) {
                throw new DomainException('Batas waktu pengajuan pembatalan (H-7 sebelum hari pelaksanaan kegiatan) telah berakhir.');
            }

            throw new DomainException('Pendaftaran ini tidak memenuhi syarat untuk pembatalan.');
        }

        if (blank(trim($reason))) {
            throw new DomainException('Alasan pembatalan wajib diisi dengan jelas.');
        }

        $enrollment->update([
            'cancellation_reason' => trim($reason),
            'cancellation_status' => 'diajukan',
            'cancelled_at' => now(),
        ]);

        AuditLog::log('cancellation_requested_by_participant', 'Enrollment', $enrollment->id, [
            'reason' => $reason,
            'event_id' => $enrollment->event_id,
            'payment_id' => $enrollment->payment?->id,
        ], $user->id);

        return $enrollment;
    }

    /**
     * Panitia menyetujui pembatalan peserta:
     * - Status pendaftaran diubah ke Ditolak (kursi dilepas).
     * - Dibuat catatan pengembalian dana (Refund).
     * - Pengaturan refund_service_fee_refundable: jika false (default), biaya layanan tidak dikembalikan.
     */
    public function approveCancellation(Enrollment $enrollment, User $admin, ?string $adminNotes = null): Refund
    {
        return DB::transaction(function () use ($enrollment, $admin, $adminNotes) {
            $payment = $enrollment->payment;
            if (! $payment || ! $payment->isPaid()) {
                throw new DomainException('Pendaftaran tidak memiliki riwayat pembayaran lunas.');
            }

            $isServiceFeeRefundable = (bool) filter_var(Setting::get('refund_service_fee_refundable', false), FILTER_VALIDATE_BOOLEAN);

            // Jika pembatalan oleh peserta: biaya layanan tidak dikembalikan (default), hanya biaya pendaftaran pokok
            $refundAmount = $isServiceFeeRefundable ? $payment->amount : $payment->base_amount;

            $enrollment->update([
                'status' => EnrollmentStatus::Ditolak,
                'cancellation_status' => 'disetujui',
                'cancellation_reviewed_by' => $admin->id,
                'cancellation_reviewed_at' => now(),
                'cancellation_admin_notes' => $adminNotes,
            ]);

            $refund = Refund::create([
                'payment_id' => $payment->id,
                'enrollment_id' => $enrollment->id,
                'user_id' => $enrollment->user_id,
                'amount' => $refundAmount,
                'reason' => $enrollment->cancellation_reason ?: 'Pembatalan disetujui panitia',
                'type' => RefundType::DibatalkanPeserta,
                'status' => RefundStatus::PerluDikembalikan,
            ]);

            AuditLog::log('cancellation_approved_by_admin', 'Refund', $refund->id, [
                'enrollment_id' => $enrollment->id,
                'amount' => $refundAmount,
                'admin_notes' => $adminNotes,
                'service_fee_refunded' => $isServiceFeeRefundable,
            ], $admin->id);

            $this->notifyParticipant($enrollment, $refund, 'pembatalan_disetujui');

            return $refund;
        });
    }

    /**
     * Panitia menolak permohonan pembatalan oleh peserta.
     */
    public function rejectCancellation(Enrollment $enrollment, User $admin, string $adminNotes): Enrollment
    {
        if (blank(trim($adminNotes))) {
            throw new DomainException('Alasan penolakan pembatalan wajib diisi.');
        }

        $enrollment->update([
            'cancellation_status' => 'ditolak',
            'cancellation_reviewed_by' => $admin->id,
            'cancellation_reviewed_at' => now(),
            'cancellation_admin_notes' => trim($adminNotes),
        ]);

        AuditLog::log('cancellation_rejected_by_admin', 'Enrollment', $enrollment->id, [
            'admin_notes' => $adminNotes,
        ], $admin->id);

        return $enrollment;
    }

    /**
     * Pembatalan kegiatan oleh panitia:
     * Menandai semua pendaftaran berbayar untuk dikembalikan PENUH (biaya pokok + biaya layanan).
     */
    public function cancelEventAndRefundAll(Event $event, User $admin, string $reason): int
    {
        return DB::transaction(function () use ($event, $admin, $reason) {
            $event->update(['status' => 'closed']);

            $paidEnrollments = Enrollment::with('payment')
                ->where('event_id', $event->id)
                ->whereHas('payment', function ($q) {
                    $q->where('status', PaymentStatus::Paid);
                })
                ->get();

            $refundCount = 0;

            foreach ($paidEnrollments as $enrollment) {
                $payment = $enrollment->payment;
                if (! $payment) {
                    continue;
                }

                $enrollment->update([
                    'status' => EnrollmentStatus::Ditolak,
                    'admin_notes' => 'Kegiatan dibatalkan oleh panitia: '.$reason,
                ]);

                $refund = Refund::firstOrCreate([
                    'payment_id' => $payment->id,
                    'enrollment_id' => $enrollment->id,
                ], [
                    'user_id' => $enrollment->user_id,
                    'amount' => $payment->amount, // Penuh
                    'reason' => 'Kegiatan dibatalkan oleh panitia: '.$reason,
                    'type' => RefundType::KegiatanDibatalkan,
                    'status' => RefundStatus::PerluDikembalikan,
                ]);

                $refundCount++;

                $this->notifyParticipant($enrollment, $refund, 'kegiatan_dibatalkan');
            }

            AuditLog::log('event_cancelled_and_refunded_all', 'Event', $event->id, [
                'reason' => $reason,
                'total_refunds_created' => $refundCount,
            ], $admin->id);

            return $refundCount;
        });
    }

    /**
     * Tandai refund sedang diproses oleh Bendahara.
     */
    public function processRefund(Refund $refund, User $admin, ?string $notes = null): Refund
    {
        $refund->update([
            'status' => RefundStatus::Diproses,
            'processed_by' => $admin->id,
            'notes' => $notes ?: $refund->notes,
        ]);

        AuditLog::log('refund_marked_processing', 'Refund', $refund->id, [
            'notes' => $notes,
        ], $admin->id);

        return $refund;
    }

    /**
     * Tandai refund telah selesai (ditransfer manual / sukses refund via Midtrans).
     */
    public function completeRefund(Refund $refund, User $admin, string $notes): Refund
    {
        $refund->update([
            'status' => RefundStatus::Selesai,
            'processed_by' => $admin->id,
            'processed_at' => now(),
            'notes' => $notes,
        ]);

        // Periksa apakah seluruh pembayaran telah dikembalikan
        $payment = $refund->payment;
        if ($payment) {
            $totalRefunded = Refund::where('payment_id', $payment->id)
                ->where('status', RefundStatus::Selesai)
                ->sum('amount');

            if ($totalRefunded >= $payment->amount) {
                $payment->update(['status' => PaymentStatus::Refunded]);
            } elseif ($totalRefunded > 0) {
                $payment->update(['status' => PaymentStatus::PartiallyRefunded]);
            }
        }

        AuditLog::log('refund_marked_completed', 'Refund', $refund->id, [
            'notes' => $notes,
            'amount' => $refund->amount,
        ], $admin->id);

        $this->notifyParticipant($refund->enrollment, $refund, 'refund_selesai');

        return $refund;
    }

    /**
     * Kirim email notifikasi secara aman via queue (tanpa menggagalkan alur bila mailer offline).
     */
    protected function notifyParticipant(Enrollment $enrollment, Refund $refund, string $actionType): void
    {
        try {
            if ($enrollment->user?->email) {
                Mail::to($enrollment->user->email)->queue(new EnrollmentRefundNotification($enrollment, $refund, $actionType));
            }
        } catch (Exception $e) {
            Log::error('Gagal mengirim email notifikasi pengembalian dana', [
                'enrollment_id' => $enrollment->id,
                'refund_id' => $refund->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
