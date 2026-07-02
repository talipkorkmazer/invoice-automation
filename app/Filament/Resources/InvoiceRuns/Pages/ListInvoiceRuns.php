<?php

namespace App\Filament\Resources\InvoiceRuns\Pages;

use App\Filament\Resources\InvoiceRuns\InvoiceRunResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInvoiceRuns extends ListRecords
{
    protected static string $resource = InvoiceRunResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
