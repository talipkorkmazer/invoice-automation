<?php

namespace App\Filament\Resources\RecurringInvoiceTemplates\Pages;

use App\Filament\Resources\RecurringInvoiceTemplates\RecurringInvoiceTemplateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRecurringInvoiceTemplate extends EditRecord
{
    protected static string $resource = RecurringInvoiceTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
