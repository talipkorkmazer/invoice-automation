<?php

namespace App\Services\Parasut;

use App\Enums\ConnectionProvider;
use App\Enums\ConnectionStatus;
use App\Models\OAuthConnection;
use App\Models\User;
use App\Support\OAuthStateService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ParasutAuthService
{
    public function __construct(private readonly OAuthStateService $states) {}

    public function authorizationUrl(User $user): string
    {
        $this->ensureConfigured();

        return config('invoice.parasut.api_base_url').'/oauth/authorize?'.http_build_query([
            'client_id' => config('invoice.parasut.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'state' => $this->states->create('parasut', $user),
        ]);
    }

    public function redirectUri(): string
    {
        $configuredUri = trim((string) config('invoice.parasut.redirect_uri'));

        return $configuredUri !== '' ? $configuredUri : route('oauth.parasut.callback');
    }

    /**
     * @return list<string>
     */
    public function missingConfiguration(): array
    {
        return collect([
            'PARASUT_CLIENT_ID' => config('invoice.parasut.client_id'),
            'PARASUT_CLIENT_SECRET' => config('invoice.parasut.client_secret'),
        ])
            ->filter(fn ($value): bool => blank($value))
            ->keys()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $tokenPayload
     */
    public function storeTokens(array $tokenPayload, ?string $providerAccountId = null, ?string $providerEmail = null): OAuthConnection
    {
        $connection = OAuthConnection::forProvider(ConnectionProvider::Parasut);

        $connection->forceFill([
            'provider_account_id' => $providerAccountId,
            'provider_email' => $providerEmail,
            'access_token' => $tokenPayload['access_token'] ?? null,
            'refresh_token' => $tokenPayload['refresh_token'] ?? $connection->refresh_token,
            'token_type' => $tokenPayload['token_type'] ?? 'Bearer',
            'scopes' => isset($tokenPayload['scope']) ? explode(' ', (string) $tokenPayload['scope']) : $connection->scopes,
            'expires_at' => $this->expiresAt((int) ($tokenPayload['expires_in'] ?? 7200)),
            'status' => ConnectionStatus::Connected,
            'last_connected_at' => now(),
            'last_error' => null,
        ])->save();

        return $connection->refresh();
    }

    public function exchangeAuthorizationCode(string $code): OAuthConnection
    {
        if (config('invoice.fake_external_clients')) {
            return $this->storeTokens([
                'access_token' => 'fake-parasut-access-token',
                'refresh_token' => 'fake-parasut-refresh-token',
                'expires_in' => 7200,
            ]);
        }

        $response = Http::asForm()
            ->acceptJson()
            ->post(config('invoice.parasut.api_base_url').'/oauth/token', [
                'grant_type' => 'authorization_code',
                'client_id' => config('invoice.parasut.client_id'),
                'client_secret' => config('invoice.parasut.client_secret'),
                'code' => $code,
                'redirect_uri' => $this->redirectUri(),
            ])
            ->throw();

        return $this->storeTokens($response->json());
    }

    public function refresh(OAuthConnection $connection): OAuthConnection
    {
        if (config('invoice.fake_external_clients')) {
            return $this->storeTokens([
                'access_token' => 'fake-parasut-access-token-refreshed',
                'refresh_token' => 'fake-parasut-refresh-token-rotated',
                'expires_in' => 7200,
            ]);
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->post(config('invoice.parasut.api_base_url').'/oauth/token', [
                    'grant_type' => 'refresh_token',
                    'client_id' => config('invoice.parasut.client_id'),
                    'client_secret' => config('invoice.parasut.client_secret'),
                    'refresh_token' => $connection->refresh_token,
                ])
                ->throw();

            $payload = $response->json();

            $connection->forceFill([
                'access_token' => $payload['access_token'] ?? null,
                'refresh_token' => $payload['refresh_token'] ?? $connection->refresh_token,
                'token_type' => $payload['token_type'] ?? 'Bearer',
                'expires_at' => $this->expiresAt((int) ($payload['expires_in'] ?? 7200)),
                'status' => ConnectionStatus::Connected,
                'last_refreshed_at' => now(),
                'last_error' => null,
            ])->save();

            return $connection->refresh();
        } catch (RequestException $exception) {
            $connection->forceFill([
                'status' => ConnectionStatus::Expired,
                'last_error' => $exception->getMessage(),
            ])->save();

            throw $exception;
        }
    }

    public function expiresAt(int $expiresIn): Carbon
    {
        return now()->addSeconds(max($expiresIn - 60, 60));
    }

    private function ensureConfigured(): void
    {
        $missing = $this->missingConfiguration();

        if ($missing !== []) {
            throw new RuntimeException('Paraşüt OAuth is not configured. Missing env values: '.implode(', ', $missing).'.');
        }
    }
}
