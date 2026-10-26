<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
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

        $throttleKey = 'login:'.strtolower($this->email).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', __('auth.throttle', ['seconds' => $seconds]));

            return;
        }

        $locale = request()->route('locale') ?? app()->getLocale();

        if (Auth::guard('web')->attempt(
            ['email' => $this->email, 'password' => $this->password],
            $this->remember
        )) {
            RateLimiter::clear($throttleKey);

            if (request()->hasSession()) {
                request()->session()->regenerate();
            }

            $this->redirectRoute(
                ($user = Auth::guard('web')->user()) && ! $user->hasVerifiedEmail()
                    ? 'verification.notice'
                    : (($user = Auth::guard('web')->user()) && $user->is_tenant_owner && $user->tenant?->needsOnboarding()
                        ? 'app.onboarding'
                        : 'app.dashboard'),
                ['locale' => $locale],
                navigate: true
            );

            return;
        }

        if (Auth::guard('platform')->attempt(
            ['email' => $this->email, 'password' => $this->password, 'is_active' => true],
            $this->remember
        )) {
            RateLimiter::clear($throttleKey);

            if (request()->hasSession()) {
                request()->session()->regenerate();
            }

            $this->redirectRoute('platform.dashboard', ['locale' => $locale], navigate: true);

            return;
        }

        RateLimiter::hit($throttleKey, 60);

        $this->addError('email', __('auth.failed'));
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
                        <a href="{{ route('password.request', ['locale' => app()->getLocale()]) }}" class="text-sm text-primary hover:text-primary-hover">{{ __('auth.forgot_password') }}</a>
                    </div>
                    <div class="relative" x-data="{ show: false }">
                        <input wire:model="password" id="password" :type="show ? 'text' : 'password'" class="crm-input pe-11" autocomplete="current-password">
                        <button type="button" class="absolute inset-y-0 end-0 flex items-center px-3 text-text-secondary hover:text-text-primary" @click="show = !show" :aria-label="show ? '{{ __('auth.hide_password') }}' : '{{ __('auth.show_password') }}'" :title="show ? '{{ __('auth.hide_password') }}' : '{{ __('auth.show_password') }}'">
                            <svg x-show="!show" class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                            <svg x-show="show" x-cloak class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" /></svg>
                        </button>
                    </div>
                    @error('password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-text-secondary">
                    <input wire:model="remember" type="checkbox" class="rounded border-slate-600 bg-input text-primary focus:ring-primary">
                    {{ __('auth.remember_me') }}
                </label>

                <button type="submit" class="crm-btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="login">{{ __('auth.login') }}</span>
                    <span wire:loading wire:target="login">{{ __('auth.logging_in') }}</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-text-secondary">
                {{ __('auth.no_account') }}
                <a href="{{ route('register', ['locale' => app()->getLocale()]) }}" class="font-medium text-primary hover:text-primary-hover">{{ __('auth.register_free') }}</a>
            </p>
        </div>
    </div>
</div>
