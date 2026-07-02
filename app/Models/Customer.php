<?php

namespace App\Models;

use App\Enums\CustomerEInvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'issuer_company_id',
        'parasut_contact_id',
        'name',
        'tax_number',
        'tax_office',
        'email_snapshot',
        'e_invoice_status',
        'e_invoice_inbox_address',
        'e_invoice_checked_at',
        'raw_contact_payload',
    ];

    protected $casts = [
        'e_invoice_status' => CustomerEInvoiceStatus::class,
        'e_invoice_checked_at' => 'datetime',
        'raw_contact_payload' => 'array',
    ];

    public function issuerCompany(): BelongsTo
    {
        return $this->belongsTo(IssuerCompany::class);
    }

    public function templates(): HasMany
    {
        return $this->hasMany(RecurringInvoiceTemplate::class);
    }

    public function invoiceRuns(): HasMany
    {
        return $this->hasMany(InvoiceRun::class);
    }
}
