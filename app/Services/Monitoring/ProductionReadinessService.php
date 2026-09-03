<?php

namespace App\Services\Monitoring;

use App\Models\Backup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ProductionReadinessService
{
    /**
     * @return array<int, array{key: string, ok: bool, detail: string}>
     */
    public function checks(): array
    {
        $env = (string) config('app.env');
        $debug = (bool) config('app.debug');
        $key = (string) config('app.key');
        $queue = (string) config('queue.default');
        $cache = (string) config('cache.default');
        $latestBackup = Backup::query()->latest('completed_at')->first();
        $staleHours = max(1, (int) config('monitoring.backup.stale_hours', 26));
        $backupFresh = $latestBackup !== null
            && $latestBackup->completed_at->gte(now()->subHours($staleHours));

        $failedJobs = Schema::hasTable('failed_jobs')
            ? (int) DB::table('failed_jobs')->count()
            : 0;

        return [
            [
                'key' => 'app_env',
                'ok' => $env === 'production',
                'detail' => $env,
            ],
            [
                'key' => 'app_debug',
                'ok' => $debug === false,
                'detail' => $debug ? 'true' : 'false',
            ],
            [
                'key' => 'app_key',
                'ok' => $key !== '',
                'detail' => $key !== '' ? 'set' : 'missing',
            ],
            [
                'key' => 'queue',
                'ok' => in_array($queue, ['database', 'redis'], true),
                'detail' => $queue,
            ],
            [
                'key' => 'cache',
                'ok' => $cache !== 'null',
                'detail' => $cache,
            ],
            [
                'key' => 'database',
                'ok' => $this->databaseHealthy(),
                'detail' => (string) config('database.default'),
            ],
            [
                'key' => 'backup',
                'ok' => $backupFresh,
                'detail' => $latestBackup?->completed_at?->toDateTimeString() ?? 'none',
            ],
            [
                'key' => 'failed_jobs',
                'ok' => $failedJobs === 0,
                'detail' => (string) $failedJobs,
            ],
        ];
    }

    public function ready(): bool
    {
        foreach ($this->checks() as $check) {
            if (! $check['ok']) {
                return false;
            }
        }

        return true;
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
}
