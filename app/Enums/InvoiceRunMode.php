<?php

namespace App\Enums;

enum InvoiceRunMode: string
{
    case DryRun = 'dry_run';
    case Real = 'real';
}
