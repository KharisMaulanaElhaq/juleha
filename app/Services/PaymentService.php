<?php

namespace App\Services;

use App\Models\Event;

class PaymentService
{
    /**
     * Hitung biaya layanan pembayaran di server berdasarkan persentase dan batas maksimal (cap).
     * Dibulatkan ke atas ke Rupiah penuh (ceil).
     */
    public function calculateServiceFee(int $baseFee): int
    {
        if ($baseFee <= 0) {
            return 0;
        }

        $rawPercent = setting('payment_service_fee_percent', '3.00');
        $percent = is_numeric($rawPercent) ? (float) $rawPercent : 3.0;

        $calculated = (int) ceil(($baseFee * $percent) / 100);

        $rawCap = setting('payment_service_fee_cap');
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
        $rawPercent = setting('payment_service_fee_percent', '3.00');

        return is_numeric($rawPercent) ? (float) $rawPercent : 3.0;
    }

    /**
     * Ambil label biaya layanan untuk ditampilkan kepada peserta.
     * Contoh: "Biaya layanan pembayaran (3%)" (jangan dilabeli biaya Midtrans).
     */
    public function getServiceFeeLabel(): string
    {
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
                'name' => mb_strimwidth($event->title, 0, 50, '...'),
            ];

            if ($serviceFee > 0) {
                $itemDetails[] = [
                    'id' => 'FEE-PAYMENT-'.$event->id,
                    'price' => $serviceFee,
                    'quantity' => 1,
                    'name' => $feeLabel,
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
}
