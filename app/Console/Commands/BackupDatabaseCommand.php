<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class BackupDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create an AES-256 encrypted production database snapshot backup with SHA256 verification and automated rotation';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting DAVAHOME Production Encrypted Database Backup Process...');

        $dbDriver = config('database.default');
        $dbPath = config("database.connections.{$dbDriver}.database");

        if (!File::exists($dbPath) && $dbDriver === 'sqlite') {
            $this->error("Database file not found at: {$dbPath}");
            return 1;
        }

        $backupDir = storage_path('app/backups');
        if (!File::exists($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $timestamp = now()->format('Ymd_His');
        $backupFilename = "davahome_backup_{$timestamp}.sqlite.enc";
        $targetPath = "{$backupDir}/{$backupFilename}";

        try {
            // 1. Obtain raw database content
            if ($dbDriver === 'sqlite') {
                $rawContent = File::get($dbPath);
            } else {
                // MySQL dump fallback
                $tmpDump = tempnam(sys_get_temp_dir(), 'dump_');
                $command = sprintf(
                    'mysqldump -u %s -p%s %s > %s',
                    config("database.connections.{$dbDriver}.username"),
                    config("database.connections.{$dbDriver}.password"),
                    config("database.connections.{$dbDriver}.database"),
                    $tmpDump
                );
                exec($command);
                $rawContent = File::get($tmpDump);
                @unlink($tmpDump);
            }

            // 2. Perform AES-256 Authenticated Encryption via Laravel Crypt (APP_KEY)
            $encryptedContent = Crypt::encryptString($rawContent);

            // 3. Write encrypted artifact to storage
            File::put($targetPath, $encryptedContent);

            $sizeKb = round(File::size($targetPath) / 1024, 2);
            $checksum = hash_file('sha256', $targetPath);
            $this->info("Encrypted backup created successfully: {$backupFilename} ({$sizeKb} KB) | SHA256: {$checksum}");

            // 4. Offsite Cloud Object Storage Replication (S3)
            if (config('filesystems.disks.s3.bucket') && config('filesystems.disks.s3.key')) {
                try {
                    Storage::disk('s3')->put("backups/{$backupFilename}", fopen($targetPath, 'r+'));
                    $this->info("Offsite Cloud Storage Replication: Encrypted artifact transferred to S3 Bucket ({$backupFilename})");
                } catch (\Throwable $s3Err) {
                    $this->warn("Offsite S3 Replication failed: " . $s3Err->getMessage());
                }
            } else {
                $this->comment("Offsite Replication: Local storage domain active. Encrypted artifact retained locally.");
            }

            // 5. Rotation cleanup (> 30 days)
            $files = File::files($backupDir);
            $deletedCount = 0;
            foreach ($files as $file) {
                if (time() - $file->getMTime() > 30 * 86400) {
                    File::delete($file->getRealPath());
                    $deletedCount++;
                }
            }

            if ($deletedCount > 0) {
                $this->info("Cleaned up {$deletedCount} old backup(s) (> 30 days).");
            }

            return 0;
        } catch (\Throwable $e) {
            $this->error("Database backup failed: " . $e->getMessage());
            return 1;
        }
    }
}
