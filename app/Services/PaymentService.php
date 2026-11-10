<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Mail\PaymentReceiptMail;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use DomainException;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        public MidtransService $midtransService,
    ) {}

    /**
     * Cek apakah pembayaran online Midtrans aktif dan kunci API terkonfigurasi.
     */
    public function isPaymentEnabled(): bool
    {
        $enabled = Setting::get('midtrans_enabled', false);
        $isEnabled = filter_var($enabled, FILTER_VALIDATE_BOOLEAN);

        return $isEnabled && $this->midtransService->isConfigured();
    }

    /**
     * Durasi kedaluwarsa pembayaran (dalam jam). Default 24 jam.
     */
    public function getExpiryHours(): int
    {
        $hours = (int) Setting::get('payment_expiry_hours', 24);

        return max(1, $hours);
    }

    /**
     * Hitung biaya layanan pembayaran di server berdasarkan persentase dan batas maksimal (cap)
     * atau nominal tetap jika diatur.
     * Dibulatkan ke atas ke Rupiah penuh (ceil).
     */
    public function calculateServiceFee(int $baseFee): int
    {
        if ($baseFee <= 0) {
            return 0;
        }

        // 1. Cek nominal tetap (payment_service_fee) jika diatur
        $fixedFee = Setting::get('payment_service_fee');
        if (filled($fixedFee) && is_numeric($fixedFee) && (int) $fixedFee > 0) {
            return (int) $fixedFee;
        }

        // 2. Persentase biaya layanan
        $percent = $this->getServiceFeePercent();
        $calculated = (int) ceil(($baseFee * $percent) / 100);

        $rawCap = Setting::get('payment_service_fee_cap');
        if (filled($rawCap) && is_numeric($rawCap) && (int) $rawCap > 0) {
            $cap = (int) $rawCap;
            $calculated = min($calculated, $cap);
        }

        return $calculated;
    }

    /**
     * Ambil persentase aktif biaya layanan pembayaran.
     */
    public function getServiceFeePercent(): float
    {
        $rawPercent = Setting::get('payment_service_fee_percent', '3.00');

        return is_numeric($rawPercent) ? (float) $rawPercent : 3.0;
    }

    /**
     * Ambil label biaya layanan untuk ditampilkan kepada peserta.
     * Jangan dilabeli biaya Midtrans (sesuai Keputusan Pengurus).
     */
    public function getServiceFeeLabel(): string
    {
        $fixedFee = Setting::get('payment_service_fee');
        if (filled($fixedFee) && is_numeric($fixedFee) && (int) $fixedFee > 0) {
            return 'Biaya layanan pembayaran';
        }

        $percent = $this->getServiceFeePercent();
        $formattedPercent = rtrim(rtrim(number_format($percent, 2, ',', ''), '0'), ',');

        return "Biaya layanan pembayaran ({$formattedPercent}%)";
    }

    /**
     * Rincian lengkap pembayaran event untuk tampilan konfirmasi dan item_details Snap.
     *
     * @return array{
     *     base_fee: int,
     *     service_fee: int,
     *     total: int,
     *     fee_label: string,
     *     formatted_base_fee: string,
     *     formatted_service_fee: string,
     *     formatted_total: string,
     *     item_details: array<int, array{id: string, price: int, quantity: int, name: string}>
     * }
     */
    public function getPaymentBreakdown(Event $event): array
    {
        $baseFee = (int) ($event->fee ?? 0);
        $serviceFee = $this->calculateServiceFee($baseFee);
        $total = $baseFee + $serviceFee;
        $feeLabel = $this->getServiceFeeLabel();

        $itemDetails = [];
        if ($baseFee > 0) {
            $itemDetails[] = [
                'id' => 'EVENT-'.$event->id,
                'price' => $baseFee,
                'quantity' => 1,
                'name' => Str::limit($event->title, 50, ''),
            ];

            if ($serviceFee > 0) {
                $itemDetails[] = [
                    'id' => 'FEE-PAYMENT-'.$event->id,
                    'price' => $serviceFee,
                    'quantity' => 1,
                    'name' => Str::limit($feeLabel, 50, ''),
                ];
            }
        }

        return [
            'base_fee' => $baseFee,
            'service_fee' => $serviceFee,
            'total' => $total,
            'fee_label' => $feeLabel,
            'formatted_base_fee' => 'Rp '.number_format($baseFee, 0, ',', '.'),
            'formatted_service_fee' => 'Rp '.number_format($serviceFee, 0, ',', '.'),
            'formatted_total' => 'Rp '.number_format($total, 0, ',', '.'),
            'item_details' => $itemDetails,
        ];
    }

    /**
     * Buat data pembayaran baru di server dan minta token Snap ke Midtrans.
     *
     * @throws DomainException
     */
    public function createPayment(Enrollment $enrollment, User $user, Event $event): Payment
    {
        $baseAmount = (int) ($event->fee ?? 0);
        if ($baseAmount <= 0) {
            throw new DomainException('Kegiatan ini tidak memerlukan pembayaran.');
        }

        $serviceFee = $this->calculateServiceFee($baseAmount);
        $totalAmount = $baseAmount + $serviceFee;
        $orderId = Payment::generateOrderId();
        $expiryHours = $this->getExpiryHours();
        $expiresAt = now()->addHours($expiryHours);

        $payment = Payment::create([
            'enrollment_id' => $enrollment->id,
            'user_id' => $user->id,
            'event_id' => $event->id,
            'order_id' => $orderId,
            'base_amount' => $baseAmount,
            'service_fee' => $serviceFee,
            'amount' => $totalAmount,
            'status' => PaymentStatus::Pending,
            'expires_at' => $expiresAt,
        ]);

        $itemDetails = [
            [
                'id' => 'EVENT-'.$event->id,
                'price' => $baseAmount,
                'quantity' => 1,
                'name' => Str::limit($event->title, 50, ''),
            ],
        ];

        if ($serviceFee > 0) {
            $itemDetails[] = [
                'id' => 'FEE-'.$orderId,
                'price' => $serviceFee,
                'quantity' => 1,
                'name' => Str::limit($this->getServiceFeeLabel(), 50, ''),
            ];
        }

        // Customer details: HANYA nama, email, nomor telepon (JANGAN pernah kirim NIK atau data KTP)
        $customerDetails = [
            'first_name' => Str::limit($user->name, 50, ''),
            'email' => $user->email,
            'phone' => (string) ($user->profile?->phone ?? ''),
        ];

        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $totalAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => $customerDetails,
            'expiry' => [
                'start_time' => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'unit' => 'hours',
                'duration' => $expiryHours,
            ],
        ];

        try {
            $snap = $this->midtransService->createSnapTransaction($payload);
            $payment->update([
                'snap_token' => $snap['token'] ?? null,
                'snap_redirect_url' => $snap['redirect_url'] ?? null,
            ]);
        } catch (Exception $e) {
            Log::error('Gagal mendapatkan token Midtrans Snap', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);
        }

        return $payment->fresh();
    }

    /**
     * Sinkronkan status pembayaran secara idempoten dari notifikasi webhook atau Status API.
     */
    public function syncPaymentStatus(Payment $payment, array $payload, string $source = 'notification'): Payment
    {
        $txStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');

        $targetStatus = $this->mapMidtransStatus($txStatus, $fraudStatus);

        // Idempoten: Tidak boleh menurunkan status yang sudah Paid menjadi Pending/Expired/Failed/Cancelled
        if ($payment->status === PaymentStatus::Paid) {
            if (in_array($targetStatus, [PaymentStatus::Pending, PaymentStatus::Expired, PaymentStatus::Failed, PaymentStatus::Cancelled], true)) {
                Log::info('Abaikan penurunan status pembayaran yang sudah Paid', [
                    'order_id' => $payment->order_id,
                    'current_status' => $payment->status->value,
                    'attempted_status' => $targetStatus->value,
                    'source' => $source,
                ]);

                return $payment;
            }
        }

        // Simpan data payload tanpa data kartu sensitif
        $safePayload = [
            'order_id' => $payload['order_id'] ?? null,
            'transaction_id' => $payload['transaction_id'] ?? null,
            'transaction_status' => $txStatus,
            'fraud_status' => $fraudStatus,
            'payment_type' => $payload['payment_type'] ?? null,
            'gross_amount' => $payload['gross_amount'] ?? null,
            'status_code' => $payload['status_code'] ?? null,
            'transaction_time' => $payload['transaction_time'] ?? null,
            'source' => $source,
        ];

        $payment->status = $targetStatus;
        $payment->payment_type = (string) ($payload['payment_type'] ?? $payment->payment_type);
        if (filled($payload['transaction_id'] ?? null)) {
            $payment->midtrans_transaction_id = (string) $payload['transaction_id'];
        }
        $payment->last_notification_at = now();
        $payment->raw_notification = $safePayload;

        if ($targetStatus === PaymentStatus::Paid && ! $payment->paid_at) {
            $payment->paid_at = now();
        }

        $payment->save();

        // Perbarui status pendaftaran (enrollment)
        $enrollment = $payment->enrollment;
        if ($enrollment) {
            if ($targetStatus === PaymentStatus::Paid) {
                // Alur pendaftaran: dari MenungguPembayaran beralih ke Menunggu (menunggu diperiksa panitia)
                // Pembayaran lunas TIDAK otomatis diterima!
                if ($enrollment->status === EnrollmentStatus::MenungguPembayaran) {
                    $enrollment->update([
                        'status' => EnrollmentStatus::Menunggu,
                    ]);

                    // Kirim email bukti pembayaran via queue
                    try {
                        Mail::to($payment->user->email)->queue(new PaymentReceiptMail($payment));
                    } catch (Exception $e) {
                        Log::error('Gagal mengirim email bukti pembayaran', [
                            'order_id' => $payment->order_id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            } elseif (in_array($targetStatus, [PaymentStatus::Expired, PaymentStatus::Cancelled, PaymentStatus::Failed], true)) {
                if ($enrollment->status === EnrollmentStatus::MenungguPembayaran) {
                    $enrollment->update([
                        'status' => EnrollmentStatus::Kedaluwarsa,
                    ]);
                }
            }
        }

        return $payment;
    }

    /**
     * Batalkan pesanan pembayaran oleh peserta.
     *
     * @throws DomainException
     */
    public function cancelPayment(Payment $payment, User $user): Payment
    {
        if ($payment->user_id !== $user->id) {
            throw new DomainException('Anda tidak berhak membatalkan pembayaran ini.');
        }

        if (! $payment->canBeCancelled()) {
            throw new DomainException('Pembayaran ini tidak dapat dibatalkan.');
        }

        // Panggil Cancel API Midtrans
        $this->midtransService->cancelTransaction($payment->order_id);

        $payment->status = PaymentStatus::Cancelled;
        $payment->save();

        if ($payment->enrollment && $payment->enrollment->status === EnrollmentStatus::MenungguPembayaran) {
            $payment->enrollment->update([
                'status' => EnrollmentStatus::Kedaluwarsa,
            ]);
        }

        return $payment;
    }

    /**
     * Pemetaan status transaksi dari Midtrans ke PaymentStatus enum.
     */
    public function mapMidtransStatus(string $transactionStatus, ?string $fraudStatus = null): PaymentStatus
    {
        return match ($transactionStatus) {
            'settlement' => PaymentStatus::Paid,
            'capture' => ($fraudStatus === 'challenge') ? PaymentStatus::Pending : PaymentStatus::Paid,
            'pending' => PaymentStatus::Pending,
            'deny' => PaymentStatus::Failed,
            'expire' => PaymentStatus::Expired,
            'cancel' => PaymentStatus::Cancelled,
            'refund' => PaymentStatus::Refunded,
            'partial_refund' => PaymentStatus::PartiallyRefunded,
            default => PaymentStatus::Pending,
        };
    }
}
