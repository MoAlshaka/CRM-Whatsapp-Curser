<?php

namespace App\Console\Commands;

use App\Services\Monitoring\BackupService;
use Illuminate\Console\Command;

final class BackupRunCommand extends Command
{
    protected $signature = 'backup:run';

    protected $description = 'Create a database backup and store metadata';

    public function handle(BackupService $backups): int
    {
        $backup = $backups->run();

        $this->info("Backup completed: {$backup->path} ({$backup->size_bytes} bytes)");

        return self::SUCCESS;
    }
}
