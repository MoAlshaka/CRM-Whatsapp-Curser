<?php

namespace Tests\Feature;

use App\Actions\Auth\RegisterTenantAction;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
        ]);
    }

    public function test_new_owner_is_redirected_to_onboarding(): void
    {
        $user = app(RegisterTenantAction::class)->execute([
            'company_name' => 'New Co',
            'name' => 'Owner',
            'email' => 'owner@newco.test',
            'password' => 'password123',
        ]);

        $this->actingAs($user, 'web')
            ->get('/ar/app/dashboard')
            ->assertRedirect(route('app.onboarding', ['locale' => 'ar']));
    }

    public function test_owner_can_complete_onboarding_wizard(): void
    {
        $user = app(RegisterTenantAction::class)->execute([
            'company_name' => 'Wizard Co',
            'name' => 'Owner',
            'email' => 'owner@wizard.test',
            'password' => 'password123',
        ]);

        $this->actingAs($user, 'web');

        Livewire::test('app.onboarding.wizard')
            ->set('companyDisplayName', 'Wizard Trading')
            ->call('saveCompany')
            ->assertSet('step', 2)
            ->call('skipTo', 4)
            ->call('finish')
            ->assertRedirect(route('app.dashboard', ['locale' => 'ar']));

        $this->assertNotNull($user->tenant->fresh()->onboarding_completed_at);
        $this->assertSame('Wizard Trading', $user->tenant->settings()->first()->company_display_name);
    }

    public function test_demo_owner_skips_onboarding(): void
    {
        $this->seed(DemoTenantSeeder::class);

        $owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();

        $this->actingAs($owner, 'web')
            ->get('/ar/app/dashboard')
            ->assertOk();
    }
}
