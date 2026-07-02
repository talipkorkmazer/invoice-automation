<?php

namespace App\Services\Google;

use App\Enums\ConnectionProvider;
use App\Enums\ConnectionStatus;
use App\Models\EmailDelivery;
use App\Models\InvoiceRun;
use App\Models\OAuthConnection;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GmailSender
{
    public function __construct(private readonly GoogleAuthService $auth) {}

    public function sendRunInvoice(InvoiceRun $run): EmailDelivery
    {
        $delivery = EmailDelivery::create([
            'invoice_run_id' => $run->id,
            'to_recipients' => $run->template->to_recipients,
            'cc_recipients' => $run->template->cc_recipients,
            'bcc_recipients' => $run->template->bcc_recipients,
            'subject' => (string) $run->rendered_email_subject,
            'body' => (string) $run->rendered_email_body,
            'attachment_path' => $run->pdf_storage_path,
            'status' => 'queued',
        ]);

        if (config('invoice.fake_external_clients')) {
            $delivery->forceFill([
                'provider_message_id' => 'fake-gmail-'.$run->id,
                'status' => 'sent',
                'sent_at' => now(),
            ])->save();

            return $delivery->refresh();
        }

        $response = $this->sendRawMessage($this->buildRawMessage($run));

        if ($response->failed()) {
            $delivery->forceFill([
                'status' => 'failed',
                'failure_message' => $this->responseError($response),
            ])->save();

            throw new RuntimeException('Gmail gönderimi başarısız oldu: '.$this->responseError($response));
        }

        $delivery->forceFill([
            'provider_message_id' => $response->json('id'),
            'status' => 'sent',
            'sent_at' => now(),
        ])->save();

        return $delivery->refresh();
    }

    public function sendTestEmail(): string
    {
        if (config('invoice.fake_external_clients')) {
            return 'fake-gmail-test';
        }

        $response = $this->sendRawMessage($this->buildTestMessage());

        if ($response->failed()) {
            throw new RuntimeException('Gmail test e-postası gönderilemedi: '.$this->responseError($response));
        }

        return (string) $response->json('id');
    }

    private function sendRawMessage(string $raw): Response
    {
        $connection = $this->auth->connection();
        $response = $this->gmailRequest($connection, $raw);

        if ($response->status() === 401) {
            $connection = $this->auth->refresh($connection);
            $response = $this->gmailRequest($connection, $raw);
        }

        if ($response->failed()) {
            $this->auth->markError(
                $connection,
                $this->responseError($response),
                $response->status() === 401 ? ConnectionStatus::Expired : ConnectionStatus::Error,
            );
        } else {
            $connection->forceFill([
                'status' => ConnectionStatus::Connected,
                'last_error' => null,
            ])->save();
        }

        return $response;
    }

    private function gmailRequest(OAuthConnection $connection, string $raw): Response
    {
        return Http::withToken((string) $connection->access_token)
            ->acceptJson()
            ->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', [
                'raw' => $raw,
            ]);
    }

    private function buildRawMessage(InvoiceRun $run): string
    {
        $boundary = 'invoice-'.bin2hex(random_bytes(8));
        $sender = (string) config('invoice.google.gmail_sender_email');
        $to = implode(', ', $run->template->to_recipients ?? []);
        $cc = implode(', ', $run->template->cc_recipients ?? []);
        $bcc = implode(', ', $run->template->bcc_recipients ?? []);
        $pdf = $run->pdf_storage_path ? Storage::get($run->pdf_storage_path) : '';

        $headers = [
            'From: '.$sender,
            'To: '.$to,
            filled($cc) ? 'Cc: '.$cc : null,
            filled($bcc) ? 'Bcc: '.$bcc : null,
            'Subject: '.$run->rendered_email_subject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/mixed; boundary="'.$boundary.'"',
        ];

        $message = implode("\r\n", array_filter($headers))."\r\n\r\n";
        $message .= "--{$boundary}\r\n";
        $message .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
        $message .= $run->rendered_email_body."\r\n\r\n";
        $message .= "--{$boundary}\r\n";
        $message .= "Content-Type: application/pdf\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n";
        $message .= 'Content-Disposition: attachment; filename="invoice.pdf"'."\r\n\r\n";
        $message .= chunk_split(base64_encode($pdf))."\r\n";
        $message .= "--{$boundary}--";

        return rtrim(strtr(base64_encode($message), '+/', '-_'), '=');
    }

    private function buildTestMessage(): string
    {
        $sender = (string) config('invoice.google.gmail_sender_email');

        $message = implode("\r\n", [
            'From: '.$sender,
            'To: '.$sender,
            'Subject: Invoice Automation Gmail test',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            '',
            'Gmail OAuth test sent at '.now()->toDateTimeString().'.',
        ]);

        return rtrim(strtr(base64_encode($message), '+/', '-_'), '=');
    }

    private function responseError(Response $response): string
    {
        return $response->json('error.message') ?: $response->body();
    }
}
