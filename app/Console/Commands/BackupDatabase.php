<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * NFR-06 / DR-06: daily MySQL/MariaDB dump, keeping 14 days.
 * Point BACKUP_PATH at storage that is separate from the application server
 * (e.g. a mounted volume or a synced bucket) in production.
 */
class BackupDatabase extends Command
{
    protected $signature = 'turfz:backup-database {--keep=14 : Days of backups to keep}';

    protected $description = 'Dump the database to a gzip file and prune old backups';

    public function handle(): int
    {
        $config = config('database.connections.'.config('database.default'));
        if (! in_array($config['driver'], ['mysql', 'mariadb'], true)) {
            $this->error('Backups are only supported for MySQL/MariaDB.');

            return self::FAILURE;
        }

        $dir = env('BACKUP_PATH', storage_path('app/backups'));
        File::ensureDirectoryExists($dir);
        $file = $dir.'/turfz-'.now()->format('Y-m-d-His').'.sql.gz';

        $process = Process::fromShellCommandline(
            'mysqldump --single-transaction --routines --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" "$DB_NAME" | gzip > "$FILE"',
            null,
            [
                'DB_HOST' => $config['host'], 'DB_PORT' => (string) $config['port'], 'DB_USER' => $config['username'],
                'DB_NAME' => $config['database'], 'MYSQL_PWD' => (string) $config['password'], 'FILE' => $file,
            ],
            null,
            600
        );
        $process->run();

        if (! $process->isSuccessful() || ! filesize($file)) {
            $this->error('Backup failed: '.$process->getErrorOutput());

            return self::FAILURE;
        }

        $cutoff = now()->subDays((int) $this->option('keep'))->getTimestamp();
        foreach (File::glob($dir.'/turfz-*.sql.gz') as $old) {
            if (filemtime($old) < $cutoff) {
                File::delete($old);
            }
        }

        $this->info("Backup written to {$file}");

        return self::SUCCESS;
    }
}
