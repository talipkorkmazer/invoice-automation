<x-filament-panels::page>
    @include('filament.pages.partials.custom-page-styles')

    @php
        $backupRoot = storage_path('app/backups');
        $backups = \Illuminate\Support\Facades\File::exists($backupRoot)
            ? collect(\Illuminate\Support\Facades\File::allFiles($backupRoot))
                ->filter(fn ($file) => str_ends_with($file->getFilename(), '.tar.gz'))
                ->sortByDesc(fn ($file) => $file->getMTime())
            : collect();

        $latestBackup = $backups->first();
        $totalBackupSize = $backups->sum(fn ($file) => $file->getSize());
        $formatBytes = fn (int $bytes): string => $bytes >= 1048576
            ? number_format($bytes / 1048576, 2).' MB'
            : number_format(max($bytes, 1) / 1024, 1).' KB';

        $runtimeSettings = [
            'Timezone' => config('invoice.timezone'),
            'Default run time' => config('invoice.run_time'),
            'SQLite database' => config('database.connections.sqlite.database'),
            'Queue connection' => config('queue.default'),
        ];
    @endphp

    <div class="invoice-page">
        <section class="invoice-hero">
            <div class="invoice-hero__grid">
                <div>
                    <div class="invoice-eyebrow">Application control</div>
                    <h2 class="invoice-title">Runtime settings and backups</h2>
                    <p class="invoice-subtitle">
                        Operational values that determine when the automation runs, where data is stored, and what backup archives are available.
                    </p>
                </div>

                <div class="invoice-stat-grid">
                    <div class="invoice-stat">
                        <div class="invoice-stat__label">Backups</div>
                        <div class="invoice-stat__value">{{ $backups->count() }}</div>
                    </div>
                    <div class="invoice-stat">
                        <div class="invoice-stat__label">Total size</div>
                        <div class="invoice-stat__value">{{ $formatBytes($totalBackupSize) }}</div>
                    </div>
                    <div class="invoice-stat">
                        <div class="invoice-stat__label">Queue</div>
                        <div class="invoice-stat__value">{{ str(config('queue.default'))->headline() }}</div>
                    </div>
                </div>
            </div>
        </section>

        <div class="invoice-card-grid">
            <section class="invoice-card">
                <div class="invoice-card__header">
                    <div class="invoice-card__title-row">
                        <div class="invoice-card__icon">
                            <x-filament::icon icon="heroicon-o-adjustments-horizontal" class="h-5 w-5" />
                        </div>
                        <div>
                            <div class="invoice-eyebrow">Current values</div>
                            <h3 class="invoice-card__title">Runtime settings</h3>
                            <p class="invoice-card__description">Loaded from the active environment and Laravel configuration.</p>
                        </div>
                    </div>
                </div>

                <div class="invoice-card__body">
                    <dl class="invoice-meta">
                        @foreach ($runtimeSettings as $label => $value)
                            <div class="invoice-meta__row">
                                <dt class="invoice-meta__label">{{ $label }}</dt>
                                <dd @class([
                                    'invoice-meta__value',
                                    'invoice-mono' => $label === 'SQLite database',
                                ])>
                                    {{ filled($value) ? $value : 'Not configured' }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>

            <section class="invoice-card">
                <div class="invoice-card__header">
                    <div class="invoice-card__title-row">
                        <div class="invoice-card__icon">
                            <x-filament::icon icon="heroicon-o-archive-box-arrow-down" class="h-5 w-5" />
                        </div>
                        <div>
                            <div class="invoice-eyebrow">Storage</div>
                            <h3 class="invoice-card__title">Backup archive</h3>
                            <p class="invoice-card__description">Downloadable tarballs created by the backup command.</p>
                        </div>
                    </div>

                    <span class="invoice-badge invoice-badge--{{ $backups->isEmpty() ? 'warning' : 'success' }}">
                        {{ $backups->isEmpty() ? 'No backups' : 'Available' }}
                    </span>
                </div>

                <div class="invoice-card__body">
                    <dl class="invoice-meta">
                        <div class="invoice-meta__row">
                            <dt class="invoice-meta__label">Backup root</dt>
                            <dd class="invoice-meta__value invoice-mono">{{ $backupRoot }}</dd>
                        </div>
                        <div class="invoice-meta__row">
                            <dt class="invoice-meta__label">Latest</dt>
                            <dd class="invoice-meta__value">
                                {{ $latestBackup ? date('M j, Y H:i', $latestBackup->getMTime()) : 'None yet' }}
                            </dd>
                        </div>
                    </dl>

                    <div class="invoice-list">
                        @forelse ($backups as $backup)
                            @php($relative = str_replace(storage_path('app/backups/').'/', '', $backup->getPathname()))
                            <div class="invoice-list__item">
                                <div>
                                    <div class="invoice-list__title">{{ $relative }}</div>
                                    <div class="invoice-list__meta">
                                        {{ $formatBytes($backup->getSize()) }} / {{ date('M j, Y H:i', $backup->getMTime()) }}
                                    </div>
                                </div>

                                <x-filament::button
                                    tag="a"
                                    color="gray"
                                    icon="heroicon-o-arrow-down-tray"
                                    :href="route('admin.backups.download', ['backup' => $relative])"
                                >
                                    Download
                                </x-filament::button>
                            </div>
                        @empty
                            <div class="invoice-empty">
                                No backup archives have been created yet.
                            </div>
                        @endforelse
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>
