<?php

namespace Tests\Feature;

use App\Models\PlatformUser;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            PlatformAdminSeeder::class,
            DemoTenantSeeder::class,
        ]);
    }

    public function test_tenant_user_can_access_app_dashboard(): void
    {
        $user = User::query()->where('email', 'owner@demo.local')->firstOrFail();

        $response = $this->actingAs($user, 'web')->get('/ar/app/dashboard');

        $response->assertOk();
        $response->assertSee('0.00 EGP', false);
    }

    public function test_platform_user_can_access_platform_dashboard(): void
    {
        $admin = PlatformUser::query()->where('email', 'admin@platform.local')->firstOrFail();

        $response = $this->actingAs($admin, 'platform')->get('/ar/platform/dashboard');

        $response->assertOk();
    }

    public function test_guest_is_redirected_from_app_dashboard(): void
    {
        $response = $this->get('/ar/app/dashboard');

        $response->assertRedirect(route('login', ['locale' => 'ar']));
    }

    public function test_tenant_user_cannot_access_platform_dashboard(): void
    {
        $user = User::query()->where('email', 'owner@demo.local')->firstOrFail();

        $response = $this->actingAs($user, 'web')->get('/ar/platform/dashboard');

        $response->assertRedirect(route('login', ['locale' => 'ar']));
    }

    public function test_platform_user_is_redirected_from_app_dashboard(): void
    {
        $admin = PlatformUser::query()->where('email', 'admin@platform.local')->firstOrFail();

        $response = $this->actingAs($admin, 'platform')->get('/ar/app/dashboard');

        $response->assertRedirect(route('platform.dashboard', ['locale' => 'ar']));
    }
}
