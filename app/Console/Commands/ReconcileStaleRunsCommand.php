<?php

namespace App\Console\Commands;

use App\Enums\InvoiceRunStatus;
use App\Jobs\ProcessInvoiceRunJob;
use App\Models\InvoiceRun;
use Illuminate\Console\Command;

class ReconcileStaleRunsCommand extends Command
{
    protected $signature = 'invoices:reconcile-stale-runs';

    protected $description = 'Requeue processing runs that appear stale but still resumable.';

    public function handle(): int
    {
        $statuses = [
            InvoiceRunStatus::CreatingSalesInvoice,
            InvoiceRunStatus::FormalizingEDocument,
            InvoiceRunStatus::WaitingPdf,
            InvoiceRunStatus::SendingEmail,
        ];

        $runs = InvoiceRun::query()
            ->whereIn('status', array_map(fn (InvoiceRunStatus $status) => $status->value, $statuses))
            ->where('updated_at', '<', now()->subMinutes(15))
            ->get();

        foreach ($runs as $run) {
            $run->recordEvent('stale_requeued', 'Run was stale and has been requeued.', 'warning');
            ProcessInvoiceRunJob::dispatch($run->id);
        }

        $this->info("Requeued {$runs->count()} stale run(s).");

        return self::SUCCESS;
    }
}
