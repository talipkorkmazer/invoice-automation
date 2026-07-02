<?php

namespace App\Filament\Resources\InvoiceRuns;

use App\Filament\Resources\InvoiceRuns\Pages\CreateInvoiceRun;
use App\Filament\Resources\InvoiceRuns\Pages\EditInvoiceRun;
use App\Filament\Resources\InvoiceRuns\Pages\ListInvoiceRuns;
use App\Filament\Resources\InvoiceRuns\Schemas\InvoiceRunForm;
use App\Filament\Resources\InvoiceRuns\Tables\InvoiceRunsTable;
use App\Models\InvoiceRun;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class InvoiceRunResource extends Resource
{
    protected static ?string $model = InvoiceRun::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = 'Runs';

    public static function form(Schema $schema): Schema
    {
        return InvoiceRunForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoiceRunsTable::configure($table);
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
            'index' => ListInvoiceRuns::route('/'),
            'create' => CreateInvoiceRun::route('/create'),
            'edit' => EditInvoiceRun::route('/{record}/edit'),
        ];
    }
}
