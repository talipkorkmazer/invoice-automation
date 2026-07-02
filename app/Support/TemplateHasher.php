<?php

namespace App\Support;

use App\Models\RecurringInvoiceTemplate;

class TemplateHasher
{
    public function hash(RecurringInvoiceTemplate $template): string
    {
        $template->loadMissing('lineItems');

        $payload = [
            'customer_id' => $template->customer_id,
            'period_rule' => $template->period_rule?->value,
            'period_offset_months' => $template->period_offset_months,
            'currency' => $template->currency,
            'expected_total' => $template->expected_total,
            'invoice_payload_template' => $template->invoice_payload_template,
            'email_subject_template' => $template->email_subject_template,
            'email_body_template' => $template->email_body_template,
            'to_recipients' => $template->to_recipients,
            'cc_recipients' => $template->cc_recipients,
            'bcc_recipients' => $template->bcc_recipients,
            'line_items' => $template->lineItems->map(fn ($line): array => [
                'sort_order' => $line->sort_order,
                'parasut_product_id' => $line->parasut_product_id,
                'description_template' => $line->description_template,
                'quantity' => (string) $line->quantity,
                'unit_price' => (string) $line->unit_price,
                'vat_rate' => (string) $line->vat_rate,
                'discount_type' => $line->discount_type,
                'discount_value' => (string) $line->discount_value,
            ])->values()->all(),
        ];

        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
