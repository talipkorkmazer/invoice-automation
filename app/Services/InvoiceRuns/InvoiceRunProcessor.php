<?php

namespace App\Services\InvoiceRuns;

use App\Enums\AutoSendPolicy;
use App\Enums\ConnectionProvider;
use App\Enums\InvoiceRunMode;
use App\Enums\InvoiceRunStatus;
use App\Models\InvoiceRun;
use App\Models\OAuthConnection;
use App\Services\Google\GmailSender;
use App\Services\Parasut\ParasutEDocumentService;
use App\Services\Parasut\ParasutInvoiceService;
use App\Services\Templates\TemplateRenderer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InvoiceRunProcessor
{
    public function __construct(
        private readonly TemplateRenderer $renderer,
        private readonly DuplicateDetector $duplicates,
        private readonly ParasutInvoiceService $invoices,
        private readonly ParasutEDocumentService $documents,
        private readonly GmailSender $gmail,
    ) {}

    public function process(InvoiceRun $run): InvoiceRun
    {
        return DB::transaction(function () use ($run): InvoiceRun {
            $run = $run->fresh(['template.customer', 'template.lineItems', 'issuerCompany', 'customer']);
            $run->forceFill(['started_at' => $run->started_at ?? now()])->save();

            $rendered = $this->renderer->render($run->template, $run);
            $run->forceFill([
                'rendered_invoice_payload' => $rendered['invoice_payload'],
                'rendered_email_subject' => $rendered['email_subject'],
                'rendered_email_body' => $rendered['email_body'],
                'amount_total' => $rendered['total'],
                'currency' => $run->template->currency,
            ])->save();

            if ($run->mode === InvoiceRunMode::DryRun) {
                $run->forceFill([
                    'status' => $run->template->first_real_run_requires_approval
                        ? InvoiceRunStatus::AwaitingApproval
                        : InvoiceRunStatus::DryRunReady,
                    'finished_at' => now(),
                ])->save();
                $run->recordEvent('dry_run_ready', 'Dry-run payload and email preview rendered.');

                return $run->refresh();
            }

            if ($reason = $this->safetyHoldReason($run)) {
                return $this->hold($run, $reason);
            }

            $duplicate = $this->duplicates->check($run);
            $run->forceFill(['duplicate_check_payload' => $duplicate['evidence']])->save();

            if ($duplicate['duplicate']) {
                return $this->hold($run, 'Duplicate billing period detected.');
            }

            if (blank($run->parasut_sales_invoice_id)) {
                $run->forceFill(['status' => InvoiceRunStatus::CreatingSalesInvoice])->save();
                $created = $this->invoices->createSalesInvoice($run);
                $run->forceFill([
                    'parasut_sales_invoice_id' => data_get($created, 'data.id'),
                    'parasut_invoice_number' => data_get($created, 'data.attributes.invoice_number'),
                ])->save();
                $run->recordEvent('sales_invoice_created', 'Paraşüt sales invoice created.', context: ['id' => $run->parasut_sales_invoice_id]);
            }

            $eDocumentType = $this->invoices->checkEInvoiceInbox($run->customer);
            $run->forceFill(['status' => InvoiceRunStatus::FormalizingEDocument, 'parasut_e_document_type' => $eDocumentType])->save();
            $formalized = $this->documents->formalize($run, $eDocumentType);
            $run->forceFill([
                'parasut_e_document_id' => data_get($formalized, 'data.id'),
                'parasut_trackable_job_id' => data_get($formalized, 'data.relationships.trackable_job.data.id', 'trackable-job-'.$run->id),
            ])->save();

            $this->documents->waitForTrackableJob($run);
            $run->forceFill(['status' => InvoiceRunStatus::WaitingPdf])->save();

            $pdfPath = $this->invoices->downloadPdf($run);
            $run->forceFill([
                'pdf_storage_path' => $pdfPath,
                'pdf_sha256' => hash('sha256', Storage::get($pdfPath)),
                'status' => InvoiceRunStatus::SendingEmail,
            ])->save();

            $delivery = $this->gmail->sendRunInvoice($run);
            $run->forceFill([
                'gmail_message_id' => $delivery->provider_message_id,
                'status' => InvoiceRunStatus::Sent,
                'finished_at' => now(),
            ])->save();
            $run->recordEvent('sent', 'Official PDF sent through Gmail.', context: ['gmail_message_id' => $run->gmail_message_id]);

            return $run->refresh();
        });
    }

    private function safetyHoldReason(InvoiceRun $run): ?string
    {
        if ($run->status !== InvoiceRunStatus::Approved && $run->template->auto_send_policy !== AutoSendPolicy::AutoIfUnchanged) {
            return 'Run is not approved for real invoice creation.';
        }

        if ($run->template->auto_send_policy === AutoSendPolicy::AutoIfUnchanged) {
            if (! hash_equals((string) $run->template_hash, (string) $run->template->template_hash)) {
                return 'Template changed since this run was created.';
            }

            if ($run->template->expected_total !== null && $run->amount_total !== null && (float) $run->template->expected_total !== (float) $run->amount_total) {
                return 'Rendered total does not match expected total.';
            }

            if (filled($run->currency) && $run->currency !== $run->template->currency) {
                return 'Rendered currency does not match template currency.';
            }
        }

        if (! OAuthConnection::forProvider(ConnectionProvider::Parasut)->isConnected()) {
            return 'Paraşüt OAuth bağlantısı yok.';
        }

        if (! OAuthConnection::forProvider(ConnectionProvider::Google)->isConnected()) {
            return 'Google OAuth bağlantısı yok.';
        }

        if (blank($run->customer->tax_number)) {
            return 'Müşteri vergi numarası eksik.';
        }

        return null;
    }

    private function hold(InvoiceRun $run, string $reason): InvoiceRun
    {
        $run->forceFill([
            'status' => InvoiceRunStatus::Held,
            'hold_reason' => $reason,
            'finished_at' => now(),
        ])->save();
        $run->recordEvent('held', $reason, 'warning');

        return $run->refresh();
    }
}
