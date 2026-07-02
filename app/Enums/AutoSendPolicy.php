<?php

namespace App\Enums;

enum AutoSendPolicy: string
{
    case DryRunOnly = 'dry_run_only';
    case AutoIfUnchanged = 'auto_if_unchanged';
    case AlwaysManual = 'always_manual';
}
