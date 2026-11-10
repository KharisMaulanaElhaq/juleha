<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Event;
use App\Models\Payment;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge(Payment::count()),

            'paid' => Tab::make('Lunas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PaymentStatus::Paid))
                ->badge(Payment::where('status', PaymentStatus::Paid)->count())
                ->badgeColor('success'),

            'pending' => Tab::make('Menunggu')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PaymentStatus::Pending))
                ->badge(Payment::where('status', PaymentStatus::Pending)->count())
                ->badgeColor('warning'),

            'expired' => Tab::make('Kedaluwarsa')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PaymentStatus::Expired))
                ->badge(Payment::where('status', PaymentStatus::Expired)->count())
                ->badgeColor('gray'),

            'refunds' => Tab::make('Pengembalian')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', [PaymentStatus::Refunded, PaymentStatus::PartiallyRefunded]))
                ->badge(Payment::whereIn('status', [PaymentStatus::Refunded, PaymentStatus::PartiallyRefunded])->count())
                ->badgeColor('danger'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rekap_kegiatan')
                ->label('Rekap per Kegiatan')
                ->icon('heroicon-o-chart-bar')
                ->color('gray')
                ->modalHeading('Rekap Pembayaran per Kegiatan')
                ->modalDescription('Ringkasan status transaksi pembayaran pendaftaran, total penerimaan, dan pengembalian dana per kegiatan.')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Tutup')
                ->form([
                    Placeholder::make('rekap_table')
                        ->label('')
                        ->content(function (): HtmlString {
                            $events = Event::has('payments')
                                ->orWhere(fn ($q) => $q->whereNotNull('fee')->where('fee', '>', 0))
                                ->with(['payments.refunds'])
                                ->orderBy('starts_at', 'desc')
                                ->get();

                            if ($events->isEmpty()) {
                                return new HtmlString('<p class="text-sm text-gray-500 py-4 text-center">Belum ada kegiatan dengan data transaksi pembayaran.</p>');
                            }

                            $html = '<div class="overflow-x-auto"><table class="w-full text-xs text-left border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">';
                            $html .= '<thead class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 font-semibold uppercase text-[10px] tracking-wider">';
                            $html .= '<tr>';
                            $html .= '<th class="p-2.5">Kegiatan</th>';
                            $html .= '<th class="p-2.5 text-center text-emerald-600">Lunas</th>';
                            $html .= '<th class="p-2.5 text-center text-amber-600">Menunggu</th>';
                            $html .= '<th class="p-2.5 text-center text-gray-500">Kedaluwarsa</th>';
                            $html .= '<th class="p-2.5 text-right text-emerald-700">Total Pemasukan</th>';
                            $html .= '<th class="p-2.5 text-right text-rose-600">Perlu Dikembalikan</th>';
                            $html .= '</tr></thead><tbody class="divide-y divide-gray-200 dark:divide-gray-700">';

                            $totalSemuaLunas = 0;
                            $totalSemuaMenunggu = 0;
                            $totalSemuaKedaluwarsa = 0;
                            $grandTotalPemasukan = 0;
                            $grandTotalRefund = 0;

                            foreach ($events as $event) {
                                $paidCount = $event->payments->where('status', PaymentStatus::Paid)->count();
                                $pendingCount = $event->payments->where('status', PaymentStatus::Pending)->count();
                                $expiredCount = $event->payments->where('status', PaymentStatus::Expired)->count();

                                $pemasukan = $event->payments->where('status', PaymentStatus::Paid)->sum('amount');

                                $refundsPerlu = $event->payments->flatMap->refunds->where('status', RefundStatus::PerluDikembalikan);
                                $refundCount = $refundsPerlu->count();
                                $refundAmount = $refundsPerlu->sum('amount');

                                $totalSemuaLunas += $paidCount;
                                $totalSemuaMenunggu += $pendingCount;
                                $totalSemuaKedaluwarsa += $expiredCount;
                                $grandTotalPemasukan += $pemasukan;
                                $grandTotalRefund += $refundAmount;

                                $html .= '<tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">';
                                $html .= '<td class="p-2.5 font-medium text-gray-900 dark:text-gray-100">'.e($event->title).'<br><span class="text-[10px] text-gray-500">'.e($event->type?->label() ?? '').' • Biaya: Rp '.number_format($event->fee ?? 0, 0, ',', '.').'</span></td>';
                                $html .= '<td class="p-2.5 text-center font-bold text-emerald-600">'.$paidCount.'</td>';
                                $html .= '<td class="p-2.5 text-center font-semibold text-amber-600">'.$pendingCount.'</td>';
                                $html .= '<td class="p-2.5 text-center text-gray-500">'.$expiredCount.'</td>';
                                $html .= '<td class="p-2.5 text-right font-bold text-emerald-700">Rp '.number_format($pemasukan, 0, ',', '.').'</td>';
                                $html .= '<td class="p-2.5 text-right font-bold '.($refundAmount > 0 ? 'text-rose-600' : 'text-gray-400').'">'.($refundCount > 0 ? $refundCount.' ('.number_format($refundAmount, 0, ',', '.').')' : '-').'</td>';
                                $html .= '</tr>';
                            }

                            $html .= '<tr class="bg-gray-100 dark:bg-gray-800 font-bold text-gray-900 dark:text-gray-100 border-t-2 border-gray-300 dark:border-gray-600">';
                            $html .= '<td class="p-2.5">TOTAL SEMUA</td>';
                            $html .= '<td class="p-2.5 text-center text-emerald-600">'.$totalSemuaLunas.'</td>';
                            $html .= '<td class="p-2.5 text-center text-amber-600">'.$totalSemuaMenunggu.'</td>';
                            $html .= '<td class="p-2.5 text-center text-gray-500">'.$totalSemuaKedaluwarsa.'</td>';
                            $html .= '<td class="p-2.5 text-right text-emerald-700">Rp '.number_format($grandTotalPemasukan, 0, ',', '.').'</td>';
                            $html .= '<td class="p-2.5 text-right text-rose-600">Rp '.number_format($grandTotalRefund, 0, ',', '.').'</td>';
                            $html .= '</tr>';

                            $html .= '</tbody></table></div>';

                            return new HtmlString($html);
                        }),
                ]),
        ];
    }
}
