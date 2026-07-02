<?php

namespace App\Filament\Resources\InvoiceRuns\Tables;

use App\Enums\InvoiceRunMode;
use App\Enums\InvoiceRunStatus;
use App\Services\Google\GmailSender;
use App\Services\InvoiceRuns\InvoiceRunProcessor;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoiceRunsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('template.name')
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->searchable(),
                TextColumn::make('scheduled_for')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('billing_period_label')
                    ->searchable(),
                TextColumn::make('mode')
                    ->badge()
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('amount_total')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('currency')
                    ->searchable(),
                TextColumn::make('parasut_e_document_type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('parasut_invoice_number')
                    ->searchable(),
                TextColumn::make('finished_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('failure_code')
                    ->searchable(),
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
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn ($record) => in_array($record->status, [InvoiceRunStatus::AwaitingApproval, InvoiceRunStatus::DryRunReady], true))
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->forceFill([
                        'mode' => InvoiceRunMode::Real,
                        'status' => InvoiceRunStatus::Approved,
                        'approved_by' => auth()->id(),
                        'approved_at' => now(),
                    ])->save()),
                Action::make('retry')
                    ->label('Retry')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn ($record) => in_array($record->status, [InvoiceRunStatus::Held, InvoiceRunStatus::Failed, InvoiceRunStatus::Approved], true))
                    ->requiresConfirmation()
                    ->action(fn ($record) => app(InvoiceRunProcessor::class)->process($record)),
                Action::make('cancel')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => ! in_array($record->status, [InvoiceRunStatus::Sent, InvoiceRunStatus::Cancelled], true))
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->forceFill(['status' => InvoiceRunStatus::Cancelled])->save()),
                Action::make('downloadPdf')
                    ->label('PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn ($record) => filled($record->pdf_storage_path))
                    ->url(fn ($record) => route('admin.invoice-runs.pdf', $record)),
                Action::make('resendEmail')
                    ->label('Resend email')
                    ->icon('heroicon-o-envelope')
                    ->visible(fn ($record) => filled($record->pdf_storage_path))
                    ->requiresConfirmation()
                    ->action(fn ($record) => app(GmailSender::class)->sendRunInvoice($record)),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
