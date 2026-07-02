<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IssuerCompany extends Model
{
    protected $fillable = [
        'parasut_company_id',
        'name',
        'legal_name',
        'tax_number',
        'app_url',
        'e_invoicing_activated_at',
        'accessible',
        'timezone',
        'is_active',
        'raw_payload',
    ];

    protected $casts = [
        'e_invoicing_activated_at' => 'datetime',
        'accessible' => 'boolean',
        'is_active' => 'boolean',
        'raw_payload' => 'array',
    ];

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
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
