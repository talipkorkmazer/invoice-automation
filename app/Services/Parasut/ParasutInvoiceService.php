<?php

namespace App\Services\Parasut;

use App\Enums\CustomerEInvoiceStatus;
use App\Enums\EDocumentType;
use App\Models\Customer;
use App\Models\InvoiceRun;
use App\Models\IssuerCompany;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ParasutInvoiceService
{
    public function __construct(private readonly ParasutClient $client) {}

    /**
     * @return array<int, IssuerCompany>
     */
    public function testConnectionAndStoreCompanies(): array
    {
        $payload = $this->client->get(null, '/me', ['include' => 'companies']);
        $companies = [];

        foreach ($payload['included'] ?? [] as $resource) {
            if (($resource['type'] ?? null) !== 'companies') {
                continue;
            }

            $attributes = $resource['attributes'] ?? [];
            $companies[] = IssuerCompany::updateOrCreate(
                ['parasut_company_id' => (string) $resource['id']],
                [
                    'name' => $attributes['name'] ?? null,
                    'legal_name' => $attributes['legal_name'] ?? null,
                    'tax_number' => $attributes['tax_number'] ?? null,
                    'app_url' => $attributes['app_url'] ?? null,
                    'accessible' => (bool) ($attributes['accessible'] ?? true),
                    'e_invoicing_activated_at' => $attributes['e_invoicing_activated_at'] ?? null,
                    'raw_payload' => $resource,
                ],
            );
        }

        return $companies;
    }

    public function checkEInvoiceInbox(Customer $customer): EDocumentType
    {
        if (blank($customer->tax_number)) {
            throw new RuntimeException('Müşteri vergi numarası eksik.');
        }

        $payload = $this->client->get(
            $customer->issuerCompany->parasut_company_id,
            '/e_invoice_inboxes',
            ['filter[vkn]' => $customer->tax_number, 'page[size]' => 1],
        );

        $inbox = $payload['data'][0] ?? null;

        $customer->forceFill([
            'e_invoice_status' => $inbox ? CustomerEInvoiceStatus::EInvoiceAvailable : CustomerEInvoiceStatus::EArchiveRequired,
            'e_invoice_inbox_address' => data_get($inbox, 'attributes.address'),
            'e_invoice_checked_at' => now(),
        ])->save();

        return $inbox ? EDocumentType::EInvoice : EDocumentType::EArchive;
    }

    /**
     * @return array<string, mixed>
     */
    public function createSalesInvoice(InvoiceRun $run): array
    {
        $payload = $run->rendered_invoice_payload ?: [];

        return $this->client->postJsonApi($run->issuerCompany->parasut_company_id, '/sales_invoices', $payload);
    }

    public function downloadPdf(InvoiceRun $run): string
    {
        if (config('invoice.fake_external_clients')) {
            $contents = '%PDF-1.4 fake official invoice '.$run->id;
            $path = sprintf(
                'private/invoices/%d/%s/%s.pdf',
                $run->template_id,
                $run->billing_period_start->format('Y-m'),
                $run->parasut_invoice_number ?: $run->id
            );
            Storage::put($path, $contents);

            return $path;
        }

        $typePath = $run->parasut_e_document_type === EDocumentType::EArchive ? 'e_archives' : 'e_invoices';
        $max = (int) config('invoice.parasut.pdf_max_polls');
        $sleep = (int) config('invoice.parasut.poll_interval_seconds');

        for ($attempt = 0; $attempt < $max; $attempt++) {
            $response = $this->client->getRaw($run->issuerCompany->parasut_company_id, '/'.$typePath.'/'.$run->parasut_e_document_id.'/pdf');

            if ($response->status() === 204) {
                sleep($sleep);

                continue;
            }

            if ($response->failed()) {
                throw new RuntimeException('Paraşüt PDF indirilemedi.');
            }

            $url = data_get($response->json(), 'data.attributes.url') ?? data_get($response->json(), 'url');

            if (blank($url)) {
                throw new RuntimeException('Paraşüt PDF URL yanıtı boş.');
            }

            $pdf = file_get_contents($url);

            if ($pdf === false) {
                throw new RuntimeException('Paraşüt geçici PDF URL indirilemedi.');
            }

            $path = sprintf(
                'private/invoices/%d/%s/%s.pdf',
                $run->template_id,
                $run->billing_period_start->format('Y-m'),
                $run->parasut_invoice_number ?: $run->id
            );

            Storage::put($path, $pdf);

            return $path;
        }

        throw new RuntimeException('Paraşüt PDF hazır olmadı.');
    }
}
