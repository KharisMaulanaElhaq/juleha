<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    public function getServerKey(): string
    {
        return (string) config('services.midtrans.server_key', '');
    }

    public function getClientKey(): string
    {
        return (string) config('services.midtrans.client_key', '');
    }

    public function getMerchantId(): string
    {
        return (string) config('services.midtrans.merchant_id', '');
    }

    public function getEnv(): string
    {
        return (string) config('services.midtrans.env', 'sandbox');
    }

    public function isConfigured(): bool
    {
        return filled($this->getServerKey()) && filled($this->getClientKey());
    }

    public function isSandbox(): bool
    {
        return $this->getEnv() !== 'production';
    }

    public function getSnapJsUrl(): string
    {
        return $this->isSandbox()
            ? 'https://app.sandbox.midtrans.com/snap/snap.js'
            : 'https://app.midtrans.com/snap/snap.js';
    }

    public function getSnapApiUrl(): string
    {
        return $this->isSandbox()
            ? 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            : 'https://app.midtrans.com/snap/v1/transactions';
    }

    public function getStatusApiUrl(string $orderId): string
    {
        $base = $this->isSandbox()
            ? 'https://api.sandbox.midtrans.com'
            : 'https://api.midtrans.com';

        return "{$base}/v2/{$orderId}/status";
    }

    public function getCancelApiUrl(string $orderId): string
    {
        $base = $this->isSandbox()
            ? 'https://api.sandbox.midtrans.com'
            : 'https://api.midtrans.com';

        return "{$base}/v2/{$orderId}/cancel";
    }

    /**
     * Header otorisasi Basic Auth dengan Server Key.
     */
    protected function getAuthHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Basic '.base64_encode($this->getServerKey().':'),
        ];
    }

    /**
     * Buat transaksi Snap baru di Midtrans.
     *
     * @return array{token: string, redirect_url: string}
     *
     * @throws Exception
     */
    public function createSnapTransaction(array $payload): array
    {
        if (! $this->isConfigured()) {
            throw new Exception('Konfigurasi Midtrans belum lengkap.');
        }

        $response = Http::withHeaders($this->getAuthHeaders())
            ->timeout(15)
            ->post($this->getSnapApiUrl(), $payload);

        if ($response->failed()) {
            Log::error('Midtrans Snap error', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            throw new Exception('Gagal membuat transaksi pembayaran: '.($response->json('error_messages.0') ?? 'Terjadi kesalahan sistem.'));
        }

        $json = $response->json();

        return [
            'token' => $json['token'] ?? '',
            'redirect_url' => $json['redirect_url'] ?? '',
        ];
    }

    /**
     * Ambil status transaksi terkini langsung dari Midtrans Status API.
     */
    public function getTransactionStatus(string $orderId): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withHeaders($this->getAuthHeaders())
                ->timeout(10)
                ->get($this->getStatusApiUrl($orderId));

            if ($response->successful()) {
                return $response->json();
            }

            Log::warning('Midtrans Status API returned non-200', [
                'order_id' => $orderId,
                'status' => $response->status(),
            ]);

            return null;
        } catch (Exception $e) {
            Log::error('Midtrans Status API exception', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Batalkan transaksi di Midtrans jika masih pending.
     */
    public function cancelTransaction(string $orderId): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            $response = Http::withHeaders($this->getAuthHeaders())
                ->timeout(10)
                ->post($this->getCancelApiUrl($orderId));

            return $response->successful();
        } catch (Exception $e) {
            Log::error('Midtrans Cancel API exception', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Verifikasi signature key dari notifikasi Midtrans.
     * Formula: SHA512(order_id + status_code + gross_amount + ServerKey)
     */
    public function verifySignatureKey(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = $this->getServerKey();
        if (empty($serverKey)) {
            return false;
        }

        $input = $orderId.$statusCode.$grossAmount.$serverKey;
        $computed = hash('sha512', $input);

        return hash_equals($computed, $signatureKey);
    }
}
