<?php

namespace App\Filament\Resources\RecurringInvoiceTemplates\Pages;

use App\Filament\Resources\RecurringInvoiceTemplates\RecurringInvoiceTemplateResource;
use App\Support\TemplateHasher;
use Filament\Resources\Pages\CreateRecord;

class CreateRecurringInvoiceTemplate extends CreateRecord
{
    protected static string $resource = RecurringInvoiceTemplateResource::class;

    protected function afterCreate(): void
    {
        $this->record->forceFill([
            'template_hash' => app(TemplateHasher::class)->hash($this->record->refresh()),
        ])->save();
    }
}
