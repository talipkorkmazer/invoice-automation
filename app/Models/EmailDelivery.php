<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailDelivery extends Model
{
    protected $fillable = [
        'invoice_run_id',
        'provider',
        'to_recipients',
        'cc_recipients',
        'bcc_recipients',
        'subject',
        'body',
        'attachment_path',
        'provider_message_id',
        'status',
        'failure_message',
        'sent_at',
    ];

    protected $casts = [
        'to_recipients' => 'array',
        'cc_recipients' => 'array',
        'bcc_recipients' => 'array',
        'sent_at' => 'datetime',
    ];

    public function invoiceRun(): BelongsTo
    {
        return $this->belongsTo(InvoiceRun::class);
    }
}
