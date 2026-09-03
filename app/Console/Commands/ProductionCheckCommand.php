<?php

namespace App\Console\Commands;

use App\Services\Monitoring\ProductionReadinessService;
use Illuminate\Console\Command;

final class ProductionCheckCommand extends Command
{
    protected $signature = 'production:check';

    protected $description = 'Verify production readiness checks';

    public function handle(ProductionReadinessService $readiness): int
    {
        $failed = 0;

        foreach ($readiness->checks() as $check) {
            $status = $check['ok'] ? 'OK' : 'FAIL';
            $this->line(sprintf('[%s] %s (%s)', $status, $check['key'], $check['detail']));

            if (! $check['ok']) {
                $failed++;
            }
        }

        if ($failed > 0) {
            $this->error("{$failed} check(s) failed.");

            return self::FAILURE;
        }

        $this->info('All production checks passed.');

        return self::SUCCESS;
    }
}
