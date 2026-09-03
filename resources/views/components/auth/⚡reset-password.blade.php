<?php

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = request()->query('email', '');
    }

    public function resetPassword(): void
    {
        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            [
                'email' => $this->email,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
                'token' => $this->token,
            ],
            function ($user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            session()->flash('status', __('auth.password_reset_success'));
            $this->redirectRoute('login', ['locale' => app()->getLocale()], navigate: true);
            return;
        }

        $this->addError('email', __("auth.{$status}") ?: __('auth.reset_failed'));
    }
};
?>

<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-xl bg-primary/20 text-primary">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-text-primary">{{ __('auth.reset_password') }}</h1>
            <p class="mt-1 text-sm text-text-secondary">{{ __('auth.reset_password_subtitle') }}</p>
        </div>

        <div class="crm-card">
            <form wire:submit="resetPassword" class="space-y-5">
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

                <button type="submit" class="crm-btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="resetPassword">{{ __('auth.reset_password') }}</span>
                    <span wire:loading wire:target="resetPassword">{{ __('auth.resetting') }}</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-text-secondary">
                <a href="{{ route('login', ['locale' => app()->getLocale()]) }}" class="font-medium text-primary hover:text-primary-hover">{{ __('auth.back_to_login') }}</a>
            </p>
        </div>
    </div>
</div>
