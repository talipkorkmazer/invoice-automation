<?php

namespace App\Filament\Widgets;

use App\Enums\ConnectionProvider;
use App\Enums\InvoiceRunStatus;
use App\Models\InvoiceRun;
use App\Models\OAuthConnection;
use App\Models\RecurringInvoiceTemplate;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InvoiceStatusOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Active templates', RecurringInvoiceTemplate::where('is_active', true)->count())
                ->description('Monthly schedules enabled')
                ->icon('heroicon-o-calendar-days'),
            Stat::make('Held / failed runs', InvoiceRun::whereIn('status', [InvoiceRunStatus::Held, InvoiceRunStatus::Failed])->count())
                ->description('Need admin attention')
                ->color('warning')
                ->icon('heroicon-o-exclamation-triangle'),
            Stat::make('Paraşüt', OAuthConnection::forProvider(ConnectionProvider::Parasut)->status->value)
                ->description('OAuth connection')
                ->icon('heroicon-o-link'),
            Stat::make('Gmail', OAuthConnection::forProvider(ConnectionProvider::Google)->status->value)
                ->description('OAuth connection')
                ->icon('heroicon-o-envelope'),
        ];
    }
}
