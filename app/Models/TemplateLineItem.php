<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateLineItem extends Model
{
    protected $fillable = [
        'template_id',
        'sort_order',
        'parasut_product_id',
        'description_template',
        'quantity',
        'unit_price',
        'vat_rate',
        'discount_type',
        'discount_value',
        'currency',
        'raw_detail_payload',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'quantity' => 'decimal:4',
        'unit_price' => 'decimal:4',
        'vat_rate' => 'decimal:2',
        'discount_value' => 'decimal:4',
        'raw_detail_payload' => 'array',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(RecurringInvoiceTemplate::class, 'template_id');
    }
}
