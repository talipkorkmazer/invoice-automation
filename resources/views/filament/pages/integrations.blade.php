<x-filament-panels::page>
    @include('filament.pages.partials.custom-page-styles')

    @php
        $parasut = \App\Models\OAuthConnection::forProvider(\App\Enums\ConnectionProvider::Parasut);
        $google = \App\Models\OAuthConnection::forProvider(\App\Enums\ConnectionProvider::Google);
        $parasutAuth = app(\App\Services\Parasut\ParasutAuthService::class);
        $parasutRedirectUri = $parasutAuth->redirectUri();
        $parasutMissing = $parasutAuth->missingConfiguration();
        $googleAuth = app(\App\Services\Google\GoogleAuthService::class);
        $googleRedirectUri = $googleAuth->redirectUri();
        $googleMissing = $googleAuth->missingConfiguration();

        $integrations = [
            [
                'name' => 'Paraşüt OAuth',
                'eyebrow' => 'Invoice source',
                'description' => 'Sales invoices, e-document state, company access, and invoice PDFs.',
                'icon' => 'heroicon-o-building-office-2',
                'connection' => $parasut,
                'missing' => $parasutMissing,
                'meta' => [
                    'Configuration' => $parasutMissing === [] ? 'Ready' : 'Missing '.implode(', ', $parasutMissing),
                    'Redirect URI' => $parasutRedirectUri,
                    'Expires' => optional($parasut->expires_at)->toDayDateTimeString() ?? 'Not connected',
                    'Last error' => $parasut->last_error ?: 'None',
                ],
                'connectRoute' => route('oauth.parasut.start'),
                'testRoute' => route('oauth.parasut.test'),
                'testLabel' => 'Test connection',
                'disconnectRoute' => route('oauth.parasut.disconnect'),
            ],
            [
                'name' => 'Google Gmail OAuth',
                'eyebrow' => 'Email delivery',
                'description' => 'Outbound Gmail sending for approved invoice runs and customer delivery.',
                'icon' => 'heroicon-o-envelope',
                'connection' => $google,
                'missing' => $googleMissing,
                'meta' => [
                    'Configuration' => $googleMissing === [] ? 'Ready' : 'Missing '.implode(', ', $googleMissing),
                    'Redirect URI' => $googleRedirectUri,
                    'Sender' => config('invoice.google.gmail_sender_email') ?: 'Not configured',
                    'Expires' => optional($google->expires_at)->toDayDateTimeString() ?? 'Not connected',
                    'Last refreshed' => optional($google->last_refreshed_at)->toDayDateTimeString() ?? 'Never',
                    'Last error' => $google->last_error ?: 'None',
                ],
                'connectRoute' => route('oauth.google.start'),
                'testRoute' => route('oauth.google.test-email'),
                'testLabel' => 'Send test email',
                'disconnectRoute' => route('oauth.google.disconnect'),
            ],
        ];

        $connectedCount = collect($integrations)
            ->filter(fn ($integration) => $integration['connection']->isConnected() && blank($integration['connection']->last_error))
            ->count();
        $configuredCount = collect($integrations)->filter(fn ($integration) => $integration['missing'] === [])->count();
        $attentionCount = collect($integrations)->filter(fn ($integration) => filled($integration['connection']->last_error) || $integration['missing'] !== [])->count();

        $statusBadge = function ($integration): array {
            if (filled($integration['connection']->last_error)) {
                return ['Needs attention', 'danger'];
            }

            if ($integration['connection']->isConnected()) {
                return ['Connected', 'success'];
            }

            if ($integration['missing'] !== []) {
                return ['Configuration missing', 'warning'];
            }

            return ['Disconnected', 'neutral'];
        };
    @endphp

    <div class="invoice-page">
        @if (session('error'))
            <div class="invoice-alert invoice-alert--danger">
                {{ session('error') }}
            </div>
        @endif

        @if (session('status'))
            <div class="invoice-alert invoice-alert--success">
                {{ session('status') }}
            </div>
        @endif

        <section class="invoice-hero">
            <div class="invoice-hero__grid">
                <div>
                    <div class="invoice-eyebrow">Connection health</div>
                    <h2 class="invoice-title">External services</h2>
                    <p class="invoice-subtitle">
                        OAuth state, credentials, and delivery readiness for the services that move invoices through the system.
                    </p>
                </div>

                <div class="invoice-stat-grid">
                    <div class="invoice-stat">
                        <div class="invoice-stat__label">Connected</div>
                        <div class="invoice-stat__value">{{ $connectedCount }}/{{ count($integrations) }}</div>
                    </div>
                    <div class="invoice-stat">
                        <div class="invoice-stat__label">Configured</div>
                        <div class="invoice-stat__value">{{ $configuredCount }}/{{ count($integrations) }}</div>
                    </div>
                    <div class="invoice-stat">
                        <div class="invoice-stat__label">Attention</div>
                        <div class="invoice-stat__value">{{ $attentionCount }}</div>
                    </div>
                </div>
            </div>
        </section>

        <div class="invoice-card-grid">
            @foreach ($integrations as $integration)
                @php([$label, $tone] = $statusBadge($integration))

                <section class="invoice-card">
                    <div class="invoice-card__header">
                        <div class="invoice-card__title-row">
                            <div class="invoice-card__icon">
                                <x-filament::icon :icon="$integration['icon']" class="h-5 w-5" />
                            </div>
                            <div>
                                <div class="invoice-eyebrow">{{ $integration['eyebrow'] }}</div>
                                <h3 class="invoice-card__title">{{ $integration['name'] }}</h3>
                                <p class="invoice-card__description">{{ $integration['description'] }}</p>
                            </div>
                        </div>

                        <span class="invoice-badge invoice-badge--{{ $tone }}">{{ $label }}</span>
                    </div>

                    <div class="invoice-card__body">
                        <dl class="invoice-meta">
                            <div class="invoice-meta__row">
                                <dt class="invoice-meta__label">Status</dt>
                                <dd class="invoice-meta__value">{{ str($integration['connection']->status->value)->headline() }}</dd>
                            </div>

                            @foreach ($integration['meta'] as $metaLabel => $metaValue)
                                <div class="invoice-meta__row">
                                    <dt class="invoice-meta__label">{{ $metaLabel }}</dt>
                                    <dd @class([
                                        'invoice-meta__value',
                                        'invoice-mono' => $metaLabel === 'Redirect URI',
                                    ])>
                                        {{ $metaValue }}
                                    </dd>
                                </div>
                            @endforeach
                        </dl>

                        @if ($integration['missing'] !== [])
                            <div class="invoice-chip-list" aria-label="Missing configuration">
                                @foreach ($integration['missing'] as $missing)
                                    <span class="invoice-chip">{{ $missing }}</span>
                                @endforeach
                            </div>
                        @endif

                        <div class="invoice-actions">
                            @if ($integration['missing'] === [])
                                <x-filament::button tag="a" :href="$integration['connectRoute']" icon="heroicon-o-link">
                                    Connect
                                </x-filament::button>
                            @else
                                <x-filament::button icon="heroicon-o-link" disabled>
                                    Connect
                                </x-filament::button>
                            @endif

                            <form method="POST" action="{{ $integration['testRoute'] }}">
                                @csrf
                                <x-filament::button color="gray" icon="heroicon-o-signal" type="submit">
                                    {{ $integration['testLabel'] }}
                                </x-filament::button>
                            </form>

                            <form method="POST" action="{{ $integration['disconnectRoute'] }}">
                                @csrf
                                <x-filament::button color="danger" outlined icon="heroicon-o-x-mark" type="submit">
                                    Disconnect
                                </x-filament::button>
                            </form>
                        </div>
                    </div>
                </section>
            @endforeach
        </div>

        @if ($attentionCount > 0)
            <section class="invoice-alert">
                <strong>Attention needed:</strong>
                {{ $attentionCount }} integration {{ $attentionCount === 1 ? 'has' : 'have' }} missing configuration or a stored error.
            </section>
        @endif
    </div>
</x-filament-panels::page>
