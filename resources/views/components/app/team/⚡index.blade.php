<?php

use App\Actions\Team\CreateTeamMemberAction;
use App\Models\User;
use App\Support\TenantRoleCatalog;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests;

    public bool $showForm = false;

    public string $formName = '';

    public string $formEmail = '';

    public string $formPassword = '';

    public string $formRole = 'sales_agent';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
    }

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function save(CreateTeamMemberAction $action): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);

        $validated = $this->validate([
            'formName' => ['required', 'string', 'max:255'],
            'formEmail' => ['required', 'email', 'max:255'],
            'formPassword' => ['required', 'string', 'min:8'],
            'formRole' => ['required', Rule::in(TenantRoleCatalog::assignableRoles())],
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

    private function resetForm(): void
    {
        $this->formName = '';
        $this->formEmail = '';
        $this->formPassword = '';
        $this->formRole = 'sales_agent';
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'members' => User::query()->with('roles')->orderBy('name')->get(),
            'roles' => TenantRoleCatalog::assignableRoles(),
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
        <button type="button" wire:click="openCreateForm" class="crm-btn-primary !w-auto px-5 py-2.5">{{ __('team.add') }}</button>
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('team.name') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('team.email') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('team.role') }}</th>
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
                                {{ __('team.roles.'.$member->roles->first()->name, [], app()->getLocale()) !== 'team.roles.'.$member->roles->first()->name ? __('team.roles.'.$member->roles->first()->name) : $member->roles->first()->name }}
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-8 text-center text-text-secondary">{{ __('team.no_members') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="crm-card w-full max-w-lg">
                <h3 class="mb-4 text-lg font-semibold">{{ __('team.add') }}</h3>
                <form wire:submit="save" class="space-y-4">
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
                        <select wire:model="formRole" class="crm-input">
                            @foreach ($roles as $role)
                                <option value="{{ $role }}">{{ __('team.roles.'.$role) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" wire:click="$set('showForm', false)" class="px-4 py-2 text-text-secondary">{{ __('team.cancel') }}</button>
                        <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('team.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
