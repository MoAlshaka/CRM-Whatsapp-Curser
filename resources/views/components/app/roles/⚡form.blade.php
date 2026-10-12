<?php

use App\Actions\Roles\CreateTenantRoleAction;
use App\Actions\Roles\UpdateTenantRoleAction;
use App\Support\TenantRoleCatalog;
use App\Support\TenantRoles;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

new #[Layout('layouts.app')] class extends Component
{
    public ?int $roleId = null;

    public string $formName = '';

    /** @var array<int, string> */
    public array $formPermissions = [];

    public function mount(?int $role = null): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        if ($role) {
            abort_unless($user->can('roles.update') || $user->can('users.manage'), 403);
            app(PermissionRegistrar::class)->setPermissionsTeamId($user->tenant_id);
            $model = Role::query()->where('tenant_id', $user->tenant_id)->findOrFail($role);
            abort_unless(TenantRoles::canEdit($model), 403);
            $this->roleId = $model->id;
            $this->formName = $model->name;
            $this->formPermissions = $model->permissions->pluck('name')->all();
        } else {
            abort_unless($user->can('roles.create') || $user->can('users.manage'), 403);
        }
    }

    public function toggleGroup(string $group): void
    {
        $permissions = TenantRoleCatalog::permissionGroups()[$group] ?? [];
        $allSelected = collect($permissions)->every(fn (string $permission) => in_array($permission, $this->formPermissions, true));

        if ($allSelected) {
            $this->formPermissions = array_values(array_diff($this->formPermissions, $permissions));
        } else {
            $this->formPermissions = array_values(array_unique(array_merge($this->formPermissions, $permissions)));
        }
    }

    public function save(CreateTenantRoleAction $create, UpdateTenantRoleAction $update): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $this->validate([
            'formName' => ['required', 'string', 'max:255'],
            'formPermissions' => ['array'],
        ]);

        try {
            if ($this->roleId) {
                abort_unless($user->can('roles.update') || $user->can('users.manage'), 403);
                app(PermissionRegistrar::class)->setPermissionsTeamId($user->tenant_id);
                $role = Role::query()->where('tenant_id', $user->tenant_id)->findOrFail($this->roleId);
                $update->execute($role, [
                    'name' => $this->formName,
                    'permissions' => $this->formPermissions,
                ], $user);
            } else {
                abort_unless($user->can('roles.create') || $user->can('users.manage'), 403);
                $create->execute([
                    'name' => $this->formName,
                    'permissions' => $this->formPermissions,
                ], $user);
            }
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field === 'name' ? 'formName' : $field, $messages[0]);
            }

            return;
        }

        $this->dispatch('notify', type: 'success', message: __('roles.saved'));
        $this->redirectRoute('app.roles', ['locale' => app()->getLocale()], navigate: true);
    }

    public function with(): array
    {
        return [
            'permissionGroups' => TenantRoleCatalog::permissionGroups(),
        ];
    }
};
?>

<div>
    <div class="mb-6">
        <a href="{{ route('app.roles', ['locale' => app()->getLocale()]) }}" class="text-sm text-text-secondary hover:text-primary">{{ __('roles.back') }}</a>
        <h2 class="mt-2 text-xl font-semibold text-text-primary">{{ $roleId ? __('roles.edit') : __('roles.add') }}</h2>
        <p class="text-sm text-text-secondary">{{ __('roles.form_subtitle') }}</p>
    </div>

    <form wire:submit="save" class="space-y-6">
        <div class="crm-card">
            <label class="mb-2 block text-sm text-text-secondary">{{ __('roles.name') }}</label>
            <input wire:model="formName" type="text" class="crm-input max-w-lg">
            @error('formName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        @foreach ($permissionGroups as $group => $permissions)
            <div class="crm-card">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h3 class="font-semibold text-text-primary">{{ __('roles.groups.'.$group) }}</h3>
                    <button type="button" wire:click="toggleGroup('{{ $group }}')" class="text-sm text-primary hover:underline">
                        {{ __('roles.toggle_group') }}
                    </button>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($permissions as $permission)
                        <label class="flex items-center gap-2 rounded-lg border border-slate-700/40 px-3 py-2 text-sm text-text-secondary">
                            <input type="checkbox" wire:model="formPermissions" value="{{ $permission }}" class="rounded border-slate-600">
                            <span>{{ \App\Support\TenantRoles::permissionLabel($permission) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="flex justify-end gap-3">
            <a href="{{ route('app.roles', ['locale' => app()->getLocale()]) }}" class="crm-btn-secondary">{{ __('roles.cancel') }}</a>
            <button type="submit" class="crm-btn-primary !w-auto px-6">{{ __('roles.save') }}</button>
        </div>
    </form>
</div>
