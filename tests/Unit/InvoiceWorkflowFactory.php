<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\IssuerCompany;
use App\Models\RecurringInvoiceTemplate;
use App\Support\TemplateHasher;

class InvoiceWorkflowFactory
{
    public static function template(string $autoSendPolicy = 'dry_run_only'): RecurringInvoiceTemplate
    {
        $issuer = IssuerCompany::create([
            'parasut_company_id' => 'company-1',
            'name' => 'Demo Issuer',
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'issuer_company_id' => $issuer->id,
            'parasut_contact_id' => 'contact-1',
            'name' => 'ACME Ltd.',
            'tax_number' => '1234567890',
            'tax_office' => 'Kadikoy',
            'email_snapshot' => 'billing@example.com',
        ]);

        $template = RecurringInvoiceTemplate::create([
            'issuer_company_id' => $issuer->id,
            'customer_id' => $customer->id,
            'name' => 'ACME monthly service',
            'is_active' => true,
            'schedule_day' => 1,
            'schedule_time' => '09:00',
            'timezone' => 'Europe/Istanbul',
            'period_rule' => 'previous_month',
            'auto_send_policy' => $autoSendPolicy,
            'template_hash' => str_repeat('0', 64),
            'currency' => 'TRL',
            'expected_total' => 120,
            'invoice_payload_template' => [
                'data' => [
                    'type' => 'sales_invoices',
                    'attributes' => [
                        'item_type' => 'invoice',
                        'issue_date' => '{{invoice.issue_date}}',
                        'description' => '{{invoice.period_label}} hizmet bedeli',
                        'invoice_note' => '{{invoice.period_label}}',
                        'tax_number' => '{{customer.tax_number}}',
                        'currency' => '{{invoice.currency}}',
                    ],
                    'relationships' => [
                        'contact' => [
                            'data' => [
                                'id' => '{{customer.parasut_contact_id}}',
                                'type' => 'contacts',
                            ],
                        ],
                    ],
                ],
            ],
            'email_subject_template' => '{{customer.name}} - {{invoice.period_label}} faturası',
            'email_body_template' => '<p>{{invoice.period_label}} faturanız ektedir.</p>',
            'to_recipients' => ['billing@example.com'],
            'cc_recipients' => [],
            'bcc_recipients' => [],
        ]);

        $template->lineItems()->create([
            'sort_order' => 0,
            'parasut_product_id' => 'product-1',
            'description_template' => '{{invoice.period_label}} hizmet',
            'quantity' => 1,
            'unit_price' => 100,
            'vat_rate' => 20,
        ]);

        $template->forceFill(['template_hash' => app(TemplateHasher::class)->hash($template->refresh())])->save();

        return $template->refresh();
    }
}
