<?php

namespace App\Models;

use App\Enums\ConnectionProvider;
use App\Enums\ConnectionStatus;
use Illuminate\Database\Eloquent\Model;

class OAuthConnection extends Model
{
    protected $table = 'oauth_connections';

    protected $fillable = [
        'provider',
        'label',
        'provider_account_id',
        'provider_email',
        'access_token',
        'refresh_token',
        'token_type',
        'scopes',
        'expires_at',
        'status',
        'last_connected_at',
        'last_refreshed_at',
        'last_error',
    ];

    protected $casts = [
        'provider' => ConnectionProvider::class,
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'scopes' => 'array',
        'expires_at' => 'datetime',
        'status' => ConnectionStatus::class,
        'last_connected_at' => 'datetime',
        'last_refreshed_at' => 'datetime',
    ];

    public static function forProvider(ConnectionProvider $provider): self
    {
        return static::firstOrCreate(
            ['provider' => $provider->value],
            ['status' => ConnectionStatus::Disconnected]
        );
    }

    public function isConnected(): bool
    {
        return $this->status === ConnectionStatus::Connected && filled($this->refresh_token);
    }
}
