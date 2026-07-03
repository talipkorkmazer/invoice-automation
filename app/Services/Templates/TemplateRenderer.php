<?php

namespace App\Services\Templates;

use App\Models\InvoiceRun;
use App\Models\RecurringInvoiceTemplate;
use App\Support\TokenRenderer;
use Illuminate\Support\Arr;

class TemplateRenderer
{
    public function __construct(private readonly TokenRenderer $tokens) {}

    /**
     * @return array{invoice_payload: array<string, mixed>, email_subject: string, email_body: string, total: float, tokens: array<string, scalar|null>}
     */
    public function render(RecurringInvoiceTemplate $template, InvoiceRun $run): array
    {
        $template->loadMissing(['customer', 'issuerCompany', 'lineItems']);
        $total = $this->total($template);

        $tokens = [
            'customer.name' => $template->customer->name,
            'customer.parasut_contact_id' => $template->customer->parasut_contact_id,
            'customer.tax_number' => $template->customer->tax_number,
            'invoice.period_label' => $run->billing_period_label,
            'invoice.period_start' => $run->billing_period_start->toDateString(),
            'invoice.period_end' => $run->billing_period_end->toDateString(),
            'invoice.issue_date' => $run->scheduled_for->toDateString(),
            'invoice.due_date' => $run->scheduled_for->toDateString(),
            'invoice.total' => number_format($total, 2, '.', ''),
            'invoice.currency' => $template->currency,
            'parasut.sales_invoice_id' => $run->parasut_sales_invoice_id,
            'parasut.e_document_type' => $run->parasut_e_document_type?->value,
            'parasut.e_document_id' => $run->parasut_e_document_id,
            'parasut.invoice_number' => $run->parasut_invoice_number,
        ];

        $payload = $this->tokens->renderArray($template->invoice_payload_template ?: [], $tokens);
        $payload = $this->withRenderedLineItems($payload, $template, $tokens);

        return [
            'invoice_payload' => $payload,
            'email_subject' => $this->tokens->renderString($template->email_subject_template, $tokens),
            'email_body' => $this->tokens->renderString($template->email_body_template, $tokens),
            'total' => $total,
            'tokens' => $tokens,
        ];
    }

    private function total(RecurringInvoiceTemplate $template): float
    {
        return round($template->lineItems->sum(function ($line): float {
            $subtotal = (float) $line->quantity * (float) $line->unit_price;
            $discount = match ($line->discount_type) {
                'percentage' => $subtotal * ((float) $line->discount_value / 100),
                'amount' => (float) $line->discount_value,
                default => 0.0,
            };
            $taxable = max(0, $subtotal - $discount);

            return $taxable + ($taxable * ((float) $line->vat_rate / 100));
        }), 2);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, scalar|null>  $tokens
     * @return array<string, mixed>
     */
    private function withRenderedLineItems(array $payload, RecurringInvoiceTemplate $template, array $tokens): array
    {
        $details = $template->lineItems->map(function ($line) use ($tokens): array {
            $relationships = [];

            if (filled($line->parasut_product_id)) {
                $relationships['product'] = [
                    'data' => [
                        'id' => $line->parasut_product_id,
                        'type' => 'products',
                    ],
                ];
            }

            return array_filter([
                'type' => 'sales_invoice_details',
                'attributes' => array_filter([
                    'quantity' => (float) $line->quantity,
                    'unit_price' => (float) $line->unit_price,
                    'vat_rate' => $line->vat_rate === null ? null : (float) $line->vat_rate,
                    'description' => $this->tokens->renderString($line->description_template, $tokens),
                    'discount_type' => $line->discount_type,
                    'discount_value' => $line->discount_value === null ? null : (float) $line->discount_value,
                ], fn ($value) => $value !== null),
                'relationships' => $relationships,
            ], fn ($value) => filled($value));
        })->values()->all();

        Arr::set($payload, 'data.relationships.details.data', $details);

        return $payload;
    }
}
