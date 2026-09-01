<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Sprint 1: real authentication + redirect logic
        $this->dispatch('notify', type: 'info', message: __('auth.login_coming_soon'));
    }
};
?>

<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-primary/20 text-primary">
                <svg class="h-7 w-7" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.884 9.884"/></svg>
            </div>
            <h1 class="text-2xl font-bold text-text-primary">{{ config('app.name') }}</h1>
            <p class="mt-1 text-sm text-text-secondary">{{ __('app.tagline') }}</p>
        </div>

        <div class="crm-card">
            <h2 class="mb-6 text-lg font-semibold text-text-primary">{{ __('auth.welcome_back') }}</h2>

            <form wire:submit="login" class="space-y-5">
                <div>
                    <label for="email" class="mb-2 block text-sm text-text-secondary">{{ __('auth.email') }}</label>
                    <input wire:model="email" id="email" type="email" class="crm-input" placeholder="example@company.com" autocomplete="email">
                    @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label for="password" class="text-sm text-text-secondary">{{ __('auth.password') }}</label>
                        <a href="#" class="text-sm text-primary hover:text-primary-hover">{{ __('auth.forgot_password') }}</a>
                    </div>
                    <input wire:model="password" id="password" type="password" class="crm-input" autocomplete="current-password">
                    @error('password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-text-secondary">
                    <input wire:model="remember" type="checkbox" class="rounded border-slate-600 bg-input text-primary focus:ring-primary">
                    {{ __('auth.remember_me') }}
                </label>

                <button type="submit" class="crm-btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="login">{{ __('auth.login') }}</span>
                    <span wire:loading wire:target="login">{{ __('auth.logging_in') }}</span>
                    <svg wire:loading.remove wire:target="login" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-text-secondary">
                {{ __('auth.no_account') }}
                <a href="#" class="font-medium text-primary hover:text-primary-hover">{{ __('auth.register_free') }}</a>
            </p>
        </div>
    </div>
</div>
