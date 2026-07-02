<?php

namespace App\Enums;

enum InvoiceRunStatus: string
{
    case Queued = 'queued';
    case DryRunReady = 'dry_run_ready';
    case AwaitingApproval = 'awaiting_approval';
    case Approved = 'approved';
    case CreatingSalesInvoice = 'creating_sales_invoice';
    case FormalizingEDocument = 'formalizing_e_document';
    case WaitingPdf = 'waiting_pdf';
    case SendingEmail = 'sending_email';
    case Sent = 'sent';
    case Held = 'held';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function isProcessingOrRemote(): bool
    {
        return in_array($this, [
            self::Sent,
            self::Approved,
            self::CreatingSalesInvoice,
            self::FormalizingEDocument,
            self::WaitingPdf,
            self::SendingEmail,
        ], true);
    }
}
