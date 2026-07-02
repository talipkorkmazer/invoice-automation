<?php

namespace App\Enums;

enum PeriodRule: string
{
    case PreviousMonth = 'previous_month';
    case CurrentMonth = 'current_month';
    case Custom = 'custom';
}
