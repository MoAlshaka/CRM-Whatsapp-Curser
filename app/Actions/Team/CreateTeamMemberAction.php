<?php

namespace App\Actions\Team;

use App\Models\User;
use App\Services\LimitEnforcerService;
use App\Support\TenantRoleCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

final class CreateTeamMemberAction
{
    public function __construct(
        private readonly LimitEnforcerService $limits,
    ) {}

    public function execute(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor) {
            $tenant = $actor->tenant;

            if (! $this->limits->allows($tenant, 'users')) {
                throw ValidationException::withMessages([
                    'email' => [__('billing.limit_reached', ['metric' => __('billing.metric_users')])],
                ]);
            }

            $roleName = $data['role'];

            app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

            $role = Role::query()
                ->where('tenant_id', $tenant->id)
                ->where('name', $roleName)
                ->where('name', '!=', TenantRoleCatalog::OWNER)
                ->first();

            if (! $role) {
                throw ValidationException::withMessages([
                    'role' => [__('team.invalid_role')],
                ]);
            }

            if (User::query()->where('tenant_id', $tenant->id)->where('email', $data['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => [__('team.duplicate_email')],
                ]);
            }

            $member = User::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_tenant_owner' => false,
            ]);

            if (app()->runningUnitTests()) {
                $member->forceFill(['email_verified_at' => now()])->save();
            }

            $member->assignRole($role);

            app(\App\Actions\Audit\LogActivityAction::class)->execute(
                'team.member_created',
                $member,
                ['role' => $roleName],
                $actor,
                $tenant->id,
            );

            return $member;
        });
    }
}
