<?php

namespace Tests\Feature;

use App\Models\PlatformUser;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlatformTenantTest extends TestCase
{
    use RefreshDatabase;

    private PlatformUser $admin;

    private Tenant $tenant;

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
        $this->tenant = Tenant::query()->where('slug', 'demo-company')->firstOrFail();
    }

    public function test_platform_tenants_page_renders(): void
    {
        $this->actingAs($this->admin, 'platform')
            ->get('/ar/platform/tenants')
            ->assertOk()
            ->assertSee(__('tenants.title', [], 'ar'), false)
            ->assertSee('Demo Company', false);
    }

    public function test_platform_admin_can_suspend_tenant(): void
    {
        Livewire::actingAs($this->admin, 'platform')
            ->test('platform.tenants.index')
            ->call('updateStatus', $this->tenant->id, 'suspended');

        $this->assertSame('suspended', $this->tenant->fresh()->status);
    }

    public function test_suspended_tenant_user_is_logged_out(): void
    {
        $this->tenant->forceFill(['status' => 'suspended'])->save();

        $owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();

        $this->actingAs($owner, 'web')
            ->get('/ar/app/dashboard')
            ->assertRedirect(route('login', ['locale' => 'ar']));
    }

    public function test_platform_tenant_detail_page_renders(): void
    {
        $this->actingAs($this->admin, 'platform')
            ->get("/ar/platform/tenants/{$this->tenant->id}")
            ->assertOk()
            ->assertSee('Demo Company', false)
            ->assertSee(__('tenants.usage', [], 'ar'), false)
            ->assertSee(__('tenants.edit_name', [], 'ar'), false);
    }

    public function test_platform_admin_can_rename_tenant_without_changing_slug(): void
    {
        Livewire::actingAs($this->admin, 'platform')
            ->test('platform.tenants.show', ['tenant' => $this->tenant])
            ->set('formName', 'شركة التجربة')
            ->call('saveName')
            ->assertHasNoErrors();

        $fresh = $this->tenant->fresh();

        $this->assertSame('شركة التجربة', $fresh->name);
        $this->assertSame('demo-company', $fresh->slug);
    }
}
