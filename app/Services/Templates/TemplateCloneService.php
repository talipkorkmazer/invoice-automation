<?php

namespace App\Services\Templates;

use App\Models\Customer;
use App\Models\IssuerCompany;
use App\Models\RecurringInvoiceTemplate;
use App\Support\TemplateHasher;
use Illuminate\Support\Arr;

class TemplateCloneService
{
    public function __construct(private readonly TemplateHasher $hasher) {}

    /**
     * @param  array<string, mixed>  $sourceInvoice
     * @param  array<int, string>  $toRecipients
     */
    public function cloneFromParasutInvoice(
        IssuerCompany $issuer,
        array $sourceInvoice,
        string $name,
        int $scheduleDay,
        array $toRecipients,
    ): RecurringInvoiceTemplate {
        $contact = data_get($sourceInvoice, 'relationships.contact.data', []);
        $attributes = $sourceInvoice['attributes'] ?? [];

        $customer = Customer::updateOrCreate(
            [
                'issuer_company_id' => $issuer->id,
                'parasut_contact_id' => (string) ($contact['id'] ?? $attributes['contact_id'] ?? 'unknown-contact'),
            ],
            [
                'name' => $attributes['contact_name'] ?? data_get($sourceInvoice, 'contact.name') ?? $name,
                'tax_number' => $attributes['tax_number'] ?? null,
                'tax_office' => $attributes['tax_office'] ?? null,
                'email_snapshot' => $toRecipients[0] ?? null,
                'raw_contact_payload' => $contact,
            ],
        );

        $payloadTemplate = [
            'data' => [
                'type' => 'sales_invoices',
                'attributes' => [
                    'item_type' => 'invoice',
                    'issue_date' => '{{invoice.issue_date}}',
                    'description' => $attributes['description'] ?? '{{invoice.period_label}} hizmet bedeli',
                    'invoice_note' => $attributes['invoice_note'] ?? '{{invoice.period_label}}',
                    'billing_address' => $attributes['billing_address'] ?? null,
                    'billing_postal_code' => $attributes['billing_postal_code'] ?? null,
                    'billing_phone' => $attributes['billing_phone'] ?? null,
                    'tax_office' => $attributes['tax_office'] ?? null,
                    'tax_number' => $attributes['tax_number'] ?? null,
                    'country' => $attributes['country'] ?? 'Türkiye',
                    'city' => $attributes['city'] ?? null,
                    'district' => $attributes['district'] ?? null,
                    'cash_sale' => false,
                    'currency' => $attributes['currency'] ?? 'TRL',
                ],
                'relationships' => [
                    'contact' => [
                        'data' => [
                            'id' => (string) ($contact['id'] ?? $attributes['contact_id'] ?? 'unknown-contact'),
                            'type' => 'contacts',
                        ],
                    ],
                    'details' => ['data' => []],
                ],
            ],
        ];

        $template = RecurringInvoiceTemplate::create([
            'issuer_company_id' => $issuer->id,
            'customer_id' => $customer->id,
            'name' => $name,
            'is_active' => false,
            'schedule_day' => $scheduleDay,
            'schedule_time' => config('invoice.run_time'),
            'timezone' => config('invoice.timezone'),
            'period_rule' => 'previous_month',
            'auto_send_policy' => 'dry_run_only',
            'source_sales_invoice_id' => (string) ($sourceInvoice['id'] ?? ''),
            'source_invoice_date' => $attributes['issue_date'] ?? null,
            'last_cloned_at' => now(),
            'template_hash' => str_repeat('0', 64),
            'currency' => $attributes['currency'] ?? 'TRL',
            'expected_total' => $attributes['net_total'] ?? $attributes['gross_total'] ?? null,
            'invoice_payload_template' => $payloadTemplate,
            'email_subject_template' => '{{customer.name}} - {{invoice.period_label}} faturası',
            'email_body_template' => '<p>Merhaba,</p><p>{{invoice.period_label}} dönemine ait faturanız ektedir.</p>',
            'to_recipients' => $toRecipients,
            'cc_recipients' => [],
            'bcc_recipients' => [],
        ]);

        foreach (Arr::wrap(data_get($sourceInvoice, 'relationships.details.data')) as $index => $detail) {
            $attributes = $detail['attributes'] ?? [];
            $template->lineItems()->create([
                'sort_order' => $index,
                'parasut_product_id' => data_get($detail, 'relationships.product.data.id'),
                'description_template' => $attributes['description'] ?? '{{invoice.period_label}}',
                'quantity' => $attributes['quantity'] ?? 1,
                'unit_price' => $attributes['unit_price'] ?? 0,
                'vat_rate' => $attributes['vat_rate'] ?? 20,
                'discount_type' => $attributes['discount_type'] ?? null,
                'discount_value' => $attributes['discount_value'] ?? null,
                'currency' => $attributes['currency'] ?? ($sourceInvoice['attributes']['currency'] ?? 'TRL'),
                'raw_detail_payload' => $detail,
            ]);
        }

        if ($template->lineItems()->doesntExist()) {
            $template->lineItems()->create([
                'sort_order' => 0,
                'description_template' => '{{invoice.period_label}} hizmet bedeli',
                'quantity' => 1,
                'unit_price' => 0,
                'vat_rate' => 20,
            ]);
        }

        $template->forceFill(['template_hash' => $this->hasher->hash($template->refresh())])->save();

        return $template->refresh();
    }
}
