<?php

namespace Tests\Feature;

use App\Actions\Auth\RegisterTenantAction;
use App\Actions\Roles\CreateTenantRoleAction;
use App\Actions\Roles\DeleteTenantRoleAction;
use App\Actions\Roles\UpdateTenantRoleAction;
use App\Actions\Team\CreateTeamMemberAction;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TenantRoleTest extends TestCase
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

    public function test_roles_page_renders_for_owner(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/roles')
            ->assertOk()
            ->assertSee(__('roles.title', [], 'ar'), false);

        $this->assertTrue($this->owner->can('roles.view'));
        $this->assertTrue($this->owner->can('team.create'));
        $this->assertTrue($this->owner->can('orders.change_status'));
    }

    public function test_create_role_is_a_full_page_with_readable_permission_labels(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/roles/create')
            ->assertOk()
            ->assertSee(__('roles.form_subtitle', [], 'ar'), false)
            ->assertSee(__('roles.groups.team', [], 'ar'), false)
            ->assertSee(__('roles.groups.roles', [], 'ar'), false)
            ->assertSee('عرض الفريق', false)
            ->assertSee('إنشاء دور', false)
            ->assertDontSee('roles.permissions.contacts.view', false);
    }

    public function test_owner_can_create_custom_role(): void
    {
        $this->actingAs($this->owner, 'web');

        Livewire::test('app.roles.form')
            ->set('formName', 'مشرف مبيعات')
            ->set('formPermissions', ['contacts.view', 'leads.view'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('roles', [
            'tenant_id' => $this->owner->tenant_id,
            'name' => 'مشرف مبيعات',
            'is_system' => 0,
        ]);
    }

    public function test_other_tenant_cannot_see_custom_role(): void
    {
        $this->actingAs($this->owner, 'web');

        app(CreateTenantRoleAction::class)->execute([
            'name' => 'Hidden Role',
            'permissions' => ['contacts.view'],
        ], $this->owner);

        $otherOwner = app(RegisterTenantAction::class)->execute([
            'company_name' => 'Other Co',
            'name' => 'Other Owner',
            'email' => 'owner@other.test',
            'password' => 'password123',
        ]);

        $this->actingAs($otherOwner, 'web');

        Livewire::test('app.roles.index')
            ->assertDontSee('Hidden Role');

        $this->assertFalse(
            Role::query()->where('tenant_id', $otherOwner->tenant_id)->where('name', 'Hidden Role')->exists()
        );
    }

    public function test_two_tenants_can_use_the_same_role_name(): void
    {
        $this->actingAs($this->owner, 'web');

        app(CreateTenantRoleAction::class)->execute([
            'name' => 'مشرف مبيعات',
            'permissions' => ['contacts.view'],
        ], $this->owner);

        $otherOwner = app(RegisterTenantAction::class)->execute([
            'company_name' => 'Second Co',
            'name' => 'Second Owner',
            'email' => 'owner@second.test',
            'password' => 'password123',
        ]);

        app(CreateTenantRoleAction::class)->execute([
            'name' => 'مشرف مبيعات',
            'permissions' => ['leads.view'],
        ], $otherOwner);

        $this->assertSame(
            2,
            Role::query()->where('name', 'مشرف مبيعات')->count()
        );
        $this->assertTrue(
            Role::query()->where('tenant_id', $this->owner->tenant_id)->where('name', 'مشرف مبيعات')->exists()
        );
        $this->assertTrue(
            Role::query()->where('tenant_id', $otherOwner->tenant_id)->where('name', 'مشرف مبيعات')->exists()
        );
    }

    public function test_roles_index_locks_owner_and_hides_retired_system_roles(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get('/ar/app/roles')
            ->assertOk()
            ->assertSee(__('roles.owner_has_all', [], 'ar'), false);

        app(PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);

        $this->assertSame(
            ['owner'],
            Role::query()->where('tenant_id', $this->owner->tenant_id)->orderBy('name')->pluck('name')->all()
        );
    }

    public function test_cannot_update_owner_role(): void
    {
        $this->actingAs($this->owner, 'web');
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);

        $ownerRole = Role::query()
            ->where('tenant_id', $this->owner->tenant_id)
            ->where('name', 'owner')
            ->firstOrFail();

        try {
            app(UpdateTenantRoleAction::class)->execute($ownerRole, [
                'permissions' => ['contacts.view'],
            ], $this->owner);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('name', $exception->errors());
        }
    }

    public function test_cannot_delete_owner_role(): void
    {
        $this->actingAs($this->owner, 'web');
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);

        $ownerRole = Role::query()
            ->where('tenant_id', $this->owner->tenant_id)
            ->where('name', 'owner')
            ->firstOrFail();

        try {
            app(DeleteTenantRoleAction::class)->execute($ownerRole, $this->owner);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('role', $exception->errors());
        }

        $this->assertDatabaseHas('roles', [
            'id' => $ownerRole->id,
            'name' => 'owner',
        ]);
    }

    public function test_cannot_delete_role_with_members(): void
    {
        $this->actingAs($this->owner, 'web');

        app(CreateTenantRoleAction::class)->execute([
            'name' => 'Custom Agent',
            'permissions' => ['contacts.view'],
        ], $this->owner);

        app(CreateTeamMemberAction::class)->execute([
            'name' => 'Agent',
            'email' => 'custom-agent@demo.local',
            'password' => 'password123',
            'role' => 'Custom Agent',
        ], $this->owner);

        app(PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);
        $role = Role::query()
            ->where('tenant_id', $this->owner->tenant_id)
            ->where('name', 'Custom Agent')
            ->firstOrFail();

        try {
            app(DeleteTenantRoleAction::class)->execute($role, $this->owner);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('role', $exception->errors());
        }
    }

    public function test_can_assign_custom_role_when_adding_member(): void
    {
        $this->actingAs($this->owner, 'web');

        app(CreateTenantRoleAction::class)->execute([
            'name' => 'Floor Supervisor',
            'permissions' => ['orders.view', 'orders.create'],
        ], $this->owner);

        Livewire::test('app.team.index')
            ->call('openCreateForm')
            ->set('formName', 'Supervisor')
            ->set('formEmail', 'floor@demo.local')
            ->set('formPassword', 'password123')
            ->set('formRole', 'Floor Supervisor')
            ->call('save')
            ->assertHasNoErrors();

        $member = User::query()->where('email', 'floor@demo.local')->firstOrFail();
        app(PermissionRegistrar::class)->setPermissionsTeamId($this->owner->tenant_id);
        $this->assertTrue($member->hasRole('Floor Supervisor'));
    }
}
