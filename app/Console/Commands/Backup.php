<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Database dump + uploaded files (prescription copies) into BACKUP_PATH,
 * keeping the newest BACKUP_KEEP_DAYS days.
 */
class Backup extends Command
{
    protected $signature = 'nazorat:backup';

    protected $description = 'Back up the database and uploaded files';

    public function handle(): int
    {
        $dir = rtrim(config('nazorat.backup.path'), '/');
        File::ensureDirectoryExists($dir, 0700);
        $stamp = now()->format('Ymd-His');
        $db = config('database.connections.pgsql');

        $dump = new Process(
            ['pg_dump', '--format=custom', '--no-owner', '--file='.$dir."/nazorat-db-{$stamp}.dump",
                '--host='.$db['host'], '--port='.$db['port'], '--username='.$db['username'], $db['database']],
            null,
            ['PGPASSWORD' => (string) $db['password']],
            null,
            3600,
        );
        $dump->run();
        if (! $dump->isSuccessful()) {
            $this->error('pg_dump failed: '.$dump->getErrorOutput());

            return self::FAILURE;
        }

        $files = new Process(['tar', '-czf', $dir."/nazorat-files-{$stamp}.tar.gz", '-C', storage_path('app'), 'private'], null, null, null, 3600);
        $files->run();
        if (! $files->isSuccessful() && is_dir(storage_path('app/private'))) {
            $this->error('File archive failed: '.$files->getErrorOutput());

            return self::FAILURE;
        }

        foreach (["nazorat-db-{$stamp}.dump", "nazorat-files-{$stamp}.tar.gz"] as $name) {
            if (! $this->secure($dir.'/'.$name)) {
                return self::FAILURE;
            }
        }

        $keep = (int) config('nazorat.backup.keep_days');
        foreach (File::files($dir) as $file) {
            if (str_starts_with($file->getFilename(), 'nazorat-') && $file->getMTime() < now()->subDays($keep)->getTimestamp()) {
                File::delete($file->getPathname());
            }
        }

        $this->info("Backup written to {$dir} ({$stamp}).");

        return self::SUCCESS;
    }

    /**
     * Make a backup file readable by its owner only and, when an age recipient is configured,
     * replace it with an encrypted copy (the private key is kept off the server).
     */
    private function secure(string $path): bool
    {
        if (! is_file($path)) {
            return true;
        }
        chmod($path, 0600);

        $recipient = config('nazorat.backup.age_recipient');
        if (blank($recipient)) {
            return true;
        }

        $age = new Process(['age', '--encrypt', '--recipient', $recipient, '--output', $path.'.age', $path], null, null, null, 3600);
        $age->run();
        if (! $age->isSuccessful()) {
            File::delete($path.'.age');
            $this->error('Encryption failed: '.$age->getErrorOutput());

            return false;
        }
        chmod($path.'.age', 0600);
        File::delete($path);

        return true;
    }
}
