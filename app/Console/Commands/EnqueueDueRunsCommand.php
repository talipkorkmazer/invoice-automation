<?php

namespace App\Console\Commands;

use App\Enums\InvoiceRunMode;
use App\Enums\InvoiceRunStatus;
use App\Jobs\ProcessInvoiceRunJob;
use App\Models\InvoiceRun;
use App\Models\RecurringInvoiceTemplate;
use App\Support\PeriodCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class EnqueueDueRunsCommand extends Command
{
    protected $signature = 'invoices:enqueue-due-runs {--dispatch : Dispatch processing jobs after creating runs}';

    protected $description = 'Create idempotent invoice runs for due active templates.';

    public function handle(PeriodCalculator $periods): int
    {
        $created = 0;
        $maxAge = (int) config('invoice.max_missed_run_age_days');

        RecurringInvoiceTemplate::query()
            ->with(['customer', 'issuerCompany'])
            ->where('is_active', true)
            ->each(function (RecurringInvoiceTemplate $template) use (&$created, $maxAge, $periods): void {
                $now = CarbonImmutable::now($template->timezone ?: config('invoice.timezone'));
                [$hour, $minute] = array_map('intval', explode(':', $template->schedule_time ?: config('invoice.run_time')));
                $day = min((int) $template->schedule_day, $now->daysInMonth);
                $scheduledFor = $now->setDay($day)->setTime($hour, $minute);

                if ($now->lessThan($scheduledFor)) {
                    return;
                }

                if ($scheduledFor->diffInDays($now) > $maxAge) {
                    return;
                }

                $period = $periods->forTemplate($template, $scheduledFor);
                $key = sprintf(
                    'template:%d:period:%s:scheduled:%s',
                    $template->id,
                    $period['start']->format('Y-m'),
                    $scheduledFor->format('Y-m-d'),
                );

                $run = InvoiceRun::firstOrCreate(
                    ['idempotency_key' => $key],
                    [
                        'template_id' => $template->id,
                        'issuer_company_id' => $template->issuer_company_id,
                        'customer_id' => $template->customer_id,
                        'scheduled_for' => $scheduledFor->utc(),
                        'billing_period_start' => $period['start']->toDateString(),
                        'billing_period_end' => $period['end']->toDateString(),
                        'billing_period_label' => $period['label'],
                        'mode' => InvoiceRunMode::DryRun,
                        'status' => InvoiceRunStatus::Queued,
                        'template_hash' => $template->template_hash,
                    ],
                );

                if ($run->wasRecentlyCreated) {
                    $created++;
                    $run->recordEvent('queued', 'Run queued by scheduler.');

                    if ($this->option('dispatch')) {
                        ProcessInvoiceRunJob::dispatch($run->id);
                    }
                }
            });

        $this->info("Created {$created} due invoice run(s).");

        return self::SUCCESS;
    }
}
