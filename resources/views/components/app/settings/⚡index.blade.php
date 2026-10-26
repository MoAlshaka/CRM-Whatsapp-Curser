<?php

use App\Actions\Audit\LogActivityAction;
use App\Actions\Team\UpdateOwnProfileAction;
use App\Models\Pipeline;
use App\Models\TenantSetting;
use App\Services\TenantSettingsService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] class extends Component
{
    use WithFileUploads;

    public string $company_display_name = '';
    public ?string $logo_path = null;
    public $new_logo = null;
    public string $timezone = 'UTC';
    public string $locale = 'en';
    public string $currency = 'EGP';
    public bool $tax_enabled = false;
    public string $tax_rate = '0.00';
    public bool $tax_inclusive = false;
    public string $default_shipping_fee = '0.00';
    public bool $auto_create_contact = false;
    public bool $auto_create_lead = false;
    public ?int $default_pipeline_id = null;
    public bool $allow_negative_stock = false;
    public string $order_number_prefix = '';
    public int $messaging_window_warning_hours = 20;

    public string $profile_name = '';
    public string $profile_email = '';
    public string $profile_password = '';
    public array $pipelines = [];

    public function mount(): void
    {
        $user = Auth::guard('web')->user();
        abort_unless($user && ($user->is_tenant_owner || $user->can('settings.manage')), 403);

        $tenant = $user->tenant;
        $settings = $tenant->settings()->firstOrFail();

        $this->company_display_name = $settings->company_display_name ?? '';
        $this->logo_path = $settings->logo_path;
        $this->timezone = $settings->timezone ?? 'UTC';
        $this->locale = $settings->locale ?? 'en';
        $this->currency = $settings->currency ?? 'EGP';
        $this->tax_enabled = (bool) $settings->tax_enabled;
        $this->tax_rate = (string) ($settings->tax_rate ?? '0.00');
        $this->tax_inclusive = (bool) $settings->tax_inclusive;
        $this->default_shipping_fee = (string) ($settings->default_shipping_fee ?? '0.00');
        $this->auto_create_contact = (bool) $settings->auto_create_contact;
        $this->auto_create_lead = (bool) $settings->auto_create_lead;
        $this->default_pipeline_id = $settings->default_pipeline_id;
        $this->allow_negative_stock = (bool) $settings->allow_negative_stock;
        $this->order_number_prefix = $settings->order_number_prefix ?? '';
        $this->messaging_window_warning_hours = $settings->messaging_window_warning_hours ?? 20;

        $this->pipelines = Pipeline::where('tenant_id', $tenant->id)->pluck('name', 'id')->toArray();
        $this->profile_name = $user->name;
        $this->profile_email = $user->email;
    }

    public function saveProfile(UpdateOwnProfileAction $action): void
    {
        $user = Auth::guard('web')->user();
        abort_unless($user, 403);

        $validated = $this->validate([
            'profile_name' => ['required', 'string', 'max:255'],
            'profile_email' => ['required', 'email', 'max:255'],
            'profile_password' => ['nullable', 'string', 'min:8'],
        ]);

        $action->execute($user, [
            'name' => $validated['profile_name'],
            'email' => $validated['profile_email'],
            'password' => $validated['profile_password'] ?? '',
        ]);

        $this->profile_password = '';
        $this->dispatch('notify', type: 'success', message: __('team.profile_saved'));
    }

    public function save(): void
    {
        $user = Auth::guard('web')->user();
        abort_unless($user && ($user->is_tenant_owner || $user->can('settings.manage')), 403);

        $validated = $this->validate([
            'company_display_name' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', 'string', 'max:100'],
            'locale' => ['required', 'in:ar,en'],
            'currency' => ['required', 'in:EGP,SAR,AED,USD,EUR'],
            'tax_enabled' => ['boolean'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_inclusive' => ['boolean'],
            'default_shipping_fee' => ['nullable', 'numeric', 'min:0'],
            'auto_create_contact' => ['boolean'],
            'auto_create_lead' => ['boolean'],
            'default_pipeline_id' => ['nullable', 'integer', 'exists:pipelines,id'],
            'allow_negative_stock' => ['boolean'],
            'order_number_prefix' => ['nullable', 'string', 'max:20'],
            'messaging_window_warning_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'new_logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $tenant = $user->tenant;
        $settings = $tenant->settings()->firstOrFail();

        if ($this->new_logo) {
            $path = $this->new_logo->store("tenants/{$tenant->id}/logo", 'public');
            $validated['logo_path'] = $path;
            $this->logo_path = $path;
        }

        unset($validated['new_logo']);
        $settings->update($validated);

        app(TenantSettingsService::class)->clearCache($tenant->id);

        app(LogActivityAction::class)->execute(
            action: 'settings.updated',
            subject: $settings,
            properties: $validated,
        );

        $this->dispatch('notify', type: 'success', message: __('settings.saved'));
    }

    public function removeLogo(): void
    {
        $user = Auth::guard('web')->user();
        $settings = $user->tenant->settings()->firstOrFail();
        $settings->update(['logo_path' => null]);
        $this->logo_path = null;
        app(TenantSettingsService::class)->clearCache($user->tenant->id);
    }
};
?>

<div>
    <x-layout.topbar :title="__('settings.title')" :subtitle="__('settings.subtitle')" />

    <div class="p-6 space-y-6 max-w-4xl">
        <form wire:submit="saveProfile" class="crm-card space-y-4">
            <h3 class="text-lg font-semibold text-text-primary">{{ __('settings.your_account') }}</h3>
            <p class="text-sm text-text-secondary">{{ __('settings.your_account_help') }}</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm text-text-secondary mb-1">{{ __('team.name') }}</label>
                    <input wire:model="profile_name" type="text" class="crm-input">
                    @error('profile_name') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-text-secondary mb-1">{{ __('team.email') }}</label>
                    <input wire:model="profile_email" type="email" class="crm-input">
                    @error('profile_email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label class="block text-sm text-text-secondary mb-1">{{ __('team.password_optional') }}</label>
                <input wire:model="profile_password" type="password" class="crm-input max-w-md">
                @error('profile_password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end">
                <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('settings.save_profile') }}</button>
            </div>
        </form>

        <form wire:submit="save" class="space-y-6">

            {{-- Company Info --}}
            <div class="crm-card">
                <h3 class="text-lg font-semibold text-text-primary mb-4">{{ __('settings.company_info') }}</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm text-text-secondary mb-1">{{ __('settings.company_display_name') }}</label>
                        <input wire:model="company_display_name" type="text" class="crm-input">
                    </div>
                    <div>
                        <label class="block text-sm text-text-secondary mb-1">{{ __('settings.logo') }}</label>
                        @if ($logo_path)
                            <div class="flex items-center gap-3 mb-2">
                                <img src="{{ asset('storage/' . $logo_path) }}" class="h-12 w-12 rounded-lg object-cover">
                                <button type="button" wire:click="removeLogo" class="text-sm text-red-400 hover:text-red-300">{{ __('settings.logo_remove') }}</button>
                            </div>
                        @endif
                        <input wire:model="new_logo" type="file" accept="image/*" class="crm-input text-sm">
                    </div>
                </div>
            </div>

            {{-- Localization --}}
            <div class="crm-card">
                <h3 class="text-lg font-semibold text-text-primary mb-4">{{ __('settings.localization') }}</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm text-text-secondary mb-1">{{ __('settings.timezone') }}</label>
                        <x-ui.select-menu>
<select wire:model="timezone" class="crm-input">
                            @foreach (timezone_identifiers_list() as $tz)
                                <option value="{{ $tz }}">{{ $tz }}</option>
                            @endforeach
                        </select>
</x-ui.select-menu>
                    </div>
                    <div>
                        <label class="block text-sm text-text-secondary mb-1">{{ __('settings.locale') }}</label>
                        <x-ui.select-menu>
<select wire:model="locale" class="crm-input">
                            <option value="ar">العربية</option>
                            <option value="en">English</option>
                        </select>
</x-ui.select-menu>
                    </div>
                    <div>
                        <label class="block text-sm text-text-secondary mb-1">{{ __('settings.currency') }}</label>
                        <x-ui.select-menu>
<select wire:model="currency" class="crm-input">
                            <option value="EGP">EGP - جنيه مصري</option>
                            <option value="SAR">SAR - ريال سعودي</option>
                            <option value="AED">AED - درهم إماراتي</option>
                            <option value="USD">USD - US Dollar</option>
                            <option value="EUR">EUR - Euro</option>
                        </select>
</x-ui.select-menu>
                    </div>
                </div>
            </div>

            {{-- Tax --}}
            <div class="crm-card">
                <h3 class="text-lg font-semibold text-text-primary mb-4">{{ __('settings.tax') }}</h3>
                <div class="space-y-4">
                    <label class="flex items-center gap-3">
                        <input wire:model.live="tax_enabled" type="checkbox" class="rounded border-slate-600 bg-input text-primary focus:ring-primary">
                        <span class="text-sm text-text-primary">{{ __('settings.tax_enabled') }}</span>
                    </label>
                    @if ($tax_enabled)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm text-text-secondary mb-1">{{ __('settings.tax_rate') }}</label>
                                <input wire:model="tax_rate" type="number" step="0.01" min="0" max="100" class="crm-input">
                            </div>
                            <div class="flex items-end">
                                <label class="flex items-center gap-3">
                                    <input wire:model="tax_inclusive" type="checkbox" class="rounded border-slate-600 bg-input text-primary focus:ring-primary">
                                    <span class="text-sm text-text-primary">{{ __('settings.tax_inclusive') }}</span>
                                </label>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Shipping --}}
            <div class="crm-card">
                <h3 class="text-lg font-semibold text-text-primary mb-4">{{ __('settings.shipping') }}</h3>
                <div>
                    <label class="block text-sm text-text-secondary mb-1">{{ __('settings.default_shipping_fee') }}</label>
                    <input wire:model="default_shipping_fee" type="number" step="0.01" min="0" class="crm-input max-w-xs">
                </div>
            </div>

            {{-- CRM Automation --}}
            <div class="crm-card">
                <h3 class="text-lg font-semibold text-text-primary mb-4">{{ __('settings.crm_automation') }}</h3>
                <div class="space-y-4">
                    <label class="flex items-center gap-3">
                        <input wire:model="auto_create_contact" type="checkbox" class="rounded border-slate-600 bg-input text-primary focus:ring-primary">
                        <span class="text-sm text-text-primary">{{ __('settings.auto_create_contact') }}</span>
                    </label>
                    <label class="flex items-center gap-3">
                        <input wire:model="auto_create_lead" type="checkbox" class="rounded border-slate-600 bg-input text-primary focus:ring-primary">
                        <span class="text-sm text-text-primary">{{ __('settings.auto_create_lead') }}</span>
                    </label>
                    <div>
                        <label class="block text-sm text-text-secondary mb-1">{{ __('settings.default_pipeline') }}</label>
                        <x-ui.select-menu>
<select wire:model="default_pipeline_id" class="crm-input max-w-xs">
                            <option value="">{{ __('settings.default_pipeline_placeholder') }}</option>
                            @foreach ($pipelines as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
</x-ui.select-menu>
                    </div>
                </div>
            </div>

            {{-- Stock --}}
            <div class="crm-card">
                <h3 class="text-lg font-semibold text-text-primary mb-4">{{ __('settings.stock') }}</h3>
                <label class="flex items-center gap-3">
                    <input wire:model="allow_negative_stock" type="checkbox" class="rounded border-slate-600 bg-input text-primary focus:ring-primary">
                    <span class="text-sm text-text-primary">{{ __('settings.allow_negative_stock') }}</span>
                </label>
            </div>

            {{-- Orders --}}
            <div class="crm-card">
                <h3 class="text-lg font-semibold text-text-primary mb-4">{{ __('settings.orders') }}</h3>
                <div>
                    <label class="block text-sm text-text-secondary mb-1">{{ __('settings.order_number_prefix') }}</label>
                    <input wire:model="order_number_prefix" type="text" class="crm-input max-w-xs" placeholder="ORD-">
                </div>
            </div>

            {{-- WhatsApp --}}
            <div class="crm-card">
                <h3 class="text-lg font-semibold text-text-primary mb-4">{{ __('settings.whatsapp') }}</h3>
                <div>
                    <label class="block text-sm text-text-secondary mb-1">{{ __('settings.messaging_window_warning_hours') }}</label>
                    <input wire:model="messaging_window_warning_hours" type="number" min="1" max="72" class="crm-input max-w-xs">
                    <p class="mt-1 text-xs text-text-secondary">{{ __('settings.messaging_window_help') }}</p>
                </div>
            </div>

            {{-- Save --}}
            <div class="flex justify-end">
                <button type="submit" class="crm-btn-primary px-8" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">{{ __('settings.save') }}</span>
                    <span wire:loading wire:target="save">{{ __('settings.saving') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
