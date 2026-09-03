<?php

namespace Tests\Feature;

use App\Services\Monitoring\ProductionReadinessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_testing_environment_fails_production_env_check(): void
    {
        $checks = collect(app(ProductionReadinessService::class)->checks())
            ->keyBy('key');

        $this->assertFalse($checks['app_env']['ok']);
        $this->assertTrue($checks['database']['ok']);
        $this->assertTrue($checks['app_key']['ok']);
        $this->assertFalse(app(ProductionReadinessService::class)->ready());
    }
}
