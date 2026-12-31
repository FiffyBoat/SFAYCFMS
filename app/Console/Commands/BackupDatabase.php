<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--retention=7 : Number of backup files to keep}';

    protected $description = 'Create a compressed PostgreSQL database backup and prune old files';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (config('database.default') !== 'pgsql') {
            $this->error('The backup command currently supports PostgreSQL only.');

            return self::FAILURE;
        }

        $directory = storage_path('app/private/backups');
        File::ensureDirectoryExists($directory);
        $path = $directory.DIRECTORY_SEPARATOR.'sfyc-fms-'.now()->format('Ymd-His').'.dump';
        $connection = config('database.connections.pgsql');
        $process = new Process(
            [(string) env('PG_DUMP_BINARY', 'pg_dump'), '--format=custom', '--no-owner', '--file='.$path, '--host='.$connection['host'], '--port='.(string) $connection['port'], '--username='.$connection['username'], $connection['database']],
            base_path(),
            [
                'PGPASSWORD' => (string) $connection['password'],
                'PGSSLMODE' => (string) ($connection['sslmode'] ?? 'prefer'),
            ],
        );
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            File::delete($path);
            $this->error(trim($process->getErrorOutput()) ?: 'pg_dump failed. Ensure PostgreSQL client tools are installed.');

            return self::FAILURE;
        }

        $retention = max((int) $this->option('retention'), 1);
        collect(File::glob($directory.DIRECTORY_SEPARATOR.'*.dump'))->sortDesc()->slice($retention)->each(fn (string $oldBackup): bool => File::delete($oldBackup));
        $this->info('Database backup created: '.basename($path));

        return self::SUCCESS;
    }
}
