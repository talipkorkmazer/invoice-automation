<?php

namespace App\Models;

use App\Enums\AutoSendPolicy;
use App\Enums\PeriodRule;
use App\Support\JsonFormField;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecurringInvoiceTemplate extends Model
{
    protected $fillable = [
        'issuer_company_id',
        'customer_id',
        'name',
        'is_active',
        'schedule_day',
        'schedule_time',
        'timezone',
        'period_rule',
        'period_offset_months',
        'auto_send_policy',
        'first_real_run_requires_approval',
        'duplicate_strategy',
        'e_document_strategy',
        'source_sales_invoice_id',
        'source_invoice_date',
        'last_cloned_at',
        'template_version',
        'template_hash',
        'currency',
        'expected_total',
        'invoice_payload_template',
        'email_subject_template',
        'email_body_template',
        'to_recipients',
        'cc_recipients',
        'bcc_recipients',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'schedule_day' => 'integer',
        'period_rule' => PeriodRule::class,
        'period_offset_months' => 'integer',
        'auto_send_policy' => AutoSendPolicy::class,
        'first_real_run_requires_approval' => 'boolean',
        'source_invoice_date' => 'date',
        'last_cloned_at' => 'datetime',
        'template_version' => 'integer',
        'expected_total' => 'decimal:2',
    ];

    public function issuerCompany(): BelongsTo
    {
        return $this->belongsTo(IssuerCompany::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lineItems(): HasMany
    {
        return $this->hasMany(TemplateLineItem::class, 'template_id')->orderBy('sort_order');
    }

    public function invoiceRuns(): HasMany
    {
        return $this->hasMany(InvoiceRun::class, 'template_id');
    }

    /**
     * @return Attribute<array<string, mixed>|array<int, mixed>, mixed>
     */
    protected function invoicePayloadTemplate(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): array => JsonFormField::array($value),
            set: fn (mixed $value): string => JsonFormField::encodeArray($value, 'Invoice payload template'),
        );
    }

    /**
     * @return Attribute<array<int, string>, mixed>
     */
    protected function toRecipients(): Attribute
    {
        return $this->recipientAttribute();
    }

    /**
     * @return Attribute<array<int, string>, mixed>
     */
    protected function ccRecipients(): Attribute
    {
        return $this->recipientAttribute();
    }

    /**
     * @return Attribute<array<int, string>, mixed>
     */
    protected function bccRecipients(): Attribute
    {
        return $this->recipientAttribute();
    }

    /**
     * @return Attribute<array<int, string>, mixed>
     */
    private function recipientAttribute(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): array => JsonFormField::recipients($value),
            set: fn (mixed $value): string => JsonFormField::encodeRecipients($value),
        );
    }
}
