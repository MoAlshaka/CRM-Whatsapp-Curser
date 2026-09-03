<?php

namespace App\Services\Monitoring;

use App\Models\ActivityLog;
use App\Models\Backup;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class SystemHealthService
{
    public function __construct(
        private readonly BackupService $backups,
    ) {}

    /**
     * @return array{
     *     database: bool,
     *     cache: bool,
     *     failed_jobs: int,
     *     last_backup_at: ?string,
     *     last_backup_human: ?string,
     *     backup_stale: bool,
     *     backup_size: ?string
     * }
     */
    public function snapshot(): array
    {
        $latestBackup = $this->backups->latest();
        $staleHours = max(1, (int) config('monitoring.backup.stale_hours', 26));

        $backupStale = $latestBackup === null
            || $latestBackup->completed_at->lt(now()->subHours($staleHours));

        return [
            'database' => $this->databaseHealthy(),
            'cache' => $this->cacheHealthy(),
            'failed_jobs' => $this->failedJobsCount(),
            'last_backup_at' => $latestBackup?->completed_at?->toIso8601String(),
            'last_backup_human' => $latestBackup?->completed_at?->diffForHumans(),
            'backup_stale' => $backupStale,
            'backup_size' => $latestBackup ? $this->formatBytes($latestBackup->size_bytes) : null,
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, ActivityLog>
     */
    public function recentActivity(int $limit = 10): \Illuminate\Support\Collection
    {
        return ActivityLog::query()
            ->with(['actor', 'tenant'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    private function databaseHealthy(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function cacheHealthy(): bool
    {
        try {
            $key = 'health:probe:'.uniqid('', true);
            Cache::put($key, 'ok', 10);

            return Cache::get($key) === 'ok';
        } catch (\Throwable) {
            return false;
        }
    }

    private function failedJobsCount(): int
    {
        if (! DB::getSchemaBuilder()->hasTable('failed_jobs')) {
            return 0;
        }

        return (int) DB::table('failed_jobs')->count();
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / (1024 * 1024), 2).' MB';
    }
}
