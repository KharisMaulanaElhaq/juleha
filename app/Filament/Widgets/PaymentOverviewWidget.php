<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\Payment;
use App\Models\Refund;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class PaymentOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'sm' => 'full',
        'md' => 'full',
        'lg' => 'full',
        'xl' => 'full',
    ];

    protected int|array|null $columns = [
        'default' => 2,
        'sm' => 2,
        'md' => 4,
        'lg' => 4,
        'xl' => 4,
    ];

    public static function canView(): bool
    {
        $user = Auth::user();

        // Hanya untuk super_admin dan admin_kegiatan; editor_konten tidak dapat melihat
        return $user && $user->isAdminKegiatan();
    }

    protected function getStats(): array
    {
        $pendingPaymentsCount = Payment::where('status', PaymentStatus::Pending)->count();

        $paidTodayPayments = Payment::where('status', PaymentStatus::Paid)
            ->whereDate('paid_at', today())
            ->get();
        $paidTodayCount = $paidTodayPayments->count();
        $paidTodayAmount = $paidTodayPayments->sum('amount');

        $refundsPerlu = Refund::where('status', RefundStatus::PerluDikembalikan)->get();
        $refundsPerluCount = $refundsPerlu->count();
        $refundsPerluAmount = $refundsPerlu->sum('amount');

        $problemPaymentsCount = Payment::whereIn('status', [PaymentStatus::Failed, PaymentStatus::Cancelled, PaymentStatus::Expired])
            ->where('updated_at', '>=', now()->subDays(7))
            ->count();

        return [
            Stat::make(
                'Menunggu Pembayaran',
                new HtmlString('<span class="stat-number">'.$pendingPaymentsCount.'</span> <span class="stat-unit text-xs sm:text-sm font-normal text-gray-500 dark:text-gray-400">pesanan</span>')
            )
                ->description('Batas waktu 24 jam')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingPaymentsCount > 0 ? 'warning' : 'gray')
                ->url(route('filament.admin.resources.payments.index', ['activeTab' => 'pending'])),

            Stat::make(
                'Lunas Hari Ini',
                new HtmlString('<span class="stat-number">'.$paidTodayCount.'</span> <span class="stat-unit text-xs sm:text-sm font-normal text-gray-500 dark:text-gray-400">transaksi</span>')
            )
                ->description($paidTodayAmount > 0 ? 'Total: Rp '.number_format($paidTodayAmount, 0, ',', '.') : 'Belum ada hari ini')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success')
                ->url(route('filament.admin.resources.payments.index', ['activeTab' => 'paid'])),

            Stat::make(
                'Perlu Dikembalikan',
                new HtmlString('<span class="stat-number">'.$refundsPerluCount.'</span> <span class="stat-unit text-xs sm:text-sm font-normal text-gray-500 dark:text-gray-400">permohonan</span>')
            )
                ->description($refundsPerluCount > 0 ? 'Rp '.number_format($refundsPerluAmount, 0, ',', '.').' perlu transfer' : 'Tidak ada antrean refund')
                ->descriptionIcon('heroicon-m-receipt-refund')
                ->color($refundsPerluCount > 0 ? 'danger' : 'gray')
                ->url(route('filament.admin.resources.refunds.index', ['activeTab' => 'perlu'])),

            Stat::make(
                'Pembayaran Bermasalah',
                new HtmlString('<span class="stat-number">'.$problemPaymentsCount.'</span> <span class="stat-unit text-xs sm:text-sm font-normal text-gray-500 dark:text-gray-400">transaksi</span>')
            )
                ->description('Kedaluwarsa/gagal 7 hari')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($problemPaymentsCount > 0 ? 'warning' : 'gray')
                ->url(route('filament.admin.resources.payments.index', ['activeTab' => 'expired'])),
        ];
    }
}
