<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Models\Payment;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Rincian Pembayaran')
                    ->columns(2)
                    ->schema([
                        Placeholder::make('order_id')
                            ->label('Nomor Pesanan (Order ID)')
                            ->content(fn (?Payment $record): string => $record?->order_id ?? '-'),

                        Placeholder::make('status')
                            ->label('Status Pembayaran')
                            ->content(fn (?Payment $record): string => $record?->status?->label() ?? '-'),

                        Placeholder::make('participant_name')
                            ->label('Peserta (Sesuai KTP)')
                            ->content(fn (?Payment $record): string => $record?->user?->profile?->full_name_ktp ?? $record?->user?->name ?? '-'),

                        Placeholder::make('participant_contact')
                            ->label('Kontak Peserta')
                            ->content(fn (?Payment $record): string => ($record?->user?->email ?? '-').' / '.($record?->user?->profile?->phone ?? '-')),

                        Placeholder::make('event_title')
                            ->label('Kegiatan')
                            ->content(fn (?Payment $record): string => $record?->event?->title ?? '-'),

                        Placeholder::make('payment_type')
                            ->label('Metode Pembayaran')
                            ->content(fn (?Payment $record): string => strtoupper($record?->payment_type ?? 'Online (Midtrans)')),

                        Placeholder::make('formatted_base_amount')
                            ->label('Biaya Pendaftaran Pokok')
                            ->content(fn (?Payment $record): string => $record?->formattedBaseAmount() ?? 'Rp 0'),

                        Placeholder::make('formatted_service_fee')
                            ->label('Biaya Layanan')
                            ->content(fn (?Payment $record): string => $record?->formattedServiceFee() ?? 'Rp 0'),

                        Placeholder::make('formatted_amount')
                            ->label('Total Pembayaran')
                            ->content(fn (?Payment $record): string => $record?->formattedAmount() ?? 'Rp 0'),

                        Placeholder::make('midtrans_transaction_id')
                            ->label('ID Transaksi Midtrans')
                            ->content(fn (?Payment $record): string => $record?->midtrans_transaction_id ?: '-'),

                        Placeholder::make('created_at')
                            ->label('Waktu Tagihan Dibuat')
                            ->content(fn (?Payment $record): string => $record?->created_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB' ?? '-'),

                        Placeholder::make('paid_at')
                            ->label('Waktu Lunas')
                            ->content(fn (?Payment $record): string => $record?->paid_at ? $record->paid_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB' : 'Belum Lunas'),

                        Placeholder::make('expires_at')
                            ->label('Batas Waktu Pembayaran')
                            ->content(fn (?Payment $record): string => $record?->expires_at ? $record->expires_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB' : '-'),
                    ]),
            ]);
    }
}
