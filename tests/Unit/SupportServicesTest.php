<?php

namespace Tests\Unit;

use App\Enums\EDocumentType;
use App\Models\User;
use App\Services\Google\GoogleAuthService;
use App\Services\Parasut\ParasutAuthService;
use App\Services\Parasut\ParasutEDocumentService;
use App\Support\OAuthStateService;
use App\Support\ParasutErrorParser;
use App\Support\PeriodCalculator;
use App\Support\TemplateHasher;
use App\Support\TokenRenderer;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class SupportServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_oauth_state_validates_and_rejects_tampering_expiry_and_wrong_user(): void
    {
        Carbon::setTestNow('2026-07-02 09:00:00');

        $user = User::factory()->create();
        $other = User::factory()->create();
        $states = app(OAuthStateService::class);
        $state = $states->create('parasut', $user);

        $this->assertSame((string) $user->id, $states->validate($state, 'parasut', $user)['userId']);

        try {
            $states->validate('x'.substr($state, 1), 'parasut', $user);
            $this->fail('Tampered state was accepted.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        try {
            $states->validate($state, 'parasut', $other);
            $this->fail('Wrong user was accepted.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $expired = $states->create('parasut', $user, now()->subSecond());

        try {
            $states->validate($expired, 'parasut', $user);
            $this->fail('Expired state was accepted.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }
    }

    public function test_oauth_authorization_urls_fall_back_to_callback_routes_when_redirect_config_is_blank(): void
    {
        config()->set('invoice.google.redirect_uri', '');
        config()->set('invoice.parasut.redirect_uri', null);

        $user = User::factory()->create();

        parse_str((string) parse_url(app(GoogleAuthService::class)->authorizationUrl($user), PHP_URL_QUERY), $googleQuery);
        parse_str((string) parse_url(app(ParasutAuthService::class)->authorizationUrl($user), PHP_URL_QUERY), $parasutQuery);

        $this->assertSame(route('oauth.google.callback'), $googleQuery['redirect_uri']);
        $this->assertSame('sender@example.com', $googleQuery['login_hint']);
        $this->assertSame(route('oauth.parasut.callback'), $parasutQuery['redirect_uri']);
    }

    public function test_token_expiry_uses_a_safety_buffer_and_refresh_rotates_tokens(): void
    {
        Carbon::setTestNow('2026-07-02 09:00:00');

        $auth = app(ParasutAuthService::class);
        $this->assertSame('2026-07-02 09:01:00', $auth->expiresAt(120)->toDateTimeString());

        $googleAuth = app(GoogleAuthService::class);
        $this->assertSame('2026-07-02 09:01:00', $googleAuth->expiresAt(120)->toDateTimeString());

        $connection = $auth->storeTokens([
            'access_token' => 'old-access',
            'refresh_token' => 'old-refresh',
            'expires_in' => 120,
        ]);

        $refreshed = $auth->refresh($connection);

        $this->assertSame('fake-parasut-refresh-token-rotated', $refreshed->refresh_token);
        $this->assertSame('fake-parasut-access-token-refreshed', $refreshed->access_token);

        $googleConnection = $googleAuth->storeTokens([
            'access_token' => 'old-google-access',
            'refresh_token' => 'old-google-refresh',
            'expires_in' => 120,
        ]);

        $googleRefreshed = $googleAuth->refresh($googleConnection);

        $this->assertSame('fake-google-refresh-token', $googleRefreshed->refresh_token);
        $this->assertSame('fake-google-access-token-refreshed', $googleRefreshed->access_token);
    }

    public function test_error_parser_period_labels_and_token_rendering(): void
    {
        $message = app(ParasutErrorParser::class)->parse([
            'errors' => [[
                'code' => 'bad_request',
                'title' => 'Invalid',
                'detail' => 'Tax number missing',
                'source' => ['pointer' => '/data/attributes/tax_number'],
            ]],
        ]);

        $this->assertStringContainsString('Tax number missing', $message);

        $template = InvoiceWorkflowFactory::template();

        $period = app(PeriodCalculator::class)->forTemplate($template, CarbonImmutable::parse('2026-07-01 09:00', 'Europe/Istanbul'));
        $this->assertSame('Haziran 2026', $period['label']);

        $rendered = app(TokenRenderer::class)->renderString('Merhaba {{customer.name}}', ['customer.name' => 'ACME']);
        $this->assertSame('Merhaba ACME', $rendered);
    }

    public function test_template_hash_changes_for_line_items_and_recipients(): void
    {
        $template = InvoiceWorkflowFactory::template();
        $hasher = app(TemplateHasher::class);
        $initial = $hasher->hash($template);

        $template->lineItems()->first()->update(['unit_price' => 200]);
        $this->assertNotSame($initial, $hasher->hash($template->refresh()));

        $lineHash = $hasher->hash($template);
        $template->update(['to_recipients' => ['other@example.com']]);
        $this->assertNotSame($lineHash, $hasher->hash($template->refresh()));
    }

    public function test_template_json_fields_accept_textarea_strings(): void
    {
        $template = InvoiceWorkflowFactory::template();

        $template->update([
            'invoice_payload_template' => json_encode([
                'data' => [
                    'type' => 'sales_invoices',
                    'attributes' => ['currency' => '{{invoice.currency}}'],
                ],
            ], JSON_THROW_ON_ERROR),
            'to_recipients' => "billing@example.com\nops@example.com",
            'cc_recipients' => '["finance@example.com"]',
            'bcc_recipients' => '',
        ]);

        $template->refresh();

        $this->assertSame('sales_invoices', data_get($template->invoice_payload_template, 'data.type'));
        $this->assertSame(['billing@example.com', 'ops@example.com'], $template->to_recipients);
        $this->assertSame(['finance@example.com'], $template->cc_recipients);
        $this->assertSame([], $template->bcc_recipients);
    }

    public function test_e_document_payload_relationship_keys_and_pdf_status_rules(): void
    {
        $service = app(ParasutEDocumentService::class);

        $this->assertArrayHasKey('invoice', $service->eInvoicePayload('sales-1', 'urn:mail')['data']['relationships']);
        $this->assertArrayHasKey('sales_invoice', $service->eArchivePayload('sales-1')['data']['relationships']);
        $this->assertTrue($service->isPdfStatusRetryable(204));
        $this->assertTrue($service->isFinalFailureStatus(EDocumentType::EInvoice, 'failed'));
        $this->assertTrue($service->isFinalFailureStatus(EDocumentType::EArchive, 'bounced'));
    }
}
