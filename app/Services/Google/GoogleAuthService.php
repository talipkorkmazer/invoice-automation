<?php

namespace App\Services\Google;

use App\Enums\ConnectionProvider;
use App\Enums\ConnectionStatus;
use App\Models\OAuthConnection;
use App\Models\User;
use App\Support\OAuthStateService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleAuthService
{
    public function __construct(private readonly OAuthStateService $states) {}

    public function authorizationUrl(User $user): string
    {
        $this->ensureConfigured();

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('invoice.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'scope' => 'https://www.googleapis.com/auth/gmail.send',
            'login_hint' => config('invoice.google.gmail_sender_email'),
            'state' => $this->states->create('google', $user),
        ]);
    }

    public function redirectUri(): string
    {
        $configuredUri = trim((string) config('invoice.google.redirect_uri'));

        return $configuredUri !== '' ? $configuredUri : route('oauth.google.callback');
    }

    /**
     * @return list<string>
     */
    public function missingConfiguration(): array
    {
        return collect([
            'GOOGLE_CLIENT_ID' => config('invoice.google.client_id'),
            'GOOGLE_CLIENT_SECRET' => config('invoice.google.client_secret'),
            'GMAIL_SENDER_EMAIL' => config('invoice.google.gmail_sender_email'),
        ])
            ->filter(fn ($value): bool => blank($value))
            ->keys()
            ->values()
            ->all();
    }

    public function exchangeAuthorizationCode(string $code): OAuthConnection
    {
        if (config('invoice.fake_external_clients')) {
            return $this->storeTokens([
                'access_token' => 'fake-google-access-token',
                'refresh_token' => 'fake-google-refresh-token',
                'expires_in' => 3600,
            ], config('invoice.google.gmail_sender_email'));
        }

        $response = Http::asForm()
            ->acceptJson()
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'authorization_code',
                'client_id' => config('invoice.google.client_id'),
                'client_secret' => config('invoice.google.client_secret'),
                'code' => $code,
                'redirect_uri' => $this->redirectUri(),
            ])
            ->throw();

        return $this->storeTokens($response->json(), config('invoice.google.gmail_sender_email'));
    }

    public function connection(): OAuthConnection
    {
        $connection = OAuthConnection::forProvider(ConnectionProvider::Google);

        if (! $connection->isConnected() || blank($connection->access_token)) {
            throw new RuntimeException('Google OAuth bağlantısı hazır değil.');
        }

        if ($connection->expires_at === null || $connection->expires_at->isPast()) {
            $connection = $this->refresh($connection);
        }

        return $connection;
    }

    public function refresh(OAuthConnection $connection): OAuthConnection
    {
        if (config('invoice.fake_external_clients')) {
            $connection->forceFill([
                'access_token' => 'fake-google-access-token-refreshed',
                'refresh_token' => 'fake-google-refresh-token',
                'token_type' => 'Bearer',
                'expires_at' => $this->expiresAt(3600),
                'status' => ConnectionStatus::Connected,
                'last_refreshed_at' => now(),
                'last_error' => null,
            ])->save();

            return $connection->refresh();
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'refresh_token',
                    'client_id' => config('invoice.google.client_id'),
                    'client_secret' => config('invoice.google.client_secret'),
                    'refresh_token' => $connection->refresh_token,
                ])
                ->throw();

            $payload = $response->json();

            $connection->forceFill([
                'access_token' => $payload['access_token'] ?? null,
                'refresh_token' => $payload['refresh_token'] ?? $connection->refresh_token,
                'token_type' => $payload['token_type'] ?? 'Bearer',
                'expires_at' => $this->expiresAt((int) ($payload['expires_in'] ?? 3600)),
                'status' => ConnectionStatus::Connected,
                'last_refreshed_at' => now(),
                'last_error' => null,
            ])->save();

            return $connection->refresh();
        } catch (RequestException $exception) {
            $connection->forceFill([
                'status' => ConnectionStatus::Expired,
                'last_error' => $this->exceptionMessage($exception),
            ])->save();

            throw $exception;
        }
    }

    public function markError(OAuthConnection $connection, string $message, ConnectionStatus $status = ConnectionStatus::Error): OAuthConnection
    {
        $connection->forceFill([
            'status' => $status,
            'last_error' => $message,
        ])->save();

        return $connection->refresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function storeTokens(array $payload, ?string $email = null): OAuthConnection
    {
        $connection = OAuthConnection::forProvider(ConnectionProvider::Google);
        $connection->forceFill([
            'provider_email' => $email,
            'access_token' => $payload['access_token'] ?? null,
            'refresh_token' => $payload['refresh_token'] ?? $connection->refresh_token,
            'token_type' => $payload['token_type'] ?? 'Bearer',
            'scopes' => isset($payload['scope']) ? explode(' ', (string) $payload['scope']) : ['https://www.googleapis.com/auth/gmail.send'],
            'expires_at' => $this->expiresAt((int) ($payload['expires_in'] ?? 3600)),
            'status' => ConnectionStatus::Connected,
            'last_connected_at' => now(),
            'last_error' => null,
        ])->save();

        return $connection->refresh();
    }

    public function expiresAt(int $expiresIn): Carbon
    {
        return now()->addSeconds(max($expiresIn - 60, 60));
    }

    private function ensureConfigured(): void
    {
        $missing = $this->missingConfiguration();

        if ($missing !== []) {
            throw new RuntimeException('Google Gmail OAuth is not configured. Missing env values: '.implode(', ', $missing).'.');
        }
    }

    private function exceptionMessage(RequestException $exception): string
    {
        return $exception->response?->body() ?: $exception->getMessage();
    }
}
