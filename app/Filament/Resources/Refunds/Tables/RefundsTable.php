<?php

namespace App\Filament\Resources\Refunds\Tables;

use App\Enums\RefundStatus;
use App\Enums\RefundType;
use App\Models\Refund;
use App\Services\MidtransService;
use App\Services\RefundService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class RefundsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('payment.order_id')
                    ->label('Order ID')
                    ->searchable()
                    ->copyable()
                    ->weight('bold')
                    ->description(fn (Refund $record): string => $record->payment?->midtrans_transaction_id ?: 'Manual/Internal'),

                TextColumn::make('user.name')
                    ->label('Peserta')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('user', function (Builder $q) use ($search) {
                            $q->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                    })
                    ->description(fn (Refund $record): string => ($record->user?->email ?? '-').($record->user?->profile?->phone ? ' • '.$record->user->profile->phone : ''))
                    ->weight('semibold'),

                TextColumn::make('enrollment.event.title')
                    ->label('Kegiatan')
                    ->limit(24)
                    ->tooltip(fn (Refund $record) => $record->enrollment?->event?->title),

                TextColumn::make('amount')
                    ->label('Jumlah Refund')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.'))
                    ->weight('bold')
                    ->color('danger')
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Alasan / Jenis')
                    ->badge()
                    ->formatStateUsing(fn (RefundType $state): string => $state->label())
                    ->color(fn (RefundType $state): string => match ($state) {
                        RefundType::DitolakPanitia => 'danger',
                        RefundType::DibatalkanPeserta => 'warning',
                        RefundType::KegiatanDibatalkan => 'info',
                        RefundType::Ganda => 'secondary',
                    }),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (RefundStatus $state): string => $state->label())
                    ->color(fn (RefundStatus $state): string => match ($state) {
                        RefundStatus::PerluDikembalikan => 'danger',
                        RefundStatus::Diproses => 'warning',
                        RefundStatus::Selesai => 'success',
                    }),

                TextColumn::make('reason')
                    ->label('Catatan Alasan')
                    ->limit(25)
                    ->tooltip(fn (Refund $record): ?string => $record->reason)
                    ->toggleable(),

                TextColumn::make('notes')
                    ->label('Bukti Penyelesaian')
                    ->limit(25)
                    ->tooltip(fn (Refund $record): ?string => $record->notes)
                    ->toggleable(),

                TextColumn::make('processor.name')
                    ->label('Diproses Oleh')
                    ->default('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Waktu Pengajuan')
                    ->dateTime('d M Y H:i', timezone: 'Asia/Jakarta')
                    ->sortable(),

                TextColumn::make('processed_at')
                    ->label('Waktu Selesai')
                    ->dateTime('d M Y H:i', timezone: 'Asia/Jakarta')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Pengembalian')
                    ->options([
                        RefundStatus::PerluDikembalikan->value => RefundStatus::PerluDikembalikan->label(),
                        RefundStatus::Diproses->value => RefundStatus::Diproses->label(),
                        RefundStatus::Selesai->value => RefundStatus::Selesai->label(),
                    ]),

                SelectFilter::make('type')
                    ->label('Jenis Pengembalian')
                    ->options([
                        RefundType::DitolakPanitia->value => RefundType::DitolakPanitia->label(),
                        RefundType::DibatalkanPeserta->value => RefundType::DibatalkanPeserta->label(),
                        RefundType::KegiatanDibatalkan->value => RefundType::KegiatanDibatalkan->label(),
                        RefundType::Ganda->value => RefundType::Ganda->label(),
                    ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    // Rincian Pengembalian
                    Action::make('detail')
                        ->label('Rincian')
                        ->icon('heroicon-o-eye')
                        ->color('gray')
                        ->modalHeading(fn (Refund $record): string => 'Rincian Pengembalian Dana: '.$record->payment?->order_id)
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Tutup')
                        ->form([
                            Placeholder::make('refund_detail_html')
                                ->label('')
                                ->content(fn (Refund $record): HtmlString => new HtmlString('
                                    <div class="space-y-3 text-xs">
                                        <div class="grid grid-cols-2 gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                            <div>
                                                <span class="text-gray-500 block">Order ID:</span>
                                                <strong class="font-mono">'.e($record->payment?->order_id ?? '-').'</strong>
                                            </div>
                                            <div>
                                                <span class="text-gray-500 block">Nama Peserta:</span>
                                                <strong>'.e($record->user?->name ?? '-').'</strong> ('.e($record->user?->email ?? '-').')
                                            </div>
                                            <div>
                                                <span class="text-gray-500 block">Kegiatan:</span>
                                                <strong>'.e($record->enrollment?->event?->title ?? '-').'</strong>
                                            </div>
                                            <div>
                                                <span class="text-gray-500 block">Nominal Refund:</span>
                                                <strong class="text-rose-600 text-sm">Rp '.number_format($record->amount, 0, ',', '.').'</strong>
                                            </div>
                                            <div>
                                                <span class="text-gray-500 block">Jenis Refund:</span>
                                                <span class="font-semibold">'.e($record->type->label()).'</span>
                                            </div>
                                            <div>
                                                <span class="text-gray-500 block">Status:</span>
                                                <span class="font-semibold">'.e($record->status->label()).'</span>
                                            </div>
                                        </div>
                                        <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                                            <span class="text-gray-500 block mb-1">Alasan Pengembalian:</span>
                                            <p class="text-gray-800 dark:text-gray-200">'.e($record->reason ?? '-').'</p>
                                        </div>
                                        '.($record->notes ? '
                                        <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200">
                                            <span class="font-semibold block mb-1">Catatan / Bukti Penyelesaian:</span>
                                            <p>'.e($record->notes).'</p>
                                            <span class="text-[11px] text-gray-500 block mt-1">Diproses oleh '.e($record->processor?->name ?? 'Admin').' pada '.($record->processed_at ? $record->processed_at->timezone('Asia/Jakarta')->format('d M Y H:i') : '-').'</span>
                                        </div>' : '').'
                                        <div class="p-3 rounded-lg bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-blue-900 dark:text-blue-200 text-[11px]">
                                            <strong>Prosedur Pengembalian Dana:</strong> Pengembalian dana dilakukan oleh Bendahara Panitia secara manual atau melalui portal Midtrans. Sistem DPD JULEHA Brebes mematuhi UU PDP dan tidak menyimpan nomor rekening bank peserta. Hubungi peserta secara langsung melalui WhatsApp atau Email untuk koordinasi pengembalian bila menggunakan transfer manual.
                                        </div>
                                    </div>
                                ')),
                        ]),

                    // Tandai Diproses
                    Action::make('mark_processing')
                        ->label('Tandai Sedang Diproses')
                        ->icon('heroicon-o-arrow-path')
                        ->color('warning')
                        ->visible(fn (Refund $record): bool => $record->status === RefundStatus::PerluDikembalikan && auth()->user()?->isAdminKegiatan() === true)
                        ->form([
                            Textarea::make('notes')
                                ->label('Catatan Proses (Opsional)')
                                ->placeholder('Contoh: Sedang dalam antrean pengembalian bendahara / menunggu verifikasi bank...'),
                        ])
                        ->action(function (Refund $record, array $data): void {
                            app(RefundService::class)->processRefund(
                                $record,
                                auth()->user(),
                                $data['notes'] ?? null
                            );

                            Notification::make()
                                ->title('Status Refund Diperbarui')
                                ->body('Pengembalian dana ditandai sedang diproses.')
                                ->info()
                                ->send();
                        }),

                    // Tandai Selesai
                    Action::make('mark_completed')
                        ->label('Tandai Selesai (Dana Dikembalikan)')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->visible(fn (Refund $record): bool => $record->status !== RefundStatus::Selesai && auth()->user()?->isAdminKegiatan() === true)
                        ->form([
                            Textarea::make('notes')
                                ->label('Bukti Penyelesaian / Nomor Referensi Transaksi (Wajib)')
                                ->placeholder('Contoh: Telah ditransfer manual via Bank BCA Ref #99281729 pada 10 Nov 2026 atau telah direfund via dasbor Midtrans.')
                                ->required(),
                        ])
                        ->action(function (Refund $record, array $data): void {
                            app(RefundService::class)->completeRefund(
                                $record,
                                auth()->user(),
                                $data['notes']
                            );

                            Notification::make()
                                ->title('Pengembalian Dana Selesai')
                                ->body('Pengembalian dana berhasil ditandai selesai dan tercatat di Log Audit.')
                                ->success()
                                ->send();
                        }),

                    // Sinkronkan status dari Midtrans
                    Action::make('sync_midtrans')
                        ->label('Cek Status Midtrans')
                        ->icon('heroicon-o-arrow-path')
                        ->color('gray')
                        ->visible(fn (Refund $record): bool => ! empty($record->payment?->midtrans_transaction_id))
                        ->action(function (Refund $record): void {
                            if (! $record->payment) {
                                return;
                            }

                            $status = app(MidtransService::class)->getTransactionStatus($record->payment->order_id);

                            if (! $status) {
                                Notification::make()
                                    ->title('Gagal Terhubung')
                                    ->body('Tidak dapat memeriksa status transaksi di Midtrans.')
                                    ->danger()
                                    ->send();

                                return;
                            }

                            $txStatus = $status['transaction_status'] ?? null;
                            if (in_array($txStatus, ['refund', 'partial_refund'])) {
                                app(RefundService::class)->completeRefund(
                                    $record,
                                    auth()->user(),
                                    'Dikonfirmasi selesai otomatis dari Status API Midtrans (Status: '.$txStatus.').'
                                );

                                Notification::make()
                                    ->title('Midtrans Melaporkan Refund')
                                    ->body('Pengembalian dana terkonfirmasi oleh sistem Midtrans.')
                                    ->success()
                                    ->send();
                            } else {
                                Notification::make()
                                    ->title('Status Midtrans: '.($txStatus ?: 'Belum ada update'))
                                    ->body('Midtrans belum mencatat pengembalian dana selesai untuk transaksi ini.')
                                    ->info()
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }
}
