<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Lead;
use App\Models\User;
use App\Services\GlobalSearchService;
use Database\Seeders\DemoContactSeeder;
use Database\Seeders\DemoLeadSeeder;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadGlobalSearchTest extends TestCase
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
            DemoLeadSeeder::class,
        ]);
    }

    public function test_global_search_returns_leads(): void
    {
        $owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        set_tenant($owner->tenant);

        $results = app(GlobalSearchService::class)->search('Mohamed');

        $this->assertTrue($results->contains(fn ($item) => $item['type'] === 'lead'));
    }
}
