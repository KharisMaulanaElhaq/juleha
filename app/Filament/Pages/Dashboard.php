<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Dasbor';

    protected static string|\UnitEnum|null $navigationGroup = 'Harian';

    protected static ?int $navigationSort = 1;

    /**
     * Return responsive column counts for the dashboard grid.
     * 1 column on mobile (< 768px), 2 columns on desktop (>= 768px).
     *
     * @return int | array<string, ?int>
     */
    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'sm' => 1,
            'md' => 2,
            'lg' => 2,
            'xl' => 2,
            '2xl' => 2,
        ];
    }
}
