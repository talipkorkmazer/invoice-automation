<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Services\Parasut\ParasutInvoiceService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('issuerCompany.name')
                    ->searchable(),
                TextColumn::make('parasut_contact_id')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('tax_number')
                    ->searchable(),
                TextColumn::make('tax_office')
                    ->searchable(),
                TextColumn::make('email_snapshot')
                    ->searchable(),
                TextColumn::make('e_invoice_status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('e_invoice_inbox_address')
                    ->searchable(),
                TextColumn::make('e_invoice_checked_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('checkEInvoice')
                    ->label('Check e-Fatura')
                    ->icon('heroicon-o-arrow-path')
                    ->action(fn ($record) => app(ParasutInvoiceService::class)->checkEInvoiceInbox($record))
                    ->requiresConfirmation(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
