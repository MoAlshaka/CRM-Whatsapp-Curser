<?php

use App\Actions\Roles\DeleteTenantRoleAction;
use App\Support\TenantRoles;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

new #[Layout('layouts.app')] class extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('roles.view') || auth()->user()?->can('users.manage'), 403);
    }

    public function deleteRole(int $roleId, DeleteTenantRoleAction $action): void
    {
        abort_unless(auth()->user()?->can('roles.delete') || auth()->user()?->can('users.manage'), 403);

        app(PermissionRegistrar::class)->setPermissionsTeamId(auth()->user()->tenant_id);

        $role = Role::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->findOrFail($roleId);

        try {
            $action->execute($role, auth()->user());
        } catch (ValidationException $exception) {
            $this->dispatch('notify', type: 'error', message: collect($exception->errors())->flatten()->first() ?: __('roles.system_locked'));

            return;
        }

        $this->dispatch('notify', type: 'success', message: __('roles.deleted'));
    }

    public function with(): array
    {
        return [
            'roles' => TenantRoles::forTenant((int) auth()->user()->tenant_id),
        ];
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ __('roles.title') }}</h2>
            <p class="text-sm text-text-secondary">{{ __('roles.subtitle') }}</p>
        </div>
        @canany(['roles.create', 'users.manage'])
            <a href="{{ route('app.roles.create', ['locale' => app()->getLocale()]) }}" class="crm-btn-primary !w-auto px-5 py-2.5">{{ __('roles.add') }}</a>
        @endcanany
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('roles.name') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('roles.type') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('roles.permissions_count') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('roles.members_count') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('roles.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($roles as $role)
                    <tr class="border-b border-slate-700/30" wire:key="role-{{ $role->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">{{ \App\Support\TenantRoles::label($role) }}</td>
                        <td class="px-4 py-3 text-text-secondary">
                            {{ \App\Support\TenantRoles::isOwnerRole($role) ? __('roles.owner_type') : __('roles.custom') }}
                        </td>
                        <td class="px-4 py-3 text-text-secondary">{{ $role->permissions->count() }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $role->users_count }}</td>
                        <td class="px-4 py-3">
                            @if (\App\Support\TenantRoles::isOwnerRole($role))
                                <span class="text-text-muted">{{ __('roles.owner_has_all') }}</span>
                            @else
                                <div class="flex gap-1">
                                    @canany(['roles.update', 'users.manage'])
                                        <a href="{{ route('app.roles.edit', ['locale' => app()->getLocale(), 'role' => $role->id]) }}" class="inline-flex rounded-md p-1.5 text-primary hover:text-primary-hover" title="{{ __('roles.edit') }}" aria-label="{{ __('roles.edit') }}">
                                            <x-ui.action-icon name="edit" />
                                        </a>
                                    @endcanany
                                    @if (\App\Support\TenantRoles::canDelete($role))
                                        @canany(['roles.delete', 'users.manage'])
                                            <button type="button" wire:click="deleteRole({{ $role->id }})" wire:confirm="{{ __('roles.confirm_delete') }}" class="inline-flex rounded-md p-1.5 text-red-400 hover:text-red-300" title="{{ __('roles.delete') }}" aria-label="{{ __('roles.delete') }}">
                                                <x-ui.action-icon name="delete" />
                                            </button>
                                        @endcanany
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-text-secondary">{{ __('roles.none') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
