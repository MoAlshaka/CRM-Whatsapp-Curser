<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        config(['monitoring.api_rate_limit' => 2]);

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoTenantSeeder::class,
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
    }

    public function test_api_requests_are_rate_limited(): void
    {
        Sanctum::actingAs($this->owner);

        $this->getJson('/api/v1/contacts')->assertOk();
        $this->getJson('/api/v1/contacts')->assertOk();
        $this->getJson('/api/v1/contacts')->assertStatus(429);
    }
}
