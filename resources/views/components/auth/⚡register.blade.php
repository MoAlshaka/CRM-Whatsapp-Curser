<?php

use App\Actions\Auth\RegisterTenantAction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $company_name = '';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register(): void
    {
        $validated = $this->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = app(RegisterTenantAction::class)->execute($validated);

        Auth::guard('web')->login($user);

        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        $locale = request()->route('locale') ?? app()->getLocale();

        $this->dispatch('notify', type: 'success', message: __('auth.registered'));

        $this->redirectRoute(
            $user->hasVerifiedEmail() ? 'app.onboarding' : 'verification.notice',
            ['locale' => $locale],
            navigate: true
        );
    }
};
?>

<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <h1 class="text-2xl font-bold text-text-primary">{{ __('auth.register_free') }}</h1>
            <p class="mt-1 text-sm text-text-secondary">{{ __('auth.register_subtitle') }}</p>
        </div>

        <div class="crm-card">
            <form wire:submit="register" class="space-y-5">
                <div>
                    <label for="company_name" class="mb-2 block text-sm text-text-secondary">{{ __('auth.company_name') }}</label>
                    <input wire:model="company_name" id="company_name" type="text" class="crm-input" autocomplete="organization">
                    @error('company_name') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="name" class="mb-2 block text-sm text-text-secondary">{{ __('auth.full_name') }}</label>
                    <input wire:model="name" id="name" type="text" class="crm-input" autocomplete="name">
                    @error('name') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="mb-2 block text-sm text-text-secondary">{{ __('auth.email') }}</label>
                    <input wire:model="email" id="email" type="email" class="crm-input" autocomplete="email">
                    @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm text-text-secondary">{{ __('auth.password') }}</label>
                    <input wire:model="password" id="password" type="password" class="crm-input" autocomplete="new-password">
                    @error('password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm text-text-secondary">{{ __('auth.password_confirmation') }}</label>
                    <input wire:model="password_confirmation" id="password_confirmation" type="password" class="crm-input" autocomplete="new-password">
                </div>

                <button type="submit" class="crm-btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="register">{{ __('auth.create_account') }}</span>
                    <span wire:loading wire:target="register">{{ __('auth.creating_account') }}</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-text-secondary">
                {{ __('auth.have_account') }}
                <a href="{{ route('login', ['locale' => app()->getLocale()]) }}" class="font-medium text-primary hover:text-primary-hover">{{ __('auth.login') }}</a>
            </p>
        </div>
    </div>
</div>
