<?php

namespace App\Support;

use App\Enums\PeriodRule;
use App\Models\RecurringInvoiceTemplate;
use Carbon\CarbonImmutable;

class PeriodCalculator
{
    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable, label: string}
     */
    public function forTemplate(RecurringInvoiceTemplate $template, CarbonImmutable $scheduledFor): array
    {
        $base = $scheduledFor->setTimezone($template->timezone ?: config('invoice.timezone'));

        $periodMonth = match ($template->period_rule) {
            PeriodRule::CurrentMonth => $base->startOfMonth(),
            PeriodRule::Custom => $base->addMonthsNoOverflow((int) $template->period_offset_months)->startOfMonth(),
            default => $base->subMonthNoOverflow()->startOfMonth(),
        };

        return [
            'start' => $periodMonth,
            'end' => $periodMonth->endOfMonth(),
            'label' => $this->turkishMonthLabel($periodMonth),
        ];
    }

    public function turkishMonthLabel(CarbonImmutable $date): string
    {
        $months = [
            1 => 'Ocak',
            2 => 'Şubat',
            3 => 'Mart',
            4 => 'Nisan',
            5 => 'Mayıs',
            6 => 'Haziran',
            7 => 'Temmuz',
            8 => 'Ağustos',
            9 => 'Eylül',
            10 => 'Ekim',
            11 => 'Kasım',
            12 => 'Aralık',
        ];

        return $months[(int) $date->format('n')].' '.$date->format('Y');
    }
}
