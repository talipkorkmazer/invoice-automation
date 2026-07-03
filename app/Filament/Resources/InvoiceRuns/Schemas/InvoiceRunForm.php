<?php

namespace App\Filament\Resources\InvoiceRuns\Schemas;

use App\Enums\EDocumentType;
use App\Enums\InvoiceRunMode;
use App\Enums\InvoiceRunStatus;
use App\Support\JsonFormField;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InvoiceRunForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('template_id')
                    ->relationship('template', 'name')
                    ->required(),
                Select::make('issuer_company_id')
                    ->relationship('issuerCompany', 'name')
                    ->required(),
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->required(),
                TextInput::make('idempotency_key')
                    ->required(),
                DateTimePicker::make('scheduled_for')
                    ->required(),
                DatePicker::make('billing_period_start')
                    ->required(),
                DatePicker::make('billing_period_end')
                    ->required(),
                TextInput::make('billing_period_label')
                    ->required(),
                Select::make('mode')
                    ->options(InvoiceRunMode::class)
                    ->default('dry_run')
                    ->required(),
                Select::make('status')
                    ->options(InvoiceRunStatus::class)
                    ->default('queued')
                    ->required(),
                Textarea::make('hold_reason')
                    ->columnSpanFull(),
                Textarea::make('warnings')
                    ->json()
                    ->formatStateUsing(fn (mixed $state): string => JsonFormField::prettyJson($state))
                    ->dehydrateStateUsing(fn (mixed $state): array => JsonFormField::array($state))
                    ->columnSpanFull(),
                TextInput::make('template_hash')
                    ->required(),
                Textarea::make('rendered_invoice_payload')
                    ->json()
                    ->formatStateUsing(fn (mixed $state): string => JsonFormField::prettyJson($state))
                    ->dehydrateStateUsing(fn (mixed $state): array => JsonFormField::array($state))
                    ->columnSpanFull(),
                Textarea::make('rendered_email_subject')
                    ->columnSpanFull(),
                Textarea::make('rendered_email_body')
                    ->columnSpanFull(),
                TextInput::make('amount_total')
                    ->numeric(),
                TextInput::make('currency'),
                TextInput::make('parasut_sales_invoice_id'),
                TextInput::make('parasut_trackable_job_id'),
                Select::make('parasut_e_document_type')
                    ->options(EDocumentType::class),
                TextInput::make('parasut_e_document_id'),
                TextInput::make('parasut_invoice_number'),
                TextInput::make('parasut_uuid'),
                TextInput::make('pdf_storage_path'),
                TextInput::make('pdf_sha256'),
                TextInput::make('gmail_message_id'),
                Textarea::make('duplicate_check_payload')
                    ->json()
                    ->formatStateUsing(fn (mixed $state): string => JsonFormField::prettyJson($state))
                    ->dehydrateStateUsing(fn (mixed $state): array => JsonFormField::array($state))
                    ->columnSpanFull(),
                TextInput::make('approved_by')
                    ->numeric(),
                DateTimePicker::make('approved_at'),
                DateTimePicker::make('started_at'),
                DateTimePicker::make('finished_at'),
                DateTimePicker::make('failed_at'),
                TextInput::make('failure_code'),
                Textarea::make('failure_message')
                    ->columnSpanFull(),
                TextInput::make('retry_count')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
