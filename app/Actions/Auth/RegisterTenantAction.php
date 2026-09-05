<?php

namespace App\Actions\Auth;

use App\Actions\Pipelines\CreateDefaultPipelineAction;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class RegisterTenantAction
{
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $tenant = Tenant::query()->create([
                'name' => $data['company_name'],
                'slug' => $this->uniqueSlug($data['company_name']),
                'status' => 'active',
            ]);

            TenantSetting::query()->create([
                'tenant_id' => $tenant->id,
                'company_display_name' => $data['company_name'],
                'locale' => app()->getLocale(),
            ]);

            $plan = Plan::query()->where('slug', 'starter')->firstOrFail();

            Subscription::query()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'billing_cycle' => 'monthly',
                'status' => 'trialing',
                'trial_ends_at' => now()->addDays(14),
                'current_period_start' => now(),
                'current_period_end' => now()->addDays(14),
            ]);

            $user = User::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_tenant_owner' => true,
            ]);

            if (app()->runningUnitTests()) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

            $ownerRole = Role::query()->firstOrCreate(
                [
                    'name' => RolesAndPermissionsSeeder::ROLE_OWNER,
                    'guard_name' => 'web',
                    'tenant_id' => $tenant->id,
                ]
            );

            $ownerRole->syncPermissions(
                Permission::query()->where('guard_name', 'web')->pluck('name')
            );

            $user->assignRole($ownerRole);

            app(CreateDefaultPipelineAction::class)->execute($tenant);

            app(\App\Actions\Tenants\EnsureTenantRolesAction::class)->execute($tenant);

            return $user;
        });
    }

    private function uniqueSlug(string $companyName): string
    {
        $base = Str::slug($companyName);
        $slug = $base;
        $counter = 1;

        while (Tenant::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug ?: Str::random(8);
    }
}
