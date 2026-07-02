<?php

namespace App\Services\InvoiceRuns;

use App\Enums\InvoiceRunStatus;
use App\Models\InvoiceRun;

class DuplicateDetector
{
    /**
     * @return array{duplicate: bool, evidence: array<string, mixed>}
     */
    public function check(InvoiceRun $run): array
    {
        $statuses = collect(InvoiceRunStatus::cases())
            ->filter(fn (InvoiceRunStatus $status): bool => $status->isProcessingOrRemote())
            ->map->value
            ->push(InvoiceRunStatus::Held->value)
            ->all();

        $query = InvoiceRun::query()
            ->whereKeyNot($run->id)
            ->where('template_id', $run->template_id)
            ->where('customer_id', $run->customer_id)
            ->whereDate('billing_period_start', $run->billing_period_start)
            ->whereDate('billing_period_end', $run->billing_period_end)
            ->where(function ($query) use ($statuses): void {
                $query->whereIn('status', $statuses)
                    ->orWhereNotNull('parasut_sales_invoice_id')
                    ->orWhereNotNull('parasut_e_document_id');
            });

        $matches = $query->get(['id', 'status', 'parasut_sales_invoice_id', 'parasut_e_document_id']);

        return [
            'duplicate' => $matches->isNotEmpty(),
            'evidence' => [
                'local_matches' => $matches->map->toArray()->all(),
                'remote_search' => 'not_performed_until_live_credentials_are_connected',
            ],
        ];
    }
}
