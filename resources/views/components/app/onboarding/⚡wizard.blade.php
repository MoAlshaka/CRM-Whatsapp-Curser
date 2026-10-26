<?php

use App\Actions\Onboarding\CompleteOnboardingAction;
use App\Actions\Products\CreateProductAction;
use App\Actions\Roles\CreateTenantRoleAction;
use App\Actions\Team\CreateTeamMemberAction;
use App\Actions\WhatsApp\CreateWhatsAppChannelAction;
use App\Support\TenantRoleCatalog;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.onboarding')] class extends Component
{
    public int $step = 1;

    public string $companyDisplayName = '';

    public string $timezone = 'Africa/Cairo';

    public string $currency = 'EGP';

    public string $phoneNumberId = '';

    public string $displayPhone = '';

    public string $accessToken = '';

    public string $inviteName = '';

    public string $inviteEmail = '';

    public string $invitePassword = '';

    public string $inviteRole = '';

    public string $productName = '';

    public string $productSku = '';

    public string $productPrice = '0';

    public function mount(): void
    {
        $tenant = auth('web')->user()?->tenant;

        if (! $tenant) {
            abort(403);
        }

        if (! $tenant->needsOnboarding()) {
            $this->redirectRoute('app.dashboard', ['locale' => app()->getLocale()], navigate: true);

            return;
        }

        $this->companyDisplayName = $tenant->settings?->company_display_name ?: $tenant->name;
        $this->timezone = $tenant->settings?->timezone ?: 'Africa/Cairo';
        $this->currency = $tenant->settings?->currency ?: 'EGP';
        $this->inviteRole = '';
    }

    public function saveCompany(): void
    {
        $validated = $this->validate([
            'companyDisplayName' => ['required', 'string', 'max:255'],
            'timezone' => ['required', 'string', 'max:64'],
            'currency' => ['required', 'string', 'size:3'],
        ]);

        $tenant = auth('web')->user()->tenant;
        $settings = $tenant->settings;

        $settings->forceFill([
            'company_display_name' => $validated['companyDisplayName'],
            'timezone' => $validated['timezone'],
            'currency' => strtoupper($validated['currency']),
        ])->save();

        $tenant->forceFill(['name' => $validated['companyDisplayName']])->save();

        $this->step = 2;
    }

    public function saveWhatsApp(CreateWhatsAppChannelAction $action): void
    {
        if ($this->phoneNumberId !== '' || $this->accessToken !== '') {
            $this->validate([
                'phoneNumberId' => ['required', 'string', 'max:64'],
                'displayPhone' => ['nullable', 'string', 'max:32'],
                'accessToken' => ['required', 'string', 'max:2048'],
            ]);

            $action->execute(auth('web')->user()->tenant, [
                'phone_number_id' => $this->phoneNumberId,
                'display_phone' => $this->displayPhone ?: null,
                'access_token' => $this->accessToken,
            ]);
        }

        $this->step = 3;
    }

    public function saveTeam(CreateTeamMemberAction $action, CreateTenantRoleAction $createRole): void
    {
        if ($this->inviteEmail !== '' || $this->inviteName !== '') {
            $this->validate([
                'inviteName' => ['required', 'string', 'max:255'],
                'inviteEmail' => ['required', 'email', 'max:255'],
                'invitePassword' => ['required', 'string', 'min:8'],
                'inviteRole' => ['required', 'string', 'max:255'],
            ]);

            $createRole->execute([
                'name' => $this->inviteRole,
                'permissions' => TenantRoleCatalog::starterPermissions(),
            ], auth('web')->user());

            $action->execute([
                'name' => $this->inviteName,
                'email' => $this->inviteEmail,
                'password' => $this->invitePassword,
                'role' => $this->inviteRole,
            ], auth('web')->user());
        }

        $this->step = 4;
    }

    public function saveProduct(CreateProductAction $createProduct, CompleteOnboardingAction $complete): void
    {
        if ($this->productName !== '') {
            $this->validate([
                'productName' => ['required', 'string', 'max:255'],
                'productSku' => ['nullable', 'string', 'max:64'],
                'productPrice' => ['required', 'numeric', 'min:0'],
            ]);

            $createProduct->execute([
                'name' => $this->productName,
                'sku' => $this->productSku ?: null,
                'sale_price' => $this->productPrice,
                'status' => 'active',
            ], auth('web')->user());
        }

        $this->finish($complete);
    }

    public function skipTo(int $step): void
    {
        if ($step >= 2 && $step <= 4) {
            $this->step = $step;
        }
    }

    public function finish(?CompleteOnboardingAction $complete = null): void
    {
        $complete ??= app(CompleteOnboardingAction::class);

        $complete->execute(auth('web')->user()->tenant, auth('web')->user());

        $this->dispatch('notify', type: 'success', message: __('onboarding.completed'));

        $this->redirectRoute('app.dashboard', ['locale' => app()->getLocale()], navigate: true);
    }
};
?>

<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-xl">
        <div class="mb-8 text-center">
            <h1 class="text-2xl font-bold text-text-primary">{{ __('onboarding.title') }}</h1>
            <p class="mt-1 text-sm text-text-secondary">{{ __('onboarding.subtitle') }}</p>
        </div>

        <div class="mb-6 flex items-center justify-center gap-2">
            @foreach ([1, 2, 3, 4] as $index)
                <span @class([
                    'h-2 w-10 rounded-full',
                    'bg-primary' => $step >= $index,
                    'bg-slate-700' => $step < $index,
                ])></span>
            @endforeach
        </div>

        <div class="crm-card">
            @if ($step === 1)
                <h2 class="mb-4 text-lg font-semibold">{{ __('onboarding.step_company') }}</h2>
                <form wire:submit="saveCompany" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('onboarding.company_display_name') }}</label>
                        <input wire:model="companyDisplayName" type="text" class="crm-input">
                        @error('companyDisplayName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('onboarding.timezone') }}</label>
                            <x-ui.select-menu>
<select wire:model="timezone" class="crm-input">
                                <option value="Africa/Cairo">Africa/Cairo</option>
                                <option value="Asia/Riyadh">Asia/Riyadh</option>
                                <option value="Asia/Dubai">Asia/Dubai</option>
                                <option value="Europe/London">Europe/London</option>
                                <option value="UTC">UTC</option>
                            </select>
</x-ui.select-menu>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('onboarding.currency') }}</label>
                            <x-ui.select-menu>
<select wire:model="currency" class="crm-input">
                                <option value="EGP">EGP</option>
                                <option value="SAR">SAR</option>
                                <option value="AED">AED</option>
                                <option value="USD">USD</option>
                            </select>
</x-ui.select-menu>
                        </div>
                    </div>
                    <button type="submit" class="crm-btn-primary">{{ __('onboarding.next') }}</button>
                </form>
            @endif

            @if ($step === 2)
                <h2 class="mb-2 text-lg font-semibold">{{ __('onboarding.step_whatsapp') }}</h2>
                <p class="mb-4 text-sm text-text-secondary">{{ __('onboarding.whatsapp_hint') }}</p>
                <form wire:submit="saveWhatsApp" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('onboarding.phone_number_id') }}</label>
                        <input wire:model="phoneNumberId" type="text" class="crm-input" dir="ltr">
                        @error('phoneNumberId') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('onboarding.display_phone') }}</label>
                        <input wire:model="displayPhone" type="text" class="crm-input" dir="ltr">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('onboarding.access_token') }}</label>
                        <input wire:model="accessToken" type="password" class="crm-input" dir="ltr">
                        @error('accessToken') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" wire:click="skipTo(3)" class="crm-btn-secondary">{{ __('onboarding.skip') }}</button>
                        <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('onboarding.next') }}</button>
                    </div>
                </form>
            @endif

            @if ($step === 3)
                <h2 class="mb-2 text-lg font-semibold">{{ __('onboarding.step_team') }}</h2>
                <p class="mb-4 text-sm text-text-secondary">{{ __('onboarding.team_hint') }}</p>
                <form wire:submit="saveTeam" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('team.name') }}</label>
                        <input wire:model="inviteName" type="text" class="crm-input">
                        @error('inviteName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('team.email') }}</label>
                        <input wire:model="inviteEmail" type="email" class="crm-input">
                        @error('inviteEmail') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('team.password') }}</label>
                            <input wire:model="invitePassword" type="password" class="crm-input">
                            @error('invitePassword') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('team.role') }}</label>
                            <input wire:model="inviteRole" type="text" class="crm-input" placeholder="{{ __('onboarding.custom_role_placeholder') }}">
                            @error('inviteRole') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" wire:click="skipTo(4)" class="crm-btn-secondary">{{ __('onboarding.skip') }}</button>
                        <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('onboarding.next') }}</button>
                    </div>
                </form>
            @endif

            @if ($step === 4)
                <h2 class="mb-2 text-lg font-semibold">{{ __('onboarding.step_product') }}</h2>
                <p class="mb-4 text-sm text-text-secondary">{{ __('onboarding.product_hint') }}</p>
                <form wire:submit="saveProduct" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('products.name') }}</label>
                        <input wire:model="productName" type="text" class="crm-input">
                        @error('productName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('products.sku') }}</label>
                            <input wire:model="productSku" type="text" class="crm-input">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('products.sale_price') }}</label>
                            <input wire:model="productPrice" type="number" step="0.01" min="0" class="crm-input">
                            @error('productPrice') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="flex justify-end gap-3">
                        <button type="button" wire:click="finish" class="crm-btn-secondary">{{ __('onboarding.skip') }}</button>
                        <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('onboarding.finish') }}</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
