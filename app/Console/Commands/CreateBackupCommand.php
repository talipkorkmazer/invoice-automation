<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;

class CreateBackupCommand extends Command
{
    protected $signature = 'backups:create';

    protected $description = 'Create a local database/PDF/log backup archive.';

    public function handle(): int
    {
        $date = now()->format('Y-m-d');
        $name = 'invoice-automation-backup-'.now()->format('Y-m-d-His').'.tar.gz';
        $directory = storage_path('app/backups/'.$date);
        $path = $directory.'/'.$name;

        File::ensureDirectoryExists($directory);

        $sources = [
            'app/data',
            'app/private/invoices',
            'logs',
        ];

        $existing = array_values(array_filter($sources, fn (string $source): bool => File::exists(storage_path($source))));

        if ($existing === []) {
            throw new RuntimeException('No backup sources exist yet.');
        }

        $command = sprintf(
            'tar -czf %s -C %s %s',
            escapeshellarg($path),
            escapeshellarg(storage_path()),
            implode(' ', array_map('escapeshellarg', $existing)),
        );

        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException('Backup archive creation failed.');
        }

        $this->info($path);

        return self::SUCCESS;
    }
}
