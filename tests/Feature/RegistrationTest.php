<?php

namespace Tests\Feature;

use App\Actions\Auth\RegisterTenantAction;
use App\Models\Tenant;
use App\Models\TenantSetting;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationTest extends TestCase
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

    public function test_register_page_renders(): void
    {
        $response = $this->get('/ar/register');

        $response->assertOk();
        $response->assertSee(__('auth.register_free', [], 'ar'), false);
    }

    public function test_registration_creates_tenant_with_default_settings(): void
    {
        $this->get('/ar/register');

        Livewire::test('auth.register')
            ->set('company_name', 'Acme Trading')
            ->set('name', 'Ahmed Ali')
            ->set('email', 'ahmed@acme.test')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertRedirect(route('app.onboarding', ['locale' => 'ar']));

        $tenant = Tenant::query()->where('name', 'Acme Trading')->firstOrFail();

        $this->assertDatabaseHas('users', [
            'email' => 'ahmed@acme.test',
            'tenant_id' => $tenant->id,
            'is_tenant_owner' => true,
        ]);

        $settings = TenantSetting::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame('EGP', $settings->currency);
        $this->assertSame('Africa/Cairo', $settings->timezone);
        $this->assertTrue($settings->tax_enabled);
        $this->assertEquals(14.00, (float) $settings->tax_rate);

        $this->assertDatabaseHas('subscriptions', [
            'tenant_id' => $tenant->id,
            'status' => 'trialing',
        ]);
    }

    public function test_register_action_assigns_owner_role_with_permissions(): void
    {
        $user = app(RegisterTenantAction::class)->execute([
            'company_name' => 'Role Test Co',
            'name' => 'Owner User',
            'email' => 'owner@roletest.test',
            'password' => 'password123',
        ]);

        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($user->tenant_id);

        $this->assertTrue($user->hasRole(RolesAndPermissionsSeeder::ROLE_OWNER));
        $this->assertTrue($user->can('settings.manage'));
    }
}
