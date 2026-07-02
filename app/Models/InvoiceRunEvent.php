<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceRunEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'invoice_run_id',
        'level',
        'event',
        'message',
        'context',
        'created_at',
    ];

    protected $casts = [
        'context' => 'array',
        'created_at' => 'datetime',
    ];

    public function invoiceRun(): BelongsTo
    {
        return $this->belongsTo(InvoiceRun::class);
    }
}
