<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GlobalSearchService;
use Database\Seeders\DemoContactSeeder;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoTenantSeeder::class,
            DemoContactSeeder::class,
        ]);
    }

    public function test_global_search_finds_contacts_within_tenant(): void
    {
        $owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        set_tenant($owner->tenant);

        $results = app(GlobalSearchService::class)->search('Mohamed');

        $this->assertTrue($results->isNotEmpty());
        $this->assertSame('contact', $results->first()['type']);
        $this->assertSame('Mohamed Hassan', $results->first()['title']);
    }
}
