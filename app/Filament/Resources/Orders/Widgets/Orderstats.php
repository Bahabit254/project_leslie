<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class Orderstats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Orders', Order::where('status', 'pending')->count())
                ->description('Pending Orders')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning'),

            Stat::make('Orders', Order::where('status', 'processing')->count())
                ->description('Processing Orders')
                ->descriptionIcon('heroicon-o-cog')
                ->color('primary'),

            Stat::make('Orders', Order::where('status', 'completed')->count())
                ->description('Completed Orders')
                ->descriptionIcon('heroicon-o-check')
                ->color('success'),

            Stat::make('Orders', Order::where('status', 'cancelled')->count())
                ->description('Cancelled Orders')
                ->descriptionIcon('heroicon-o-x-mark')
                ->color('danger'),
        ];
    }

    public function getTabs(): array
    {
        $statuses = ['pending', 'processing', 'completed', 'cancelled'];

        $tabs = [];
        foreach ($statuses as $status) {
            // Fetch count for each status dynamically
            $count = Order::where('status', $status)->count();
            // Optionally format the label with the count
            $tabs[$status] = ucfirst($status) . " ({$count})";
        }

        return $tabs;
    }
}
