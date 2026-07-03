<?php

namespace App\Filament\Resources\RecurringInvoiceTemplates\Tables;

use App\Enums\InvoiceRunMode;
use App\Enums\InvoiceRunStatus;
use App\Models\InvoiceRun;
use App\Services\InvoiceRuns\InvoiceRunProcessor;
use App\Support\PeriodCalculator;
use App\Support\TemplateHasher;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RecurringInvoiceTemplatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('issuerCompany.name')
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('schedule_day')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('schedule_time')
                    ->searchable(),
                TextColumn::make('period_rule')
                    ->badge()
                    ->searchable(),
                TextColumn::make('auto_send_policy')
                    ->badge()
                    ->searchable(),
                TextColumn::make('currency')
                    ->searchable(),
                TextColumn::make('expected_total')
                    ->numeric()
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
                Action::make('forceDryRun')
                    ->label('Force dry-run')
                    ->icon('heroicon-o-play')
                    ->action(function ($record): void {
                        $record->loadMissing('lineItems');

                        if ($record->lineItems->isEmpty()) {
                            Notification::make()
                                ->danger()
                                ->title('Add at least one line item before dry-run.')
                                ->send();

                            return;
                        }

                        $hash = app(TemplateHasher::class)->hash($record);

                        if ($record->template_hash !== $hash) {
                            $record->forceFill([
                                'template_hash' => $hash,
                                'template_version' => $record->template_version + 1,
                            ])->save();

                            $record = $record->refresh();
                        }

                        $scheduledFor = CarbonImmutable::now($record->timezone ?: config('invoice.timezone'));
                        $period = app(PeriodCalculator::class)->forTemplate($record, $scheduledFor);

                        $run = InvoiceRun::create([
                            'template_id' => $record->id,
                            'issuer_company_id' => $record->issuer_company_id,
                            'customer_id' => $record->customer_id,
                            'idempotency_key' => 'manual:dry-run:'.$record->id.':'.now()->format('YmdHis'),
                            'scheduled_for' => $scheduledFor->utc(),
                            'billing_period_start' => $period['start']->toDateString(),
                            'billing_period_end' => $period['end']->toDateString(),
                            'billing_period_label' => $period['label'],
                            'mode' => InvoiceRunMode::DryRun,
                            'status' => InvoiceRunStatus::Queued,
                            'template_hash' => $record->template_hash,
                        ]);

                        app(InvoiceRunProcessor::class)->process($run);
                    }),
                Action::make('recomputeHash')
                    ->label('Recompute hash')
                    ->icon('heroicon-o-finger-print')
                    ->action(fn ($record) => $record->forceFill([
                        'template_hash' => app(TemplateHasher::class)->hash($record),
                        'template_version' => $record->template_version + 1,
                    ])->save()),
                Action::make('toggleActive')
                    ->label(fn ($record) => $record->is_active ? 'Deactivate' : 'Activate')
                    ->icon('heroicon-o-power')
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->forceFill(['is_active' => ! $record->is_active])->save()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
