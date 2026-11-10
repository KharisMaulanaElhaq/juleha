<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\MidtransService;
use App\Services\PaymentService;
use App\Services\RefundService;
use DomainException;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected MidtransService $midtransService,
    ) {}

    /**
     * Tampilkan ringkasan pesanan pembayaran dan antarmuka Snap.
     */
    public function show(string $orderId): View|RedirectResponse
    {
        $payment = Payment::with(['event', 'enrollment', 'user'])
            ->where('order_id', $orderId)
            ->firstOrFail();

        Gate::authorize('view', $payment);

        // Jika Snap token belum ada dan pembayaran masih dapat dibayar, coba minta token ulang
        if (empty($payment->snap_token) && $payment->canBePaid() && $this->midtransService->isConfigured()) {
            $user = $payment->user;
            $event = $payment->event;

            $itemDetails = [
                [
                    'id' => 'EVENT-'.$event->id,
                    'price' => $payment->base_amount,
                    'quantity' => 1,
                    'name' => mb_strimwidth($event->title, 0, 50, ''),
                ],
            ];

            if ($payment->service_fee > 0) {
                $itemDetails[] = [
                    'id' => 'FEE-'.$payment->order_id,
                    'price' => $payment->service_fee,
                    'quantity' => 1,
                    'name' => mb_strimwidth($this->paymentService->getServiceFeeLabel(), 0, 50, ''),
                ];
            }

            $payload = [
                'transaction_details' => [
                    'order_id' => $payment->order_id,
                    'gross_amount' => $payment->amount,
                ],
                'item_details' => $itemDetails,
                'customer_details' => [
                    'first_name' => mb_strimwidth($user->name, 0, 50, ''),
                    'email' => $user->email,
                    'phone' => (string) ($user->profile?->phone ?? ''),
                ],
                'expiry' => [
                    'start_time' => now()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                    'unit' => 'hours',
                    'duration' => $this->paymentService->getExpiryHours(),
                ],
            ];

            try {
                $snap = $this->midtransService->createSnapTransaction($payload);
                $payment->update([
                    'snap_token' => $snap['token'] ?? null,
                    'snap_redirect_url' => $snap['redirect_url'] ?? null,
                ]);
            } catch (Exception) {
                // Abaikan kesalahan sementara, halaman tetap dapat dibuka
            }
        }

        return view('pages.participant.payment-summary', [
            'payment' => $payment,
            'event' => $payment->event,
            'user' => $payment->user,
            'snapJsUrl' => $this->midtransService->getSnapJsUrl(),
            'clientKey' => $this->midtransService->getClientKey(),
            'isSandbox' => $this->midtransService->isSandbox(),
            'isConfigured' => $this->midtransService->isConfigured(),
        ]);
    }

    /**
     * Cek status pembayaran ke Midtrans Status API secara langsung.
     */
    public function checkStatus(string $orderId): RedirectResponse
    {
        $payment = Payment::where('order_id', $orderId)->firstOrFail();
        Gate::authorize('view', $payment);

        if (! $payment->isPaid()) {
            $statusData = $this->midtransService->getTransactionStatus($payment->order_id);

            if ($statusData && isset($statusData['transaction_status'])) {
                $this->paymentService->syncPaymentStatus($payment, $statusData, 'user_check');
                $payment->refresh();
            }
        }

        if ($payment->isPaid()) {
            return redirect()->route('participant.payment.show', $payment->order_id)
                ->with('success', 'Pembayaran diterima! Pendaftaran Anda sedang diperiksa oleh panitia.');
        }

        if ($payment->isExpired()) {
            return redirect()->route('participant.payment.show', $payment->order_id)
                ->with('warning', 'Waktu pembayaran telah kedaluwarsa. Kursi pendaftaran telah dilepas kembali.');
        }

        return redirect()->route('participant.payment.show', $payment->order_id)
            ->with('info', 'Status pembayaran saat ini: '.$payment->status->label().'.');
    }

    /**
     * Batalkan pesanan pembayaran yang belum dibayar oleh peserta.
     */
    public function cancel(Request $request, string $orderId): RedirectResponse
    {
        $payment = Payment::where('order_id', $orderId)->firstOrFail();
        Gate::authorize('cancel', $payment);

        try {
            $this->paymentService->cancelPayment($payment, Auth::user());

            return redirect()->route('dashboard')
                ->with('success', 'Pesanan pembayaran pendaftaran berhasil dibatalkan.');
        } catch (DomainException $e) {
            return redirect()->route('participant.payment.show', $payment->order_id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Peserta mengajukan pembatalan kegiatan berbayar (maksimal H-7 sebelum hari pelaksanaan, zona Asia/Jakarta).
     */
    public function requestCancellation(Request $request, string $orderId): RedirectResponse
    {
        $payment = Payment::with(['enrollment.event', 'user'])
            ->where('order_id', $orderId)
            ->firstOrFail();

        Gate::authorize('view', $payment);

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|min:5|max:1000',
        ], [
            'cancellation_reason.required' => 'Alasan pembatalan kegiatan wajib diisi.',
            'cancellation_reason.min' => 'Mohon jelaskan alasan pembatalan dengan minimal 5 karakter.',
            'cancellation_reason.max' => 'Alasan pembatalan maksimal 1000 karakter.',
        ]);

        $enrollment = $payment->enrollment;
        if (! $enrollment) {
            return redirect()->back()->with('error', 'Data pendaftaran kegiatan tidak ditemukan.');
        }

        try {
            app(RefundService::class)->requestCancellation($enrollment, Auth::user(), $validated['cancellation_reason']);

            return redirect()->route('participant.payment.show', $payment->order_id)
                ->with('success', 'Permohonan pembatalan pendaftaran Anda telah berhasil diajukan dan sedang menunggu peninjauan panitia.');
        } catch (DomainException $e) {
            return redirect()->route('participant.payment.show', $payment->order_id)
                ->with('error', $e->getMessage());
        }
    }
}
