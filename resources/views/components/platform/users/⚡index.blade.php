<?php

use App\Models\PlatformUser;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.platform')] class extends Component
{
    use WithPagination;

    public bool $showForm = false;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public function openForm(): void
    {
        $this->resetValidation();
        $this->reset(['name', 'email', 'password']);
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:platform_users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        PlatformUser::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->showForm = false;
        $this->dispatch('notify', type: 'success', message: __('platform.user_created'));
    }

    public function toggleActive(int $userId): void
    {
        $user = PlatformUser::query()->findOrFail($userId);

        if ($user->id === auth('platform')->id()) {
            $this->dispatch('notify', type: 'error', message: __('platform.cannot_deactivate_self'));

            return;
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();
        $this->dispatch('notify', type: 'success', message: __('platform.user_updated'));
    }

    public function with(): array
    {
        $users = PlatformUser::query()->latest()->paginate(20);

        return compact('users');
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ __('platform.platform_users') }}</h2>
            <p class="text-sm text-text-secondary">{{ __('platform.platform_users_subtitle') }}</p>
        </div>
        <button type="button" wire:click="openForm" class="crm-btn-primary">{{ __('platform.add_user') }}</button>
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('platform.name') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.email') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.status') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('platform.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr class="border-b border-slate-700/30" wire:key="pu-{{ $user->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">{{ $user->name }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            <span @class([
                                'rounded-full px-2 py-0.5 text-xs',
                                'bg-emerald-500/20 text-emerald-300' => $user->is_active,
                                'bg-red-500/20 text-red-300' => ! $user->is_active,
                            ])>
                                {{ $user->is_active ? __('platform.active') : __('platform.inactive') }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <button type="button" wire:click="toggleActive({{ $user->id }})" @class(['inline-flex rounded-md p-1.5', 'text-red-400 hover:text-red-300' => $user->is_active, 'text-primary hover:text-primary-hover' => ! $user->is_active]) title="{{ $user->is_active ? __('platform.deactivate') : __('platform.activate') }}" aria-label="{{ $user->is_active ? __('platform.deactivate') : __('platform.activate') }}">
                                <x-ui.action-icon :name="$user->is_active ? 'suspend' : 'activate'" />
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-text-secondary">{{ __('platform.no_users') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>

    @if ($showForm)
        <x-ui.modal title="{{ __('platform.add_user') }}" on-close="closeForm">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <label class="mb-2 block text-sm text-text-secondary">{{ __('platform.name') }}</label>
                    <input wire:model="name" type="text" class="crm-input">
                    @error('name') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm text-text-secondary">{{ __('platform.email') }}</label>
                    <input wire:model="email" type="email" class="crm-input">
                    @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm text-text-secondary">{{ __('platform.password') }}</label>
                    <input wire:model="password" type="password" class="crm-input">
                    @error('password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeForm" class="crm-btn-secondary">{{ __('app.close') }}</button>
                    <button type="submit" class="crm-btn-primary">{{ __('platform.save') }}</button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</div>
