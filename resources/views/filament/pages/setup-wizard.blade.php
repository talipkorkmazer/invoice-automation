<x-filament-panels::page>
    @include('filament.pages.partials.custom-page-styles')

    @php
        $templateCount = \App\Models\RecurringInvoiceTemplate::count();
        $dryRunCount = \App\Models\InvoiceRun::whereIn('status', [
            \App\Enums\InvoiceRunStatus::DryRunReady,
            \App\Enums\InvoiceRunStatus::AwaitingApproval,
        ])->count();

        $checkGroups = [
            'Foundation' => [
                [
                    'label' => 'App URL configured',
                    'description' => config('app.url') ?: 'APP_URL is empty.',
                    'passed' => filled(config('app.url')),
                ],
                [
                    'label' => 'Timezone Europe/Istanbul',
                    'description' => 'App: '.config('app.timezone').' / Invoice: '.config('invoice.timezone'),
                    'passed' => config('app.timezone') === 'Europe/Istanbul' || config('invoice.timezone') === 'Europe/Istanbul',
                ],
                [
                    'label' => 'SQLite database configured',
                    'description' => config('database.connections.sqlite.database'),
                    'passed' => config('database.default') === 'sqlite',
                ],
            ],
            'Security' => [
                [
                    'label' => 'Admin TOTP available',
                    'description' => 'Multi-factor authentication is required for the admin panel.',
                    'passed' => auth()->user()?->getAppAuthenticationSecret() !== null,
                ],
            ],
            'Integrations' => [
                [
                    'label' => 'Paraşüt OAuth connected',
                    'description' => 'Required for invoice creation and e-document status.',
                    'passed' => \App\Models\OAuthConnection::forProvider(\App\Enums\ConnectionProvider::Parasut)->isConnected(),
                ],
                [
                    'label' => 'Google OAuth connected',
                    'description' => 'Required for Gmail delivery after approval.',
                    'passed' => \App\Models\OAuthConnection::forProvider(\App\Enums\ConnectionProvider::Google)->isConnected(),
                ],
            ],
            'Invoice data' => [
                [
                    'label' => 'Issuer company selected',
                    'description' => 'At least one active issuer company exists.',
                    'passed' => \App\Models\IssuerCompany::where('is_active', true)->exists(),
                ],
                [
                    'label' => 'At least two templates',
                    'description' => $templateCount.' recurring '.str('template')->plural($templateCount).' found.',
                    'passed' => $templateCount >= 2,
                ],
                [
                    'label' => 'Dry-run created',
                    'description' => $dryRunCount.' dry-run '.str('record')->plural($dryRunCount).' ready for review.',
                    'passed' => $dryRunCount > 0,
                ],
            ],
        ];

        $checks = collect($checkGroups)->flatten(1);
        $readyCount = $checks->where('passed', true)->count();
        $totalCount = $checks->count();
        $completion = $totalCount > 0 ? (int) round(($readyCount / $totalCount) * 100) : 0;
    @endphp

    <div class="invoice-page">
        <section class="invoice-hero">
            <div class="invoice-hero__grid">
                <div>
                    <div class="invoice-eyebrow">First-run readiness</div>
                    <h2 class="invoice-title">{{ $completion }}% ready</h2>
                    <p class="invoice-subtitle">
                        {{ $readyCount }} of {{ $totalCount }} setup checks are complete across configuration, security, integrations, and invoice data.
                    </p>
                    <div class="invoice-progress" style="margin-top: 1rem;">
                        <div class="invoice-progress__bar" style="width: {{ $completion }}%;"></div>
                    </div>
                </div>

                <div class="invoice-stat-grid">
                    <div class="invoice-stat">
                        <div class="invoice-stat__label">Ready</div>
                        <div class="invoice-stat__value">{{ $readyCount }}</div>
                    </div>
                    <div class="invoice-stat">
                        <div class="invoice-stat__label">Pending</div>
                        <div class="invoice-stat__value">{{ $totalCount - $readyCount }}</div>
                    </div>
                    <div class="invoice-stat">
                        <div class="invoice-stat__label">Checks</div>
                        <div class="invoice-stat__value">{{ $totalCount }}</div>
                    </div>
                </div>
            </div>
        </section>

        <div class="invoice-card-grid">
            @foreach ($checkGroups as $group => $groupChecks)
                @php
                    $groupReady = collect($groupChecks)->where('passed', true)->count();
                    $groupTotal = count($groupChecks);
                @endphp

                <section class="invoice-card">
                    <div class="invoice-card__header">
                        <div class="invoice-card__title-row">
                            <div class="invoice-card__icon">
                                <x-filament::icon
                                    :icon="match ($group) {
                                        'Foundation' => 'heroicon-o-command-line',
                                        'Security' => 'heroicon-o-shield-check',
                                        'Integrations' => 'heroicon-o-link',
                                        default => 'heroicon-o-document-check',
                                    }"
                                    class="h-5 w-5"
                                />
                            </div>
                            <div>
                                <div class="invoice-eyebrow">{{ $groupReady }}/{{ $groupTotal }} ready</div>
                                <h3 class="invoice-card__title">{{ $group }}</h3>
                            </div>
                        </div>

                        <span class="invoice-badge invoice-badge--{{ $groupReady === $groupTotal ? 'success' : 'warning' }}">
                            {{ $groupReady === $groupTotal ? 'Complete' : 'Pending' }}
                        </span>
                    </div>

                    <div class="invoice-card__body">
                        <div class="invoice-check-list">
                            @foreach ($groupChecks as $check)
                                <div class="invoice-check">
                                    <div>
                                        <div class="invoice-check__title">{{ $check['label'] }}</div>
                                        <div class="invoice-check__description">{{ $check['description'] }}</div>
                                    </div>

                                    <span class="invoice-badge invoice-badge--{{ $check['passed'] ? 'success' : 'warning' }}">
                                        {{ $check['passed'] ? 'Ready' : 'Pending' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
