<?php

namespace App\Filament\Resources\InvoiceRuns\Pages;

use App\Filament\Resources\InvoiceRuns\InvoiceRunResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInvoiceRun extends EditRecord
{
    protected static string $resource = InvoiceRunResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
