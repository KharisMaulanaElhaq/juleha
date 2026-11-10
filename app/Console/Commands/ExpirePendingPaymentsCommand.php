<?php

namespace App\Console\Commands;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\MidtransService;
use App\Services\PaymentService;
use Illuminate\Console\Command;

class ExpirePendingPaymentsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payments:expire-pending';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronkan status pembayaran pending yang telah melewati batas waktu ke Midtrans Status API dan lepaskan kursi pendaftaran';

    /**
     * Execute the console command.
     */
    public function handle(MidtransService $midtransService, PaymentService $paymentService): int
    {
        $now = now();
        $expiredPayments = Payment::with(['enrollment', 'user', 'event'])
            ->where('status', PaymentStatus::Pending)
            ->where('expires_at', '<', $now)
            ->get();

        $this->info("Ditemukan {$expiredPayments->count()} pembayaran pending yang melewati batas waktu.");

        $reconciledPaid = 0;
        $markedExpired = 0;

        foreach ($expiredPayments as $payment) {
            $statusData = $midtransService->getTransactionStatus($payment->order_id);

            if ($statusData && isset($statusData['transaction_status'])) {
                $txStatus = (string) $statusData['transaction_status'];
                $fraudStatus = (string) ($statusData['fraud_status'] ?? '');
                $targetStatus = $paymentService->mapMidtransStatus($txStatus, $fraudStatus);

                if ($targetStatus === PaymentStatus::Paid) {
                    $paymentService->syncPaymentStatus($payment, $statusData, 'reconciliation_command');
                    $reconciledPaid++;
                    $this->info("Order {$payment->order_id} ternyata sudah lunas pada Status API. Status disinkronkan.");

                    continue;
                }
            }

            // Tandai expired dan lepaskan kursi pendaftaran
            $payment->update([
                'status' => PaymentStatus::Expired,
            ]);

            if ($payment->enrollment && $payment->enrollment->status === EnrollmentStatus::MenungguPembayaran) {
                $payment->enrollment->update([
                    'status' => EnrollmentStatus::Kedaluwarsa,
                ]);
            }

            $markedExpired++;
            $this->line("Order {$payment->order_id} ditandai kedaluwarsa. Kursi pendaftaran dilepaskan.");
        }

        $this->info("Selesai. Terverifikasi lunas: {$reconciledPaid}, Ditandai kedaluwarsa: {$markedExpired}.");

        return self::SUCCESS;
    }
}
