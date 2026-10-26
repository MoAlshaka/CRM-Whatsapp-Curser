<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\PlatformUser;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlatformPlanTest extends TestCase
{
    use RefreshDatabase;

    private PlatformUser $admin;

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
    }

    public function test_platform_admin_can_create_and_deactivate_plan(): void
    {
        Livewire::actingAs($this->admin, 'platform')
            ->test('platform.plans.index')
            ->set('formName', 'تجربة')
            ->set('formPriceMonthly', '99')
            ->set('formPriceYearly', '990')
            ->set('formCurrency', 'egp')
            ->set('formUsersLimit', '3')
            ->set('formContactsLimit', '100')
            ->set('formMessagesLimit', '200')
            ->set('formChannelsLimit', '1')
            ->set('formIsActive', true)
            ->call('save')
            ->assertHasNoErrors();

        $plan = Plan::query()->where('name', 'تجربة')->firstOrFail();

        $this->assertTrue($plan->is_active);
        $this->assertSame('EGP', $plan->currency);

        Livewire::actingAs($this->admin, 'platform')
            ->test('platform.plans.index')
            ->call('toggleActive', $plan->id);

        $this->assertFalse($plan->fresh()->is_active);
    }

    public function test_unused_plan_can_be_deleted(): void
    {
        $plan = Plan::query()->create([
            'name' => 'مؤقتة',
            'slug' => 'temporary-plan',
            'price_monthly' => 10,
            'price_yearly' => 100,
            'currency' => 'EGP',
            'users_limit' => 1,
            'contacts_limit' => 10,
            'messages_limit' => 10,
            'channels_limit' => 1,
            'storage_limit_mb' => 512,
            'automation_limit' => 10,
            'quick_replies_limit' => 50,
            'is_active' => true,
            'sort_order' => 99,
        ]);

        Livewire::actingAs($this->admin, 'platform')
            ->test('platform.plans.index')
            ->call('deletePlan', $plan->id);

        $this->assertNull(Plan::query()->find($plan->id));
    }

    public function test_plan_with_subscription_cannot_be_deleted(): void
    {
        $plan = Plan::query()->where('slug', 'starter')->firstOrFail();

        $this->assertTrue($plan->subscriptions()->exists());

        Livewire::actingAs($this->admin, 'platform')
            ->test('platform.plans.index')
            ->call('deletePlan', $plan->id);

        $this->assertNotNull(Plan::query()->find($plan->id));
    }
}
