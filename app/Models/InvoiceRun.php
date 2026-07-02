<?php

namespace App\Models;

use App\Enums\EDocumentType;
use App\Enums\InvoiceRunMode;
use App\Enums\InvoiceRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceRun extends Model
{
    protected $fillable = [
        'template_id',
        'issuer_company_id',
        'customer_id',
        'idempotency_key',
        'scheduled_for',
        'billing_period_start',
        'billing_period_end',
        'billing_period_label',
        'mode',
        'status',
        'hold_reason',
        'warnings',
        'template_hash',
        'rendered_invoice_payload',
        'rendered_email_subject',
        'rendered_email_body',
        'amount_total',
        'currency',
        'parasut_sales_invoice_id',
        'parasut_trackable_job_id',
        'parasut_e_document_type',
        'parasut_e_document_id',
        'parasut_invoice_number',
        'parasut_uuid',
        'pdf_storage_path',
        'pdf_sha256',
        'gmail_message_id',
        'duplicate_check_payload',
        'approved_by',
        'approved_at',
        'started_at',
        'finished_at',
        'failed_at',
        'failure_code',
        'failure_message',
        'retry_count',
    ];

    protected $casts = [
        'scheduled_for' => 'datetime',
        'billing_period_start' => 'date',
        'billing_period_end' => 'date',
        'mode' => InvoiceRunMode::class,
        'status' => InvoiceRunStatus::class,
        'warnings' => 'array',
        'rendered_invoice_payload' => 'array',
        'amount_total' => 'decimal:2',
        'parasut_e_document_type' => EDocumentType::class,
        'duplicate_check_payload' => 'array',
        'approved_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'failed_at' => 'datetime',
        'retry_count' => 'integer',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(RecurringInvoiceTemplate::class, 'template_id');
    }

    public function issuerCompany(): BelongsTo
    {
        return $this->belongsTo(IssuerCompany::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(InvoiceRunEvent::class);
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(EmailDelivery::class);
    }

    public function recordEvent(string $event, string $message, string $level = 'info', ?array $context = null): InvoiceRunEvent
    {
        return $this->events()->create(compact('event', 'message', 'level', 'context'));
    }
}
