<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OAuthStateService
{
    public function create(string $provider, User $user, ?Carbon $expiresAt = null): string
    {
        $payload = [
            'provider' => $provider,
            'userId' => (string) $user->getKey(),
            'nonce' => Base64Url::encode(random_bytes(24)),
            'exp' => ($expiresAt ?? now()->addMinutes(10))->getTimestampMs(),
        ];

        $encoded = Base64Url::encode(json_encode($payload, JSON_THROW_ON_ERROR));

        return $encoded.'.'.Base64Url::encode($this->signature($encoded));
    }

    /**
     * @return array<string, mixed>
     */
    public function validate(string $state, string $provider, User $user): array
    {
        [$encoded, $signature] = array_pad(explode('.', $state, 2), 2, null);

        if (! $encoded || ! $signature) {
            throw new InvalidArgumentException('OAuth state is missing.');
        }

        $expected = Base64Url::encode($this->signature($encoded));

        if (! hash_equals($expected, $signature)) {
            throw new InvalidArgumentException('OAuth state signature is invalid.');
        }

        $payload = json_decode(Base64Url::decode($encoded), true, 512, JSON_THROW_ON_ERROR);

        if (($payload['provider'] ?? null) !== $provider) {
            throw new InvalidArgumentException('OAuth state provider does not match.');
        }

        if ((string) ($payload['userId'] ?? '') !== (string) $user->getKey()) {
            throw new InvalidArgumentException('OAuth state user does not match.');
        }

        if ((int) ($payload['exp'] ?? 0) < now()->getTimestampMs()) {
            throw new InvalidArgumentException('OAuth state has expired.');
        }

        return $payload;
    }

    private function signature(string $payload): string
    {
        return hash_hmac('sha256', $payload, $this->key(), true);
    }

    private function key(): string
    {
        $key = (string) config('app.key');

        if (Str::startsWith($key, 'base64:')) {
            return base64_decode(Str::after($key, 'base64:'), true) ?: $key;
        }

        return $key;
    }
}
