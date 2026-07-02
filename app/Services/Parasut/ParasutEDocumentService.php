<?php

namespace App\Services\Parasut;

use App\Enums\EDocumentType;
use App\Models\InvoiceRun;
use RuntimeException;

class ParasutEDocumentService
{
    public function __construct(private readonly ParasutClient $client) {}

    /**
     * @return array<string, mixed>
     */
    public function eInvoicePayload(string $salesInvoiceId, ?string $inboxAddress, string $scenario = 'basic'): array
    {
        return [
            'data' => [
                'type' => 'e_invoices',
                'attributes' => [
                    'scenario' => $scenario,
                    'to' => $inboxAddress,
                ],
                'relationships' => [
                    'invoice' => [
                        'data' => [
                            'id' => $salesInvoiceId,
                            'type' => 'sales_invoices',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function eArchivePayload(string $salesInvoiceId, ?string $note = null): array
    {
        return [
            'data' => [
                'type' => 'e_archives',
                'attributes' => array_filter(['note' => $note]),
                'relationships' => [
                    'sales_invoice' => [
                        'data' => [
                            'id' => $salesInvoiceId,
                            'type' => 'sales_invoices',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formalize(InvoiceRun $run, EDocumentType $type): array
    {
        $payload = $type === EDocumentType::EInvoice
            ? $this->eInvoicePayload((string) $run->parasut_sales_invoice_id, $run->customer->e_invoice_inbox_address)
            : $this->eArchivePayload((string) $run->parasut_sales_invoice_id, $run->billing_period_label);

        return $this->client->postJsonApi(
            $run->issuerCompany->parasut_company_id,
            $type === EDocumentType::EInvoice ? '/e_invoices' : '/e_archives',
            $payload,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function waitForTrackableJob(InvoiceRun $run): array
    {
        $payload = $this->client->get(
            $run->issuerCompany->parasut_company_id,
            '/trackable_jobs/'.$run->parasut_trackable_job_id,
        );

        $status = data_get($payload, 'data.attributes.status');

        if ($status === 'error') {
            throw new RuntimeException('Paraşüt e-belge takip işi hata verdi.');
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchActiveDocument(InvoiceRun $run): array
    {
        return $this->client->get(
            $run->issuerCompany->parasut_company_id,
            '/sales_invoices/'.$run->parasut_sales_invoice_id,
            ['include' => 'active_e_document'],
        );
    }

    public function isPdfStatusRetryable(int $status): bool
    {
        return $status === 204;
    }

    public function isFinalFailureStatus(EDocumentType $type, string $status): bool
    {
        return ($type === EDocumentType::EInvoice && $status === 'failed')
            || ($type === EDocumentType::EArchive && $status === 'bounced');
    }
}
