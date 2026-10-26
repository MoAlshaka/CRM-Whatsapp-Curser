<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\PlatformUser;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SubscriptionBillingTest extends TestCase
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

    public function test_tenant_can_upgrade_plan_via_billing_page(): void
    {
        $growth = Plan::query()->where('slug', 'growth')->firstOrFail();

        Livewire::actingAs($this->owner, 'web')
            ->test('app.billing.index')
            ->set('billingCycle', 'monthly')
            ->call('upgrade', $growth->id)
            ->assertHasNoErrors();

        $this->owner->tenant->refresh();

        $this->assertSame($growth->id, $this->owner->tenant->activeSubscription?->plan_id);
        $this->assertSame('active', $this->owner->tenant->activeSubscription?->status);

        $this->assertDatabaseHas('invoices', [
            'tenant_id' => $this->owner->tenant_id,
            'plan_id' => $growth->id,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('payments', [
            'tenant_id' => $this->owner->tenant_id,
            'status' => 'succeeded',
        ]);
    }

    public function test_billing_page_shows_invoices_after_upgrade(): void
    {
        $growth = Plan::query()->where('slug', 'growth')->firstOrFail();

        Livewire::actingAs($this->owner, 'web')
            ->test('app.billing.index')
            ->call('upgrade', $growth->id);

        $invoice = Invoice::query()->where('tenant_id', $this->owner->tenant_id)->firstOrFail();

        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/billing')
            ->assertOk()
            ->assertSee($invoice->number, false);
    }

    public function test_tenant_can_cancel_subscription(): void
    {
        Livewire::actingAs($this->owner, 'web')
            ->test('app.billing.index')
            ->call('cancel')
            ->assertHasNoErrors();

        $this->assertSame(
            'cancelled',
            $this->owner->tenant->subscriptions()->latest('id')->first()?->status
        );
    }

    public function test_expired_trial_limits_the_workspace_until_payment(): void
    {
        $subscription = $this->owner->tenant->subscriptions()->firstOrFail();
        $subscription->forceFill([
            'status' => 'trialing',
            'trial_ends_at' => now()->subDay(),
        ])->save();

        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/dashboard')
            ->assertRedirect(route('app.billing', ['locale' => 'ar']))
            ->assertSessionHas('billing_notice');

        $this->assertSame('past_due', $subscription->fresh()->status);

        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/billing')
            ->assertOk()
            ->assertSee(__('billing.subscription_required', [], 'ar'), false);

        $starter = Plan::query()->where('slug', 'starter')->firstOrFail();

        Livewire::actingAs($this->owner, 'web')
            ->test('app.billing.index')
            ->set('billingCycle', 'monthly')
            ->call('upgrade', $starter->id)
            ->assertHasNoErrors();

        $this->assertSame('active', $subscription->fresh()->status);

        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/dashboard')
            ->assertOk();
    }

    public function test_payment_return_completes_pending_payment(): void
    {
        config(['billing.auto_complete' => false]);

        $growth = Plan::query()->where('slug', 'growth')->firstOrFail();

        Livewire::actingAs($this->owner, 'web')
            ->test('app.billing.index')
            ->call('upgrade', $growth->id);

        $payment = Payment::query()->where('tenant_id', $this->owner->tenant_id)->latest('id')->firstOrFail();

        $this->actingAs($this->owner, 'web')
            ->get(route('app.billing.payment.return', [
                'locale' => 'ar',
                'payment' => $payment->id,
                'reference' => $payment->transaction_reference,
            ]))
            ->assertRedirect(route('app.billing', ['locale' => 'ar']));

        $this->assertSame('succeeded', $payment->fresh()->status);
        $this->assertSame($growth->id, $this->owner->tenant->fresh()->activeSubscription?->plan_id);
    }
}
