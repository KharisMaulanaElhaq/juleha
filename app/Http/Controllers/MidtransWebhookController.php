<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\MidtransService;
use App\Services\PaymentService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function __construct(
        protected MidtransService $midtransService,
        protected PaymentService $paymentService,
    ) {}

    /**
     * Tangani notifikasi HTTP (webhook) dari Midtrans secara idempoten.
     */
    public function handleNotification(Request $request): JsonResponse
    {
        $payload = $request->json()->all();

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if (empty($orderId) || empty($statusCode) || empty($grossAmount) || empty($signatureKey)) {
            Log::warning('Midtrans Webhook: Payload tidak lengkap', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'Payload tidak lengkap.'], 400);
        }

        // 1. Verifikasi signature key sesuai dokumentasi resmi Midtrans (SHA512)
        $isValidSignature = $this->midtransService->verifySignatureKey($orderId, $statusCode, $grossAmount, $signatureKey);
        if (! $isValidSignature) {
            Log::warning('Midtrans Webhook: Tanda tangan digital (signature) tidak valid', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'Tanda tangan digital tidak valid.'], 403);
        }

        // 2. Cari data pembayaran di database
        $payment = Payment::with(['enrollment', 'user', 'event'])
            ->where('order_id', $orderId)
            ->first();

        if (! $payment) {
            Log::warning('Midtrans Webhook: Data pembayaran tidak ditemukan', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'Data pembayaran tidak ditemukan.'], 404);
        }

        // 3. Validasi ulang ke Status API Midtrans sebelum mengubah data di database
        $statusApiData = $this->midtransService->getTransactionStatus($orderId);
        if (! $statusApiData || ! isset($statusApiData['transaction_status'])) {
            Log::error('Midtrans Webhook: Gagal memvalidasi ulang ke Status API', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'Gagal validasi ke Status API.'], 502);
        }

        // 4. Cocokkan nominal dari Status API dengan payments.amount
        $apiGrossAmount = (int) round((float) ($statusApiData['gross_amount'] ?? 0));
        if ($apiGrossAmount !== (int) $payment->amount) {
            Log::error('Midtrans Webhook: Ketidaksesuaian nominal pembayaran', [
                'order_id' => $orderId,
                'api_gross_amount' => $apiGrossAmount,
                'payment_amount' => $payment->amount,
            ]);

            return response()->json(['message' => 'Ketidaksesuaian nominal pembayaran.'], 400);
        }

        // 5. Sinkronkan status secara idempoten
        try {
            $this->paymentService->syncPaymentStatus($payment, $statusApiData, 'webhook');
        } catch (Exception $e) {
            Log::error('Midtrans Webhook: Terjadi kesalahan saat sinkronisasi status', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Gagal sinkronisasi status.'], 500);
        }

        return response()->json([
            'status' => 'success',
            'order_id' => $orderId,
        ]);
    }
}
