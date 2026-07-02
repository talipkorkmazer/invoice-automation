<?php

namespace App\Filament\Resources\RecurringInvoiceTemplates;

use App\Filament\Resources\RecurringInvoiceTemplates\Pages\CreateRecurringInvoiceTemplate;
use App\Filament\Resources\RecurringInvoiceTemplates\Pages\EditRecurringInvoiceTemplate;
use App\Filament\Resources\RecurringInvoiceTemplates\Pages\ListRecurringInvoiceTemplates;
use App\Filament\Resources\RecurringInvoiceTemplates\Schemas\RecurringInvoiceTemplateForm;
use App\Filament\Resources\RecurringInvoiceTemplates\Tables\RecurringInvoiceTemplatesTable;
use App\Models\RecurringInvoiceTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RecurringInvoiceTemplateResource extends Resource
{
    protected static ?string $model = RecurringInvoiceTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Templates';

    public static function form(Schema $schema): Schema
    {
        return RecurringInvoiceTemplateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RecurringInvoiceTemplatesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRecurringInvoiceTemplates::route('/'),
            'create' => CreateRecurringInvoiceTemplate::route('/create'),
            'edit' => EditRecurringInvoiceTemplate::route('/{record}/edit'),
        ];
    }
}
