<?php

namespace App\Filament\Resources\RecurringInvoiceTemplates\Pages;

use App\Filament\Resources\RecurringInvoiceTemplates\RecurringInvoiceTemplateResource;
use App\Support\TemplateHasher;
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

    protected function afterSave(): void
    {
        $record = $this->record->refresh();
        $hash = app(TemplateHasher::class)->hash($record);

        if ($record->template_hash === $hash) {
            return;
        }

        $record->forceFill([
            'template_hash' => $hash,
            'template_version' => $record->template_version + 1,
        ])->save();

        $this->record = $record->refresh();
    }
}
