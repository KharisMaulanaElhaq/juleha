<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\EnrollmentStatus;
use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\MidtransService;
use App\Services\PaymentService;
use App\Support\CsvSanitizer;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_id')
                    ->label('Order ID')
                    ->searchable()
                    ->copyable()
                    ->weight('bold')
                    ->description(fn (Payment $record): string => $record->midtrans_transaction_id ?: 'Manual/Belum ada TX ID'),

                TextColumn::make('user.name')
                    ->label('Peserta')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('user', function (Builder $q) use ($search) {
                            $q->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%")
                                ->orWhereHas('profile', function (Builder $sub) use ($search) {
                                    $sub->where('full_name_ktp', 'like', "%{$search}%")
                                        ->orWhere('phone', 'like', "%{$search}%");
                                });
                        });
                    })
                    ->description(fn (Payment $record): string => ($record->user?->email ?? '-').($record->user?->profile?->phone ? ' • '.$record->user->profile->phone : ''))
                    ->weight('semibold'),

                TextColumn::make('event.title')
                    ->label('Kegiatan')
                    ->limit(24)
                    ->tooltip(fn (Payment $record) => $record->event?->title)
                    ->sortable(),

                TextColumn::make('base_amount')
                    ->label('Biaya Pokok')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.'))
                    ->visibleFrom('md'),

                TextColumn::make('service_fee')
                    ->label('Layanan')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.'))
                    ->visibleFrom('lg'),

                TextColumn::make('amount')
                    ->label('Total Bayar')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.'))
                    ->weight('bold')
                    ->color('success')
                    ->sortable(),

                TextColumn::make('payment_type')
                    ->label('Metode')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'bank_transfer' => 'Virtual Account',
                        'credit_card' => 'Kartu Kredit',
                        'gopay', 'qris' => 'QRIS / E-Wallet',
                        'manual_transfer' => 'Transfer Manual (DPD)',
                        'manual_cash' => 'Tunai (Sekretariat)',
                        default => $state ? strtoupper($state) : 'Midtrans',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'manual_transfer', 'manual_cash' => 'warning',
                        default => 'info',
                    }),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->icon(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Pending => 'heroicon-m-clock',
                        PaymentStatus::Paid => 'heroicon-m-check-circle',
                        PaymentStatus::Expired => 'heroicon-m-clock-alert',
                        PaymentStatus::Cancelled => 'heroicon-m-x-circle',
                        PaymentStatus::Failed => 'heroicon-m-exclamation-triangle',
                        PaymentStatus::Refunded, PaymentStatus::PartiallyRefunded => 'heroicon-m-arrow-uturn-left',
                    })
                    ->formatStateUsing(fn (PaymentStatus $state): string => $state->label())
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Paid => 'success',
                        PaymentStatus::Pending => 'warning',
                        PaymentStatus::Expired, PaymentStatus::Cancelled => 'gray',
                        PaymentStatus::Failed => 'danger',
                        PaymentStatus::Refunded, PaymentStatus::PartiallyRefunded => 'primary',
                    }),

                TextColumn::make('created_at')
                    ->label('Waktu Tagihan')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('paid_at')
                    ->label('Waktu Lunas')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(fn (PaymentStatus $s) => [$s->value => $s->label()])),

                SelectFilter::make('event_id')
                    ->relationship('event', 'title')
                    ->label('Filter Kegiatan')
                    ->searchable()
                    ->preload(),

                Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')->label('Dari Tanggal'),
                        DatePicker::make('created_until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['created_from'], fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['created_until'], fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),

                    // Sinkronkan Status via Midtrans Status API
                    Action::make('sync_status')
                        ->label('Sinkronkan Status (API)')
                        ->icon('heroicon-o-arrow-path')
                        ->color('info')
                        ->visible(fn (Payment $record): bool => ! in_array($record->payment_type, ['manual_transfer', 'manual_cash'], true))
                        ->action(function (Payment $record, MidtransService $midtransService, PaymentService $paymentService): void {
                            $statusData = $midtransService->getTransactionStatus($record->order_id);

                            if ($statusData && isset($statusData['transaction_status'])) {
                                $paymentService->syncPaymentStatus($record, $statusData, 'admin_manual_sync');
                                $record->refresh();

                                Notification::make()
                                    ->title('Status Berhasil Disinkronkan')
                                    ->body("Status terkini: {$record->status->label()} (Midtrans: {$statusData['transaction_status']})")
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Gagal Sinkronisasi')
                                    ->body('Tidak dapat mengambil status transaksi dari Midtrans Status API.')
                                    ->danger()
                                    ->send();
                            }
                        }),
                ])->tooltip('Menu Aksi'),
            ])
            ->toolbarActions([
                // Pencatatan Pembayaran Manual (Transfer Langsung / Tunai)
                Action::make('manual_payment')
                    ->label('Catat Pembayaran Manual')
                    ->icon('heroicon-o-plus-circle')
                    ->color('warning')
                    ->visible(fn (): bool => auth()->user()?->isAdminKegiatan() === true)
                    ->form([
                        Select::make('enrollment_id')
                            ->label('Pilih Pendaftaran Peserta')
                            ->options(function (): array {
                                return Enrollment::with(['user', 'event'])
                                    ->whereIn('status', [EnrollmentStatus::MenungguPembayaran, EnrollmentStatus::Menunggu])
                                    ->whereDoesntHave('payment', function ($q) {
                                        $q->where('status', PaymentStatus::Paid);
                                    })
                                    ->latest()
                                    ->get()
                                    ->mapWithKeys(function (Enrollment $en) {
                                        $label = "{$en->user?->name} - {$en->event?->title} ({$en->status->label()})";

                                        return [$en->id => $label];
                                    })
                                    ->toArray();
                            })
                            ->searchable()
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $en = Enrollment::with('event')->find($state);
                                    if ($en && $en->event) {
                                        $base = (int) ($en->event->fee ?? 0);
                                        $set('base_amount', $base);
                                        $set('service_fee', 0);
                                        $set('amount', $base);
                                    }
                                }
                            }),

                        Select::make('payment_type')
                            ->label('Metode Pembayaran Manual')
                            ->options([
                                'manual_transfer' => 'Transfer Manual ke Rekening Resmi DPD',
                                'manual_cash' => 'Tunai di Sekretariat DPD JULEHA',
                            ])
                            ->default('manual_transfer')
                            ->required(),

                        TextInput::make('base_amount')
                            ->label('Biaya Pendaftaran (Rp)')
                            ->numeric()
                            ->required(),

                        TextInput::make('service_fee')
                            ->label('Biaya Layanan (Rp)')
                            ->numeric()
                            ->default(0)
                            ->required(),

                        TextInput::make('amount')
                            ->label('Total Diterima (Rp)')
                            ->numeric()
                            ->required()
                            ->helperText('Nominal total dana yang telah masuk ke rekening DPD / kas bendahara.'),

                        TextInput::make('reference_note')
                            ->label('Nomor Bukti / Kwitansi')
                            ->placeholder('Contoh: BUKTI-BCA-20261110-001')
                            ->nullable(),

                        Textarea::make('reason')
                            ->label('Alasan Pencatatan Manual (Wajib Audit)')
                            ->placeholder('Alasan mengapa pembayaran dicatat manual (misal: peserta bayar tunai di lokasi rapat kerja)...')
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $enrollment = Enrollment::with(['user', 'event'])->findOrFail($data['enrollment_id']);
                        $orderId = Payment::generateOrderId();
                        $baseAmount = (int) $data['base_amount'];
                        $serviceFee = (int) ($data['service_fee'] ?? 0);
                        $totalAmount = (int) $data['amount'];
                        $admin = auth()->user();

                        $payment = Payment::create([
                            'enrollment_id' => $enrollment->id,
                            'user_id' => $enrollment->user_id,
                            'event_id' => $enrollment->event_id,
                            'order_id' => $orderId,
                            'base_amount' => $baseAmount,
                            'service_fee' => $serviceFee,
                            'amount' => $totalAmount,
                            'status' => PaymentStatus::Paid,
                            'payment_type' => $data['payment_type'],
                            'midtrans_transaction_id' => $data['reference_note'] ?? 'MANUAL-'.strtoupper(uniqid()),
                            'paid_at' => now(),
                            'expires_at' => now()->addYear(),
                            'raw_notification' => [
                                'type' => 'manual_recording',
                                'admin_id' => $admin?->id,
                                'admin_name' => $admin?->name,
                                'reason' => $data['reason'],
                                'reference_note' => $data['reference_note'] ?? null,
                                'recorded_at' => now()->toIso8601String(),
                            ],
                        ]);

                        // Perbarui status pendaftaran ke Menunggu diperiksa (bukan langsung diterima)
                        $enrollment->update([
                            'status' => EnrollmentStatus::Menunggu,
                        ]);

                        AuditLog::log('manual_payment_recorded', 'Payment', $payment->id, [
                            'order_id' => $orderId,
                            'enrollment_id' => $enrollment->id,
                            'amount' => $totalAmount,
                            'payment_type' => $data['payment_type'],
                            'reason' => $data['reason'],
                        ], $admin?->id);

                        Notification::make()
                            ->title('Pembayaran Manual Berhasil Dicatat')
                            ->body("Pembayaran {$orderId} sebesar Rp ".number_format($totalAmount, 0, ',', '.').' telah tercatat lunas.')
                            ->success()
                            ->send();
                    }),

                // Ekspor CSV Aman Tanpa NIK
                Action::make('export_csv')
                    ->label('Ekspor Data Pembayaran (CSV)')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('primary')
                    ->action(function (): StreamedResponse {
                        $records = Payment::with(['user.profile', 'event', 'enrollment'])->latest('created_at')->get();
                        $filename = 'pembayaran-juleha-'.date('Y-m-d-His').'.csv';

                        $headers = [
                            'Content-Type' => 'text/csv; charset=UTF-8',
                            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                        ];

                        $callback = function () use ($records) {
                            $handle = fopen('php://output', 'w');
                            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM

                            // Header CSV (TANPA NIK demi kepatuhan privasi)
                            fputcsv($handle, CsvSanitizer::sanitizeRow([
                                'Order ID',
                                'Nama Peserta',
                                'Email Peserta',
                                'Nomor WhatsApp',
                                'Kegiatan',
                                'Jenis Kegiatan',
                                'Biaya Pendaftaran Pokok (Rp)',
                                'Biaya Layanan (Rp)',
                                'Total Pembayaran (Rp)',
                                'Metode Pembayaran',
                                'Status Pembayaran',
                                'ID Transaksi Gateway / Referensi',
                                'Waktu Tagihan Dibuat',
                                'Waktu Lunas',
                            ]));

                            foreach ($records as $item) {
                                fputcsv($handle, CsvSanitizer::sanitizeRow([
                                    $item->order_id,
                                    $item->user?->profile?->full_name_ktp ?? $item->user?->name ?? '-',
                                    $item->user?->email ?? '-',
                                    $item->user?->profile?->phone ?? '-',
                                    $item->event?->title ?? '-',
                                    $item->event?->type?->label() ?? '-',
                                    $item->base_amount,
                                    $item->service_fee,
                                    $item->amount,
                                    $item->payment_type ? strtoupper($item->payment_type) : '-',
                                    $item->status->label(),
                                    $item->midtrans_transaction_id ?: '-',
                                    $item->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                                    $item->paid_at ? $item->paid_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '-',
                                ]));
                            }

                            fclose($handle);
                        };

                        return response()->stream($callback, 200, $headers);
                    }),
            ]);
    }
}
