<?php

namespace App\Jobs;

use App\Models\InvoiceRun;
use App\Services\InvoiceRuns\InvoiceRunProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessInvoiceRunJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public int $invoiceRunId) {}

    public function handle(InvoiceRunProcessor $processor): void
    {
        $processor->process(InvoiceRun::findOrFail($this->invoiceRunId));
    }
}
