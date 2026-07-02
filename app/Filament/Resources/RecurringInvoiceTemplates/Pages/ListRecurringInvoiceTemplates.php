<?php

namespace App\Filament\Resources\RecurringInvoiceTemplates\Pages;

use App\Filament\Resources\RecurringInvoiceTemplates\RecurringInvoiceTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRecurringInvoiceTemplates extends ListRecords
{
    protected static string $resource = RecurringInvoiceTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
