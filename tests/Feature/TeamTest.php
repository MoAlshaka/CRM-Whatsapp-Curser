<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlatformAdminSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeamTest extends TestCase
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

    public function test_team_page_renders_for_owner(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/team')
            ->assertOk()
            ->assertSee(__('team.title', [], 'ar'), false);
    }

    public function test_owner_can_add_team_member(): void
    {
        Livewire::actingAs($this->owner, 'web')
            ->test('app.team.index')
            ->call('openCreateForm')
            ->set('formName', 'Sales Rep')
            ->set('formEmail', 'sales@demo.local')
            ->set('formPassword', 'password123')
            ->set('formRole', 'sales_agent')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'sales@demo.local',
            'tenant_id' => $this->owner->tenant_id,
            'is_tenant_owner' => false,
        ]);

        $member = User::query()->where('email', 'sales@demo.local')->firstOrFail();
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);
        $this->assertTrue($member->hasRole('sales_agent'));
    }

    public function test_duplicate_email_is_rejected(): void
    {
        Livewire::actingAs($this->owner, 'web')
            ->test('app.team.index')
            ->call('openCreateForm')
            ->set('formName', 'Duplicate')
            ->set('formEmail', 'owner@demo.local')
            ->set('formPassword', 'password123')
            ->set('formRole', 'admin')
            ->call('save')
            ->assertHasErrors(['formEmail']);
    }

    public function test_tenant_roles_exist_after_registration(): void
    {
        $tenant = Tenant::query()->where('slug', 'demo-company')->firstOrFail();

        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

        foreach (['owner', 'admin', 'sales_agent', 'viewer'] as $roleName) {
            $this->assertTrue(
                Role::query()->where('tenant_id', $tenant->id)->where('name', $roleName)->exists(),
                "Missing role: {$roleName}"
            );
        }
    }
}
