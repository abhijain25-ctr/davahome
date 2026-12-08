<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;

class RestoreDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:restore {file? : Name of backup file in storage/app/backups or "latest"}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restore database snapshot from storage/app/backups with transparent AES-256 decryption';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting DAVAHOME Production Database Restoration Process...');

        $backupDir = storage_path('app/backups');
        if (!File::exists($backupDir)) {
            $this->error("Backup directory does not exist at: {$backupDir}");
            return 1;
        }

        $fileArg = $this->argument('file') ?: 'latest';

        if ($fileArg === 'latest') {
            $files = File::files($backupDir);
            if (empty($files)) {
                $this->error("No backup files found in {$backupDir}");
                return 1;
            }
            usort($files, fn($a, $b) => $b->getMTime() <=> $a->getMTime());
            $targetBackup = $files[0]->getRealPath();
        } else {
            $targetBackup = "{$backupDir}/{$fileArg}";
            if (!File::exists($targetBackup)) {
                $targetBackup = $fileArg; // Try direct path
                if (!File::exists($targetBackup)) {
                    $this->error("Specified backup file not found: {$fileArg}");
                    return 1;
                }
            }
        }

        $filename = basename($targetBackup);
        $this->info("Target backup artifact: {$filename}");

        $dbDriver = config('database.default');
        $dbPath = config("database.connections.{$dbDriver}.database");

        try {
            $fileContent = File::get($targetBackup);
            $decryptedData = null;

            // 1. Attempt decryption if artifact is encrypted (.enc extension or JSON payload)
            if (str_ends_with($filename, '.enc') || str_starts_with(trim($fileContent), '{')) {
                try {
                    $decryptedData = Crypt::decryptString($fileContent);
                    $this->info("AES-256 decryption verified successfully.");
                } catch (DecryptException $e) {
                    $this->error("DECRYPTION FAILED: Invalid encryption key or corrupted backup artifact!");
                    return 1;
                } catch (\Throwable $e) {
                    $this->error("DECRYPTION FAILED: " . $e->getMessage());
                    return 1;
                }
            } else {
                // Legacy unencrypted backup
                $decryptedData = $fileContent;
                $this->comment("Notice: Restoring legacy unencrypted backup artifact.");
            }

            // 2. Perform database restoration
            if ($dbDriver === 'sqlite') {
                File::put($dbPath, $decryptedData);
                $this->info("SQLite database restored successfully to {$dbPath}");
            } else {
                $tmpDump = tempnam(sys_get_temp_dir(), 'restore_');
                File::put($tmpDump, $decryptedData);

                $command = sprintf(
                    'mysql -u %s -p%s %s < %s',
                    config("database.connections.{$dbDriver}.username"),
                    config("database.connections.{$dbDriver}.password"),
                    config("database.connections.{$dbDriver}.database"),
                    $tmpDump
                );
                exec($command);
                @unlink($tmpDump);
                $this->info("MySQL database restored successfully to " . config("database.connections.{$dbDriver}.database"));
            }

            return 0;
        } catch (\Throwable $e) {
            $this->error("Database restoration failed: " . $e->getMessage());
            return 1;
        }
    }
}
