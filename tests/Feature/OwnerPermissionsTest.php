<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OwnerPermissionsTest extends TestCase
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

    public function test_owner_can_access_contacts_leads_and_products(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/contacts')
            ->assertOk();

        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/leads')
            ->assertOk();

        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/products')
            ->assertOk();
    }

    public function test_owner_without_role_but_is_tenant_owner_can_access_contacts(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);
        $this->owner->syncRoles([]);

        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/contacts')
            ->assertOk();
    }

    public function test_demo_tenant_seeder_repairs_existing_owner(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);
        $this->owner->syncRoles([]);

        $this->seed(DemoTenantSeeder::class);

        $this->owner->refresh();
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);

        $this->assertTrue($this->owner->hasRole(RolesAndPermissionsSeeder::ROLE_OWNER));
    }

    public function test_owner_has_every_permission(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);

        foreach (RolesAndPermissionsSeeder::PERMISSIONS as $permission) {
            $this->assertTrue($this->owner->can($permission), $permission);
        }
    }
}
