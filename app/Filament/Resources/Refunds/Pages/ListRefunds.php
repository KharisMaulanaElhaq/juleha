<?php

namespace App\Filament\Resources\Refunds\Pages;

use App\Enums\RefundStatus;
use App\Filament\Resources\Refunds\RefundResource;
use App\Models\Refund;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListRefunds extends ListRecords
{
    protected static string $resource = RefundResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua')
                ->badge(Refund::count()),

            'perlu' => Tab::make('Perlu Dikembalikan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', RefundStatus::PerluDikembalikan))
                ->badge(Refund::where('status', RefundStatus::PerluDikembalikan)->count())
                ->badgeColor('danger'),

            'diproses' => Tab::make('Sedang Diproses')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', RefundStatus::Diproses))
                ->badge(Refund::where('status', RefundStatus::Diproses)->count())
                ->badgeColor('warning'),

            'selesai' => Tab::make('Selesai')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', RefundStatus::Selesai))
                ->badge(Refund::where('status', RefundStatus::Selesai)->count())
                ->badgeColor('success'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}

