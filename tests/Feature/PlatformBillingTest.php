<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PlatformUser;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlatformBillingTest extends TestCase
{
    use RefreshDatabase;

    private PlatformUser $admin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            PlatformAdminSeeder::class,
            DemoTenantSeeder::class,
        ]);

        $this->admin = PlatformUser::query()->where('email', 'admin@platform.local')->firstOrFail();
        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
    }

    public function test_platform_subscriptions_page_renders(): void
    {
        $this->actingAs($this->admin, 'platform')
            ->get('/ar/platform/subscriptions')
            ->assertOk()
            ->assertSee(__('billing.subscriptions_title', [], 'ar'), false)
            ->assertSee('Demo Company', false);
    }

    public function test_platform_invoices_page_renders(): void
    {
        Livewire::actingAs($this->owner, 'web')
            ->test('app.billing.index')
            ->call('upgrade', \App\Models\Plan::query()->where('slug', 'growth')->firstOrFail()->id);

        $invoice = Invoice::query()->withoutGlobalScope('tenant')->firstOrFail();

        $this->actingAs($this->admin, 'platform')
            ->get('/ar/platform/invoices')
            ->assertOk()
            ->assertSee(__('billing.invoices_title', [], 'ar'), false)
            ->assertSee($invoice->number, false);
    }
}
