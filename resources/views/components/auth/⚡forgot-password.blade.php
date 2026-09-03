<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';
    public ?string $status = null;

    public function sendResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink(['email' => $this->email]);

        if ($status === Password::RESET_LINK_SENT) {
            $this->status = __('auth.reset_link_sent');
            $this->reset('email');
        } else {
            $this->addError('email', __('auth.reset_link_failed'));
        }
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
            <h1 class="text-2xl font-bold text-text-primary">{{ __('auth.forgot_password') }}</h1>
            <p class="mt-1 text-sm text-text-secondary">{{ __('auth.forgot_password_subtitle') }}</p>
        </div>

        <div class="crm-card">
            @if ($status)
                <div class="mb-4 rounded-lg bg-green-500/10 p-3 text-sm text-green-400">{{ $status }}</div>
            @endif

            <form wire:submit="sendResetLink" class="space-y-5">
                <div>
                    <label for="email" class="mb-2 block text-sm text-text-secondary">{{ __('auth.email') }}</label>
                    <input wire:model="email" id="email" type="email" class="crm-input" placeholder="example@company.com" autocomplete="email">
                    @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="crm-btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="sendResetLink">{{ __('auth.send_reset_link') }}</span>
                    <span wire:loading wire:target="sendResetLink">{{ __('auth.sending') }}</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-text-secondary">
                <a href="{{ route('login', ['locale' => app()->getLocale()]) }}" class="font-medium text-primary hover:text-primary-hover">{{ __('auth.back_to_login') }}</a>
            </p>
        </div>
    </div>
</div>
