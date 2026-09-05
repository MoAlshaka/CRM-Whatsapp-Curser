<?php

use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public function resend(): void
    {
        $user = auth('web')->user();

        if (! $user) {
            $this->redirectRoute('login', ['locale' => app()->getLocale()], navigate: true);

            return;
        }

        if ($user->hasVerifiedEmail()) {
            $this->redirectRoute('app.dashboard', ['locale' => app()->getLocale()], navigate: true);

            return;
        }

        $user->sendEmailVerificationNotification();

        $this->dispatch('notify', type: 'success', message: __('auth.verification_link_sent'));
    }
};
?>

<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <h1 class="text-2xl font-bold text-text-primary">{{ __('auth.verify_email') }}</h1>
            <p class="mt-2 text-sm text-text-secondary">{{ __('auth.verify_email_subtitle') }}</p>
        </div>

        <div class="crm-card space-y-4 text-center">
            <p class="text-sm text-text-secondary">{{ __('auth.verify_email_body') }}</p>

            <button type="button" wire:click="resend" class="crm-btn-primary w-full">
                {{ __('auth.resend_verification') }}
            </button>

            <form method="POST" action="{{ route('logout', ['locale' => app()->getLocale()]) }}">
                @csrf
                <button type="submit" class="text-sm text-text-muted hover:text-text-primary">
                    {{ __('auth.logout') }}
                </button>
            </form>
        </div>
    </div>
</div>
