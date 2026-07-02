<?php

namespace App\Filament\Resources\InvoiceRuns\Pages;

use App\Filament\Resources\InvoiceRuns\InvoiceRunResource;
use Filament\Resources\Pages\CreateRecord;

class CreateInvoiceRun extends CreateRecord
{
    protected static string $resource = InvoiceRunResource::class;
}
