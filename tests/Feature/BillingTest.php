<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoTenantSeeder::class,
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
    }

    public function test_billing_page_renders_for_owner(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/billing')
            ->assertOk()
            ->assertSee(__('billing.title', [], 'ar'), false)
            ->assertSee('Starter', false);
    }

    public function test_billing_page_shows_usage(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/billing')
            ->assertOk()
            ->assertSee(__('billing.usage', [], 'ar'), false);
    }
}
