<?php

use App\Actions\Platform\DeletePlanAction;
use App\Actions\Platform\SavePlanAction;
use App\Models\Plan;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.platform')] class extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $formName = '';

    public string $formPriceMonthly = '0';

    public string $formPriceYearly = '0';

    public string $formCurrency = 'EGP';

    public string $formUsersLimit = '5';

    public string $formContactsLimit = '1000';

    public string $formMessagesLimit = '5000';

    public string $formChannelsLimit = '1';

    public bool $formIsActive = true;

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function openEditForm(int $planId): void
    {
        $plan = Plan::query()->findOrFail($planId);
        $this->editingId = $plan->id;
        $this->formName = $plan->name;
        $this->formPriceMonthly = (string) $plan->price_monthly;
        $this->formPriceYearly = (string) $plan->price_yearly;
        $this->formCurrency = $plan->currency;
        $this->formUsersLimit = (string) $plan->users_limit;
        $this->formContactsLimit = (string) $plan->contacts_limit;
        $this->formMessagesLimit = (string) $plan->messages_limit;
        $this->formChannelsLimit = (string) $plan->channels_limit;
        $this->formIsActive = $plan->is_active;
        $this->showForm = true;
    }

    public function save(SavePlanAction $action): void
    {
        $validated = $this->validate([
            'formName' => ['required', 'string', 'max:255'],
            'formPriceMonthly' => ['required', 'numeric', 'min:0'],
            'formPriceYearly' => ['required', 'numeric', 'min:0'],
            'formCurrency' => ['required', 'string', 'max:8'],
            'formUsersLimit' => ['required', 'integer', 'min:1'],
            'formContactsLimit' => ['required', 'integer', 'min:1'],
            'formMessagesLimit' => ['required', 'integer', 'min:1'],
            'formChannelsLimit' => ['required', 'integer', 'min:1'],
            'formIsActive' => ['boolean'],
        ]);

        $plan = $this->editingId ? Plan::query()->findOrFail($this->editingId) : null;

        $action->execute([
            'name' => $validated['formName'],
            'price_monthly' => $validated['formPriceMonthly'],
            'price_yearly' => $validated['formPriceYearly'],
            'currency' => $validated['formCurrency'],
            'users_limit' => $validated['formUsersLimit'],
            'contacts_limit' => $validated['formContactsLimit'],
            'messages_limit' => $validated['formMessagesLimit'],
            'channels_limit' => $validated['formChannelsLimit'],
            'is_active' => $this->formIsActive,
        ], $plan);

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('notify', type: 'success', message: __('billing.plan_saved'));
    }

    public function toggleActive(int $planId, SavePlanAction $action): void
    {
        $plan = Plan::query()->findOrFail($planId);

        $action->execute([
            'name' => $plan->name,
            'price_monthly' => $plan->price_monthly,
            'price_yearly' => $plan->price_yearly,
            'currency' => $plan->currency,
            'users_limit' => $plan->users_limit,
            'contacts_limit' => $plan->contacts_limit,
            'messages_limit' => $plan->messages_limit,
            'channels_limit' => $plan->channels_limit,
            'is_active' => ! $plan->is_active,
        ], $plan);

        $this->dispatch('notify', type: 'success', message: __('billing.plan_status_updated'));
    }

    public function deletePlan(int $planId, DeletePlanAction $action): void
    {
        $plan = Plan::query()->findOrFail($planId);

        try {
            $action->execute($plan);
        } catch (ValidationException $exception) {
            $this->dispatch('notify', type: 'error', message: collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('notify', type: 'success', message: __('billing.plan_deleted'));
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->formName = '';
        $this->formPriceMonthly = '0';
        $this->formPriceYearly = '0';
        $this->formCurrency = 'EGP';
        $this->formUsersLimit = '5';
        $this->formContactsLimit = '1000';
        $this->formMessagesLimit = '5000';
        $this->formChannelsLimit = '1';
        $this->formIsActive = true;
        $this->resetValidation();
    }

    public function with(): array
    {
        return [
            'plans' => Plan::query()->withCount(['subscriptions', 'invoices'])->orderBy('sort_order')->get(),
        ];
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ __('billing.plans_title') }}</h2>
            <p class="text-sm text-text-secondary">{{ __('billing.plans_subtitle') }}</p>
        </div>
        <button type="button" wire:click="openCreateForm" class="crm-btn-primary !w-auto px-5 py-2.5">{{ __('billing.add_plan') }}</button>
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">{{ __('billing.plan') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.price_monthly') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.price_yearly') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.limits') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('billing.status') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('tenants.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($plans as $plan)
                    <tr class="border-b border-slate-700/30" wire:key="plan-{{ $plan->id }}">
                        <td class="px-4 py-3 font-medium text-text-primary">{{ $plan->name }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $plan->price_monthly, 2) }} {{ $plan->currency }}</td>
                        <td class="px-4 py-3">{{ number_format((float) $plan->price_yearly, 2) }} {{ $plan->currency }}</td>
                        <td class="px-4 py-3 text-xs text-text-secondary">
                            {{ $plan->users_limit }} {{ __('billing.metric_users') }},
                            {{ number_format($plan->contacts_limit) }} {{ __('billing.metric_contacts') }}
                        </td>
                        <td class="px-4 py-3">
                            <span @class(['text-primary' => $plan->is_active, 'text-text-muted' => ! $plan->is_active])>
                                {{ $plan->is_active ? __('billing.active') : __('billing.inactive') }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex gap-1">
                                <button type="button" wire:click="openEditForm({{ $plan->id }})" class="inline-flex rounded-md p-1.5 text-primary hover:text-primary-hover" title="{{ __('billing.edit_plan') }}" aria-label="{{ __('billing.edit_plan') }}">
                                    <x-ui.action-icon name="edit" />
                                </button>
                                <button type="button" wire:click="toggleActive({{ $plan->id }})" @class(['inline-flex rounded-md p-1.5', 'text-red-400 hover:text-red-300' => $plan->is_active, 'text-primary hover:text-primary-hover' => ! $plan->is_active]) title="{{ $plan->is_active ? __('billing.deactivate') : __('billing.activate_plan') }}" aria-label="{{ $plan->is_active ? __('billing.deactivate') : __('billing.activate_plan') }}">
                                    <x-ui.action-icon :name="$plan->is_active ? 'suspend' : 'activate'" />
                                </button>
                                @if ($plan->subscriptions_count === 0 && $plan->invoices_count === 0)
                                    <button type="button" wire:click="deletePlan({{ $plan->id }})" wire:confirm="{{ __('billing.confirm_delete_plan') }}" class="inline-flex rounded-md p-1.5 text-red-400 hover:text-red-300" title="{{ __('billing.delete_plan') }}" aria-label="{{ __('billing.delete_plan') }}">
                                        <x-ui.action-icon name="delete" />
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($showForm)
        <x-ui.modal :title="$editingId ? __('billing.edit_plan') : __('billing.add_plan')" on-close="cancelForm">
            <form wire:submit="save" class="max-h-[70vh] space-y-4 overflow-y-auto">
                <div>
                    <label class="mb-1 block text-sm text-text-secondary">{{ __('billing.plan') }}</label>
                    <input wire:model="formName" type="text" class="crm-input">
                    @error('formName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('billing.price_monthly') }}</label>
                        <input wire:model="formPriceMonthly" type="number" min="0" step="0.01" class="crm-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('billing.price_yearly') }}</label>
                        <input wire:model="formPriceYearly" type="number" min="0" step="0.01" class="crm-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('billing.currency') }}</label>
                        <input wire:model="formCurrency" type="text" class="crm-input" maxlength="8">
                    </div>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('billing.metric_users') }}</label>
                        <input wire:model="formUsersLimit" type="number" min="1" class="crm-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('billing.metric_contacts') }}</label>
                        <input wire:model="formContactsLimit" type="number" min="1" class="crm-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('billing.metric_messages') }}</label>
                        <input wire:model="formMessagesLimit" type="number" min="1" class="crm-input">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('billing.metric_channels') }}</label>
                        <input wire:model="formChannelsLimit" type="number" min="1" class="crm-input">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-text-secondary">
                    <input wire:model="formIsActive" type="checkbox" class="rounded border-slate-600 bg-input text-primary">
                    {{ __('billing.active') }}
                </label>
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="cancelForm" class="crm-btn-secondary">{{ __('orders.close') }}</button>
                    <button type="submit" class="crm-btn-primary !w-auto px-5">{{ __('tenants.save') }}</button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</div>
