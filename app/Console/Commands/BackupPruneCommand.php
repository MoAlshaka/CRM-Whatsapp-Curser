<?php

namespace App\Console\Commands;

use App\Services\Monitoring\BackupService;
use Illuminate\Console\Command;

final class BackupPruneCommand extends Command
{
    protected $signature = 'backup:prune';

    protected $description = 'Remove old backups beyond the retention policy';

    public function handle(BackupService $backups): int
    {
        $deleted = $backups->prune();

        $this->info("Pruned {$deleted} backup(s).");

        return self::SUCCESS;
    }
}
