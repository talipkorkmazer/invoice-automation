<?php

namespace App\Enums;

enum CustomerEInvoiceStatus: string
{
    case Unknown = 'unknown';
    case EInvoiceAvailable = 'e_invoice_available';
    case EArchiveRequired = 'e_archive_required';
}
