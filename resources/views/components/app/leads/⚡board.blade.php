<?php

use App\Actions\Leads\ChangeLeadStageAction;
use App\Actions\Leads\CreateLeadAction;
use App\Livewire\Concerns\WithTableFilters;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Pipeline;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests, WithTableFilters;

    public string $pipelineId = '';

    public string $source = '';

    public bool $showForm = false;

    public string $formContactId = '';

    public string $formValue = '0';

    public string $formSource = 'manual';

    public string $formOwnerId = '';

    public string $formStageId = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Lead::class);

        $defaultPipelineId = tenant()?->settings?->default_pipeline_id;

        $this->pipelineId = (string) ($defaultPipelineId ?? Pipeline::query()->value('id') ?? '');

        if ($search = request()->string('search')->toString()) {
            $this->search = $search;
        }
    }

    public function updatedPipelineId(): void
    {
        $this->resetPage();
    }

    public function updatedSource(): void
    {
        $this->resetPage();
    }

    public function openCreateForm(): void
    {
        $this->authorize('create', Lead::class);
        $this->formContactId = '';
        $this->formValue = '0';
        $this->formSource = 'manual';
        $this->formOwnerId = (string) auth()->id();
        $this->formStageId = (string) ($this->defaultStage()?->id ?? '');
        $this->showForm = true;
    }

    public function saveLead(CreateLeadAction $action): void
    {
        $this->authorize('create', Lead::class);

        $validated = $this->validate([
            'formContactId' => ['required', 'integer', Rule::exists('contacts', 'id')->where('tenant_id', current_tenant_id())],
            'formValue' => ['nullable', 'numeric', 'min:0'],
            'formSource' => ['required', 'string', 'max:64'],
            'formOwnerId' => ['required', 'integer', Rule::exists('users', 'id')->where('tenant_id', current_tenant_id())],
            'formStageId' => ['required', 'integer', Rule::exists('pipeline_stages', 'id')],
            'pipelineId' => ['required', 'integer', Rule::exists('pipelines', 'id')->where('tenant_id', current_tenant_id())],
        ]);

        try {
            $action->execute([
                'contact_id' => (int) $validated['formContactId'],
                'pipeline_id' => (int) $validated['pipelineId'],
                'stage_id' => (int) $validated['formStageId'],
                'owner_id' => (int) $validated['formOwnerId'],
                'source' => $validated['formSource'],
                'value' => (float) $validated['formValue'],
            ], auth()->user());
        } catch (ValidationException $exception) {
            $this->addError('formStageId', $exception->errors()['stage_id'][0] ?? __('leads.invalid_stage'));

            return;
        }

        $this->showForm = false;
        $this->dispatch('notify', type: 'success', message: __('leads.created'));
    }

    public function moveLead(int $leadId, int $stageId, ChangeLeadStageAction $action): void
    {
        $lead = Lead::query()->findOrFail($leadId);
        $stage = PipelineStage::query()->findOrFail($stageId);

        $this->authorize('update', $lead);

        $action->execute($lead, $stage, auth()->user());

        $this->dispatch('notify', type: 'success', message: __('leads.stage_changed'));
    }

    private function defaultStage(): ?PipelineStage
    {
        if ($this->pipelineId === '') {
            return null;
        }

        return PipelineStage::query()
            ->where('pipeline_id', (int) $this->pipelineId)
            ->orderBy('sort_order')
            ->first();
    }

    public function with(): array
    {
        $pipelines = Pipeline::query()->with('stages')->orderBy('sort_order')->get();

        $query = Lead::query()
            ->with(['contact', 'owner', 'stage'])
            ->when($this->pipelineId !== '', fn ($q) => $q->where('pipeline_id', (int) $this->pipelineId));

        if ($this->search !== '') {
            $term = $this->search;
            $query->where(function ($builder) use ($term): void {
                $builder->where('source', 'like', "%{$term}%")
                    ->orWhereHas('contact', fn ($q) => $q->where('name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%"));
            });
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        if ($this->ownerId !== '') {
            $query->where('owner_id', (int) $this->ownerId);
        }

        if ($this->source !== '') {
            $query->where('source', $this->source);
        }

        $leads = $query->get();

        $activePipeline = $pipelines->firstWhere('id', (int) $this->pipelineId) ?? $pipelines->first();
        $stages = $activePipeline?->stages ?? collect();

        $leadsByStage = $stages->mapWithKeys(fn (PipelineStage $stage) => [
            $stage->id => $leads->where('stage_id', $stage->id)->values(),
        ]);

        return [
            'pipelines' => $pipelines,
            'stages' => $stages,
            'leadsByStage' => $leadsByStage,
            'owners' => User::query()->forCurrentTenant()->orderBy('name')->get(['id', 'name']),
            'contacts' => Contact::query()->orderBy('name')->get(['id', 'name', 'phone']),
            'sources' => ['manual', 'whatsapp', 'facebook', 'instagram', 'website', 'referral', 'google', 'walk_in'],
        ];
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ __('leads.title') }}</h2>
            <p class="text-sm text-text-secondary">{{ __('leads.subtitle') }}</p>
        </div>

        @can('create', App\Models\Lead::class)
            <button type="button" wire:click="openCreateForm" class="crm-btn-primary !w-auto px-5 py-2.5">
                {{ __('leads.add') }}
            </button>
        @endcan
    </div>

    <div class="crm-card mb-6 space-y-4">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
            <x-ui.select-menu>
<select wire:model.live="pipelineId" class="crm-input">
                @foreach ($pipelines as $pipeline)
                    <option value="{{ $pipeline->id }}">{{ $pipeline->name }}</option>
                @endforeach
            </select>
</x-ui.select-menu>

            <input wire:model.live.debounce.300ms="search" type="search" class="crm-input xl:col-span-2" placeholder="{{ __('leads.search_placeholder') }}">

            <x-ui.select-menu>
<select wire:model.live="status" class="crm-input">
                <option value="">{{ __('leads.all_statuses') }}</option>
                <option value="open">{{ __('leads.status_open') }}</option>
                <option value="won">{{ __('leads.status_won') }}</option>
                <option value="lost">{{ __('leads.status_lost') }}</option>
            </select>
</x-ui.select-menu>

            <x-ui.select-menu>
<select wire:model.live="ownerId" class="crm-input">
                <option value="">{{ __('leads.all_owners') }}</option>
                @foreach ($owners as $owner)
                    <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                @endforeach
            </select>
</x-ui.select-menu>

            <x-ui.select-menu>
<select wire:model.live="source" class="crm-input">
                <option value="">{{ __('leads.all_sources') }}</option>
                @foreach ($sources as $sourceOption)
                    <option value="{{ $sourceOption }}">{{ ucfirst(str_replace('_', ' ', $sourceOption)) }}</option>
                @endforeach
            </select>
</x-ui.select-menu>
        </div>

        @if ($search || $status || $ownerId || $source)
            <button type="button" wire:click="clearFilters" class="text-sm text-primary hover:text-primary-hover">
                {{ __('leads.clear_filters') }}
            </button>
        @endif
    </div>

    <div class="flex gap-4 overflow-x-auto pb-4">
        @foreach ($stages as $stage)
            <div class="min-w-[280px] flex-1 rounded-xl border border-slate-700/50 bg-card/50" wire:key="stage-{{ $stage->id }}">
                <div class="flex items-center justify-between border-b border-slate-700/50 px-4 py-3">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $stage->color }}"></span>
                        <h3 class="font-medium text-text-primary">{{ $stage->name }}</h3>
                    </div>
                    <span class="rounded-full bg-slate-800 px-2 py-0.5 text-xs text-text-secondary">{{ ($leadsByStage[$stage->id] ?? collect())->count() }}</span>
                </div>

                <div class="space-y-3 p-3">
                    @forelse ($leadsByStage[$stage->id] ?? [] as $lead)
                        <div class="rounded-lg border border-slate-700/40 bg-base/60 p-3" wire:key="lead-{{ $lead->id }}">
                            <div class="font-medium text-text-primary">{{ $lead->contact?->name }}</div>
                            <div class="mt-1 text-xs text-text-secondary">{{ number_format((float) $lead->value, 2) }} · {{ ucfirst($lead->source) }}</div>
                            <div class="mt-1 text-xs text-text-muted">{{ $lead->owner?->name }}</div>

                            @can('update', $lead)
                                <div class="mt-3">
                                    <label class="mb-1 block text-xs text-text-secondary">{{ __('leads.move_stage') }}</label>
                                    <x-ui.select-menu>
<select
                                        class="crm-input !py-2 text-xs"
                                        wire:change="moveLead({{ $lead->id }}, $event.target.value)"
                                    >
                                        @foreach ($stages as $stageOption)
                                            <option value="{{ $stageOption->id }}" @selected($stageOption->id === $lead->stage_id)>{{ $stageOption->name }}</option>
                                        @endforeach
                                    </select>
</x-ui.select-menu>
                                </div>
                            @endcan
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-text-muted">{{ __('leads.no_leads') }}</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    @if ($showForm)
        <x-ui.modal :title="__('leads.add')">
            <form wire:submit="saveLead" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('leads.contact') }}</label>
                        <x-ui.select-menu>
<select wire:model="formContactId" class="crm-input">
                            <option value="">{{ __('leads.select_contact') }}</option>
                            @foreach ($contacts as $contact)
                                <option value="{{ $contact->id }}">{{ $contact->name }} ({{ $contact->phone }})</option>
                            @endforeach
                        </select>
</x-ui.select-menu>
                        @error('formContactId') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('leads.value') }}</label>
                            <input wire:model="formValue" type="number" step="0.01" min="0" class="crm-input">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('leads.source') }}</label>
                            <x-ui.select-menu>
<select wire:model="formSource" class="crm-input">
                                @foreach ($sources as $sourceOption)
                                    <option value="{{ $sourceOption }}">{{ ucfirst(str_replace('_', ' ', $sourceOption)) }}</option>
                                @endforeach
                            </select>
</x-ui.select-menu>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('leads.stage') }}</label>
                            <x-ui.select-menu>
<select wire:model="formStageId" class="crm-input">
                                @foreach ($stages as $stage)
                                    <option value="{{ $stage->id }}">{{ $stage->name }}</option>
                                @endforeach
                            </select>
</x-ui.select-menu>
                            @error('formStageId') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('leads.owner') }}</label>
                            <x-ui.select-menu>
<select wire:model="formOwnerId" class="crm-input">
                                @foreach ($owners as $owner)
                                    <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                                @endforeach
                            </select>
</x-ui.select-menu>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" wire:click="$set('showForm', false)" class="crm-btn-secondary">{{ __('leads.cancel') }}</button>
                        <button type="submit" class="crm-btn-primary !w-auto px-5 py-2.5">{{ __('leads.save') }}</button>
                    </div>
                </form>
        </x-ui.modal>
    @endif
</div>
