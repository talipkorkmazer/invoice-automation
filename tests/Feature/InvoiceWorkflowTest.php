<?php

namespace Tests\Feature;

use App\Enums\ConnectionProvider;
use App\Enums\ConnectionStatus;
use App\Enums\InvoiceRunMode;
use App\Enums\InvoiceRunStatus;
use App\Models\InvoiceRun;
use App\Models\OAuthConnection;
use App\Models\User;
use App\Services\Google\GmailSender;
use App\Services\InvoiceRuns\InvoiceRunProcessor;
use App\Services\Templates\TemplateCloneService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Unit\InvoiceWorkflowFactory;

class InvoiceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_oauth_routes_require_authentication_and_two_factor(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('oauth.parasut.start'))->assertForbidden();

        $user->saveAppAuthenticationSecret('ABCDEFGHIJKLMNOP');
        $response = $this->actingAs($user)->get(route('oauth.parasut.start'));
        $response->assertStatus(302);
        $this->assertStringContainsString('api.parasut.com/oauth/authorize', $response->headers->get('Location'));
    }

    public function test_parasut_oauth_start_reports_missing_configuration_before_redirecting_to_parasut(): void
    {
        config()->set('invoice.parasut.client_id', '');
        config()->set('invoice.parasut.client_secret', null);

        $user = User::factory()->create();
        $user->saveAppAuthenticationSecret('ABCDEFGHIJKLMNOP');

        $response = $this->actingAs($user)->get(route('oauth.parasut.start'));

        $response->assertRedirect('/admin/integrations');
        $response->assertSessionHas('error', 'Paraşüt OAuth is not configured. Missing env values: PARASUT_CLIENT_ID, PARASUT_CLIENT_SECRET.');

        $connection = OAuthConnection::forProvider(ConnectionProvider::Parasut);

        $this->assertSame(ConnectionStatus::Disconnected, $connection->status);
        $this->assertSame(
            'Paraşüt OAuth is not configured. Missing env values: PARASUT_CLIENT_ID, PARASUT_CLIENT_SECRET.',
            $connection->last_error,
        );
    }

    public function test_google_oauth_start_reports_missing_configuration_before_redirecting_to_google(): void
    {
        config()->set('invoice.google.client_id', '');
        config()->set('invoice.google.client_secret', null);
        config()->set('invoice.google.gmail_sender_email', '');

        $user = User::factory()->create();
        $user->saveAppAuthenticationSecret('ABCDEFGHIJKLMNOP');

        $response = $this->actingAs($user)->get(route('oauth.google.start'));

        $response->assertRedirect('/admin/integrations');
        $response->assertSessionHas('error', 'Google Gmail OAuth is not configured. Missing env values: GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GMAIL_SENDER_EMAIL.');

        $connection = OAuthConnection::forProvider(ConnectionProvider::Google);

        $this->assertSame(ConnectionStatus::Disconnected, $connection->status);
        $this->assertSame(
            'Google Gmail OAuth is not configured. Missing env values: GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GMAIL_SENDER_EMAIL.',
            $connection->last_error,
        );
    }

    public function test_template_can_be_cloned_from_fake_parasut_invoice_payload(): void
    {
        $template = InvoiceWorkflowFactory::template();
        $issuer = $template->issuerCompany;

        $cloned = app(TemplateCloneService::class)->cloneFromParasutInvoice($issuer, [
            'id' => 'source-1',
            'attributes' => [
                'contact_name' => 'Beta Ltd.',
                'tax_number' => '1112223334',
                'tax_office' => 'Besiktas',
                'currency' => 'TRL',
                'gross_total' => 240,
            ],
            'relationships' => [
                'contact' => ['data' => ['id' => 'contact-2', 'type' => 'contacts']],
                'details' => ['data' => [[
                    'attributes' => ['description' => '{{invoice.period_label}} destek', 'quantity' => 2, 'unit_price' => 100, 'vat_rate' => 20],
                    'relationships' => ['product' => ['data' => ['id' => 'product-2', 'type' => 'products']]],
                ]]],
            ],
        ], 'Beta monthly', 15, ['beta@example.com']);

        $this->assertSame('source-1', $cloned->source_sales_invoice_id);
        $this->assertSame('contact-2', $cloned->customer->parasut_contact_id);
        $this->assertCount(1, $cloned->lineItems);
        $this->assertNotSame(str_repeat('0', 64), $cloned->template_hash);
    }

    public function test_dry_run_renders_payload_and_waits_for_approval_without_remote_ids(): void
    {
        $template = InvoiceWorkflowFactory::template();
        $run = $this->makeRun($template, InvoiceRunMode::DryRun, InvoiceRunStatus::Queued);

        $processed = app(InvoiceRunProcessor::class)->process($run);

        $this->assertSame(InvoiceRunStatus::AwaitingApproval, $processed->status);
        $this->assertNull($processed->parasut_sales_invoice_id);
        $this->assertStringContainsString('Haziran 2026', $processed->rendered_email_subject);
        $this->assertSame('120.00', (string) $processed->amount_total);
        $this->assertSame('contact-1', data_get($processed->rendered_invoice_payload, 'data.relationships.contact.data.id'));
    }

    public function test_dry_run_accepts_legacy_textarea_encoded_template_json(): void
    {
        $template = InvoiceWorkflowFactory::template();
        $payload = [
            'data' => [
                'type' => 'sales_invoices',
                'attributes' => [
                    'item_type' => 'invoice',
                    'issue_date' => '{{invoice.issue_date}}',
                    'currency' => '{{invoice.currency}}',
                ],
                'relationships' => [
                    'contact' => [
                        'data' => [
                            'id' => '{{customer.parasut_contact_id}}',
                            'type' => 'contacts',
                        ],
                    ],
                    'details' => ['data' => []],
                ],
            ],
        ];

        DB::table('recurring_invoice_templates')
            ->where('id', $template->id)
            ->update([
                'invoice_payload_template' => json_encode(json_encode($payload, JSON_THROW_ON_ERROR), JSON_THROW_ON_ERROR),
                'to_recipients' => json_encode(json_encode(['billing@example.com'], JSON_THROW_ON_ERROR), JSON_THROW_ON_ERROR),
            ]);

        $run = $this->makeRun($template->refresh(), InvoiceRunMode::DryRun, InvoiceRunStatus::Queued);
        $processed = app(InvoiceRunProcessor::class)->process($run);

        $this->assertSame(InvoiceRunStatus::AwaitingApproval, $processed->status);
        $this->assertSame('contact-1', data_get($processed->rendered_invoice_payload, 'data.relationships.contact.data.id'));
        $this->assertSame('TRL', data_get($processed->rendered_invoice_payload, 'data.attributes.currency'));
    }

    public function test_auto_send_proceeds_when_template_is_unchanged_and_connections_exist(): void
    {
        Storage::fake('local');
        $this->connectExternalProviders();
        $template = InvoiceWorkflowFactory::template('auto_if_unchanged');
        $run = $this->makeRun($template, InvoiceRunMode::Real, InvoiceRunStatus::Queued);

        $processed = app(InvoiceRunProcessor::class)->process($run);

        $this->assertSame(InvoiceRunStatus::Sent, $processed->status);
        $this->assertSame('sales-invoice-1', $processed->parasut_sales_invoice_id);
        $this->assertSame('fake-gmail-'.$processed->id, $processed->gmail_message_id);
        Storage::assertExists($processed->pdf_storage_path);
    }

    public function test_auto_send_holds_when_template_hash_changed(): void
    {
        $this->connectExternalProviders();
        $template = InvoiceWorkflowFactory::template('auto_if_unchanged');
        $run = $this->makeRun($template, InvoiceRunMode::Real, InvoiceRunStatus::Queued);
        $template->forceFill(['template_hash' => hash('sha256', 'changed')])->save();

        $processed = app(InvoiceRunProcessor::class)->process($run);

        $this->assertSame(InvoiceRunStatus::Held, $processed->status);
        $this->assertSame('Template changed since this run was created.', $processed->hold_reason);
    }

    public function test_gmail_sender_refreshes_expired_token_before_sending(): void
    {
        config()->set('invoice.fake_external_clients', false);
        Storage::fake('local');

        $template = InvoiceWorkflowFactory::template('auto_if_unchanged');
        $run = $this->makeRun($template, InvoiceRunMode::Real, InvoiceRunStatus::Queued);

        OAuthConnection::forProvider(ConnectionProvider::Google)->forceFill([
            'access_token' => 'expired-google-access',
            'refresh_token' => 'google-refresh',
            'expires_at' => now()->subMinute(),
            'status' => ConnectionStatus::Connected,
            'provider_email' => 'sender@example.com',
        ])->save();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fresh-google-access',
                'expires_in' => 3600,
            ]),
            'https://gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response([
                'id' => 'gmail-message-1',
            ]),
        ]);

        $delivery = app(GmailSender::class)->sendRunInvoice($run);
        $connection = OAuthConnection::forProvider(ConnectionProvider::Google);

        $this->assertSame('gmail-message-1', $delivery->provider_message_id);
        $this->assertSame('sent', $delivery->status);
        $this->assertSame('fresh-google-access', $connection->access_token);
        $this->assertNotNull($connection->last_refreshed_at);
        $this->assertNull($connection->last_error);
    }

    public function test_gmail_test_email_marks_connection_when_google_rejects_send(): void
    {
        config()->set('invoice.fake_external_clients', false);

        OAuthConnection::forProvider(ConnectionProvider::Google)->forceFill([
            'access_token' => 'google-access',
            'refresh_token' => 'google-refresh',
            'expires_at' => now()->addHour(),
            'status' => ConnectionStatus::Connected,
            'provider_email' => 'sender@example.com',
        ])->save();

        Http::fake([
            'https://gmail.googleapis.com/gmail/v1/users/me/messages/send' => Http::response([
                'error' => ['message' => 'Invalid Credentials'],
            ], 401),
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fresh-google-access',
                'expires_in' => 3600,
            ]),
        ]);

        try {
            app(GmailSender::class)->sendTestEmail();
            $this->fail('Gmail test unexpectedly succeeded.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Invalid Credentials', $exception->getMessage());
        }

        $connection = OAuthConnection::forProvider(ConnectionProvider::Google);

        $this->assertSame(ConnectionStatus::Expired, $connection->status);
        $this->assertSame('Invalid Credentials', $connection->last_error);
    }

    public function test_duplicate_period_holds_real_run(): void
    {
        $this->connectExternalProviders();
        $template = InvoiceWorkflowFactory::template('auto_if_unchanged');
        $this->makeRun($template, InvoiceRunMode::Real, InvoiceRunStatus::Sent, 'existing')->forceFill([
            'parasut_sales_invoice_id' => 'remote-existing',
        ])->save();

        $run = $this->makeRun($template, InvoiceRunMode::Real, InvoiceRunStatus::Queued, 'new');
        $processed = app(InvoiceRunProcessor::class)->process($run);

        $this->assertSame(InvoiceRunStatus::Held, $processed->status);
        $this->assertSame('Duplicate billing period detected.', $processed->hold_reason);
    }

    public function test_scheduler_creates_due_dry_run_once(): void
    {
        CarbonImmutable::setTestNow('2026-07-02 10:00:00');
        InvoiceWorkflowFactory::template();

        Artisan::call('invoices:enqueue-due-runs');
        Artisan::call('invoices:enqueue-due-runs');

        $this->assertSame(1, InvoiceRun::count());
        $this->assertSame('Haziran 2026', InvoiceRun::first()->billing_period_label);
    }

    private function connectExternalProviders(): void
    {
        OAuthConnection::forProvider(ConnectionProvider::Parasut)->forceFill([
            'access_token' => 'parasut-access',
            'refresh_token' => 'parasut-refresh',
            'expires_at' => now()->addHour(),
            'status' => ConnectionStatus::Connected,
        ])->save();

        OAuthConnection::forProvider(ConnectionProvider::Google)->forceFill([
            'access_token' => 'google-access',
            'refresh_token' => 'google-refresh',
            'expires_at' => now()->addHour(),
            'status' => ConnectionStatus::Connected,
            'provider_email' => 'sender@example.com',
        ])->save();
    }

    private function makeRun($template, InvoiceRunMode $mode, InvoiceRunStatus $status, string $suffix = 'run'): InvoiceRun
    {
        $scheduledFor = CarbonImmutable::parse('2026-07-01 09:00:00', 'Europe/Istanbul');

        return InvoiceRun::create([
            'template_id' => $template->id,
            'issuer_company_id' => $template->issuer_company_id,
            'customer_id' => $template->customer_id,
            'idempotency_key' => 'template:'.$template->id.':period:2026-06:scheduled:2026-07-01:'.$suffix,
            'scheduled_for' => $scheduledFor->utc(),
            'billing_period_start' => '2026-06-01',
            'billing_period_end' => '2026-06-30',
            'billing_period_label' => 'Haziran 2026',
            'mode' => $mode,
            'status' => $status,
            'template_hash' => $template->template_hash,
        ]);
    }
}
