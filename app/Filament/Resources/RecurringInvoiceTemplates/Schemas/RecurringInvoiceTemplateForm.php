<?php

namespace App\Filament\Resources\RecurringInvoiceTemplates\Schemas;

use App\Enums\AutoSendPolicy;
use App\Enums\PeriodRule;
use App\Support\JsonFormField;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class RecurringInvoiceTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('issuer_company_id')
                    ->relationship('issuerCompany', 'name')
                    ->required(),
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Toggle::make('is_active')
                    ->required(),
                TextInput::make('schedule_day')
                    ->required()
                    ->numeric(),
                TextInput::make('schedule_time')
                    ->required()
                    ->default('09:00'),
                TextInput::make('timezone')
                    ->required()
                    ->default('Europe/Istanbul'),
                Select::make('period_rule')
                    ->options(PeriodRule::class)
                    ->default('previous_month')
                    ->required(),
                TextInput::make('period_offset_months')
                    ->required()
                    ->numeric()
                    ->default(0),
                Select::make('auto_send_policy')
                    ->options(AutoSendPolicy::class)
                    ->default('dry_run_only')
                    ->required(),
                Toggle::make('first_real_run_requires_approval')
                    ->required(),
                TextInput::make('duplicate_strategy')
                    ->required()
                    ->default('block_same_period'),
                TextInput::make('e_document_strategy')
                    ->required()
                    ->default('auto_check_recipient'),
                TextInput::make('source_sales_invoice_id'),
                DatePicker::make('source_invoice_date'),
                DateTimePicker::make('last_cloned_at'),
                TextInput::make('template_version')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('template_hash')
                    ->required(),
                TextInput::make('currency')
                    ->required()
                    ->default('TRL'),
                TextInput::make('expected_total')
                    ->numeric(),
                Textarea::make('invoice_payload_template')
                    ->required()
                    ->json()
                    ->formatStateUsing(fn (mixed $state): string => JsonFormField::prettyJson($state))
                    ->dehydrateStateUsing(fn (mixed $state): array => JsonFormField::requiredArray($state, 'Invoice payload template'))
                    ->columnSpanFull(),
                Textarea::make('email_subject_template')
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('email_body_template')
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('to_recipients')
                    ->required()
                    ->formatStateUsing(fn (mixed $state): string => JsonFormField::recipientLines($state))
                    ->dehydrateStateUsing(fn (mixed $state): array => JsonFormField::recipients($state))
                    ->columnSpanFull(),
                Textarea::make('cc_recipients')
                    ->formatStateUsing(fn (mixed $state): string => JsonFormField::recipientLines($state))
                    ->dehydrateStateUsing(fn (mixed $state): array => JsonFormField::recipients($state))
                    ->columnSpanFull(),
                Textarea::make('bcc_recipients')
                    ->formatStateUsing(fn (mixed $state): string => JsonFormField::recipientLines($state))
                    ->dehydrateStateUsing(fn (mixed $state): array => JsonFormField::recipients($state))
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
