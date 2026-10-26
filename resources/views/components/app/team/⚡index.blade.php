<?php

use App\Actions\Team\CreateTeamMemberAction;
use App\Actions\Team\DeleteTeamMemberAction;
use App\Actions\Team\UpdateOwnProfileAction;
use App\Models\User;
use App\Support\TenantRoles;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests;

    public bool $showForm = false;

    public bool $showEditForm = false;

    public string $formName = '';

    public string $formEmail = '';

    public string $formPassword = '';

    public string $formRole = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('team.view') || auth()->user()?->can('users.manage'), 403);
    }

    public function openCreateForm(): void
    {
        abort_unless(auth()->user()?->can('team.create') || auth()->user()?->can('users.manage'), 403);
        $this->resetForm();
        $this->formRole = (string) (TenantRoles::assignableForTenant((int) auth()->user()->tenant_id)->first()?->name ?? '');
        $this->showForm = true;
    }

    public function openEditSelf(): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $this->formName = $user->name;
        $this->formEmail = $user->email;
        $this->formPassword = '';
        $this->showEditForm = true;
        $this->resetValidation();
    }

    public function saveProfile(UpdateOwnProfileAction $action): void
    {
        $user = auth()->user();
        abort_unless($user, 403);

        $validated = $this->validate([
            'formName' => ['required', 'string', 'max:255'],
            'formEmail' => ['required', 'email', 'max:255'],
            'formPassword' => ['nullable', 'string', 'min:8'],
        ]);

        try {
            $action->execute($user, [
                'name' => $validated['formName'],
                'email' => $validated['formEmail'],
                'password' => $validated['formPassword'] ?? '',
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field === 'email' ? 'formEmail' : 'formName', $messages[0]);
            }

            return;
        }

        $this->showEditForm = false;
        $this->dispatch('notify', type: 'success', message: __('team.profile_saved'));
    }

    public function save(CreateTeamMemberAction $action): void
    {
        abort_unless(auth()->user()?->can('team.create') || auth()->user()?->can('users.manage'), 403);

        $roleNames = TenantRoles::assignableForTenant((int) auth()->user()->tenant_id)->pluck('name')->all();

        $validated = $this->validate([
            'formName' => ['required', 'string', 'max:255'],
            'formEmail' => ['required', 'email', 'max:255'],
            'formPassword' => ['required', 'string', 'min:8'],
            'formRole' => ['required', 'string', Rule::in($roleNames)],
        ]);

        try {
            $action->execute([
                'name' => $validated['formName'],
                'email' => $validated['formEmail'],
                'password' => $validated['formPassword'],
                'role' => $validated['formRole'],
            ], auth()->user());
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $livewireField = match ($field) {
                    'email' => 'formEmail',
                    'role' => 'formRole',
                    default => 'formName',
                };
                $this->addError($livewireField, $messages[0]);
            }

            return;
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('notify', type: 'success', message: __('team.created'));
    }

    public function deleteMember(int $memberId, DeleteTeamMemberAction $action): void
    {
        abort_unless(auth()->user()?->can('users.manage') || auth()->user()?->is_tenant_owner, 403);

        $member = User::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->findOrFail($memberId);

        try {
            $action->execute($member, auth()->user());
        } catch (ValidationException $exception) {
            $this->dispatch('notify', type: 'error', message: collect($exception->errors())->flatten()->first() ?: __('team.cannot_delete_owner'));

            return;
        }

        $this->dispatch('notify', type: 'success', message: __('team.deleted'));
    }

    private function resetForm(): void
    {
        $this->formName = '';
        $this->formEmail = '';
        $this->formPassword = '';
        $this->formRole = '';
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'members' => User::query()->forCurrentTenant()->with('roles')->orderBy('name')->get(),
            'roles' => TenantRoles::assignableForTenant((int) auth()->user()->tenant_id),
        ];
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ __('team.title') }}</h2>
            <p class="text-sm text-text-secondary">{{ __('team.subtitle') }}</p>
        </div>
        @canany(['team.create', 'users.manage'])
            <button type="button" wire:click="openCreateForm" class="crm-btn-primary !w-auto px-5 py-2.5">{{ __('team.add') }}</button>
        @endcanany
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('team.name') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('team.email') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('team.role') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('team.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($members as $member)
                    <tr class="border-b border-slate-700/30" wire:key="member-{{ $member->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">
                            {{ $member->name }}
                            @if ($member->is_tenant_owner)
                                <span class="ms-1 text-xs text-primary">({{ __('team.owner') }})</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-text-secondary">{{ $member->email }}</td>
                        <td class="px-4 py-3">
                            @if ($member->roles->isNotEmpty())
                                {{ \App\Support\TenantRoles::label($member->roles->first()) }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex gap-1">
                                @if (auth()->id() === $member->id)
                                    <button type="button" wire:click="openEditSelf" class="inline-flex rounded-md p-1.5 text-primary hover:text-primary-hover" title="{{ __('team.edit') }}" aria-label="{{ __('team.edit') }}">
                                        <x-ui.action-icon name="edit" />
                                    </button>
                                @endif
                                @if (! $member->is_tenant_owner && (auth()->user()?->is_tenant_owner || auth()->user()?->can('users.manage')))
                                    <button type="button" wire:click="deleteMember({{ $member->id }})" wire:confirm="{{ __('team.confirm_delete') }}" class="inline-flex rounded-md p-1.5 text-red-400 hover:text-red-300" title="{{ __('team.delete') }}" aria-label="{{ __('team.delete') }}">
                                        <x-ui.action-icon name="delete" />
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-text-secondary">{{ __('team.no_members') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showForm)
        <x-ui.modal :title="__('team.add')">
            <form wire:submit="save" class="space-y-4">
                    @if ($roles->isEmpty())
                        <p class="text-sm text-text-secondary">{{ __('team.create_role_first') }}</p>
                        <a href="{{ route('app.roles.create', ['locale' => app()->getLocale()]) }}" class="text-sm text-primary hover:underline">{{ __('roles.add') }}</a>
                    @else
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('team.name') }}</label>
                        <input wire:model="formName" type="text" class="crm-input">
                        @error('formName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('team.email') }}</label>
                        <input wire:model="formEmail" type="email" class="crm-input">
                        @error('formEmail') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('team.password') }}</label>
                        <input wire:model="formPassword" type="password" class="crm-input">
                        @error('formPassword') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('team.role') }}</label>
                        <x-ui.select-menu>
<select wire:model="formRole" class="crm-input">
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}">{{ \App\Support\TenantRoles::label($role) }}</option>
                            @endforeach
                        </select>
</x-ui.select-menu>
                    </div>
                    @endif
                    <div class="flex justify-end gap-3">
                        <button type="button" wire:click="$set('showForm', false)" class="crm-btn-secondary">{{ __('team.cancel') }}</button>
                        @if ($roles->isNotEmpty())
                            <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('team.save') }}</button>
                        @endif
                    </div>
                </form>
        </x-ui.modal>
    @endif

    @if ($showEditForm)
        <x-ui.modal :title="__('team.edit_profile')">
            <form wire:submit="saveProfile" class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm text-text-secondary">{{ __('team.name') }}</label>
                    <input wire:model="formName" type="text" class="crm-input">
                    @error('formName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm text-text-secondary">{{ __('team.email') }}</label>
                    <input wire:model="formEmail" type="email" class="crm-input">
                    @error('formEmail') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm text-text-secondary">{{ __('team.password_optional') }}</label>
                    <input wire:model="formPassword" type="password" class="crm-input">
                    @error('formPassword') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="$set('showEditForm', false)" class="crm-btn-secondary">{{ __('team.cancel') }}</button>
                    <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('team.save') }}</button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</div>
