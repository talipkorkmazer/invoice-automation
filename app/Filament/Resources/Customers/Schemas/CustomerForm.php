<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Enums\CustomerEInvoiceStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('issuer_company_id')
                    ->relationship('issuerCompany', 'name')
                    ->required(),
                TextInput::make('parasut_contact_id')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('tax_number'),
                TextInput::make('tax_office'),
                TextInput::make('email_snapshot')
                    ->email(),
                Select::make('e_invoice_status')
                    ->options(CustomerEInvoiceStatus::class)
                    ->default('unknown')
                    ->required(),
                TextInput::make('e_invoice_inbox_address'),
                DateTimePicker::make('e_invoice_checked_at'),
                Textarea::make('raw_contact_payload')
                    ->columnSpanFull(),
            ]);
    }
}
