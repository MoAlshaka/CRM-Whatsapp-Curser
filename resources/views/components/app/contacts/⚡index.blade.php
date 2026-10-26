<?php

use App\Actions\Contacts\CreateContactAction;
use App\Actions\Contacts\DeleteContactAction;
use App\Actions\Contacts\UpdateContactAction;
use App\Livewire\Concerns\WithTableFilters;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use App\Services\PhoneNormalizationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    use AuthorizesRequests, WithTableFilters;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $formName = '';

    public string $formPhone = '';

    public string $formEmail = '';

    public string $formCompany = '';

    public string $formStatus = 'active';

    public string $formOwnerId = '';

    /** @var array<int> */
    public array $formTagIds = [];

    public function mount(): void
    {
        $this->authorize('viewAny', Contact::class);

        if ($search = request()->string('search')->toString()) {
            $this->search = $search;
        }
    }

    public function openCreateForm(): void
    {
        $this->authorize('create', Contact::class);
        $this->resetForm();
        $this->editingId = null;
        $this->formOwnerId = (string) auth()->id();
        $this->showForm = true;
    }

    public function openEditForm(int $contactId): void
    {
        $contact = Contact::query()->with('tags')->findOrFail($contactId);
        $this->authorize('update', $contact);

        $this->editingId = $contact->id;
        $this->formName = $contact->name;
        $this->formPhone = $contact->phone;
        $this->formEmail = $contact->email ?? '';
        $this->formCompany = $contact->company_name ?? '';
        $this->formStatus = $contact->status;
        $this->formOwnerId = (string) ($contact->owner_id ?? auth()->id());
        $this->formTagIds = $contact->tags->pluck('id')->all();
        $this->showForm = true;
    }

    public function save(CreateContactAction $createAction, UpdateContactAction $updateAction): void
    {
        $validated = $this->validate([
            'formName' => ['required', 'string', 'max:255'],
            'formPhone' => ['required', 'string', 'max:32'],
            'formEmail' => ['nullable', 'email', 'max:255'],
            'formCompany' => ['nullable', 'string', 'max:255'],
            'formStatus' => ['required', Rule::in(['active', 'inactive', 'blocked'])],
            'formOwnerId' => ['required', 'integer', Rule::exists('users', 'id')->where('tenant_id', current_tenant_id())],
            'formTagIds' => ['array'],
            'formTagIds.*' => ['integer', Rule::exists('tags', 'id')->where('tenant_id', current_tenant_id())],
        ]);

        $payload = [
            'name' => $validated['formName'],
            'phone' => $validated['formPhone'],
            'email' => $validated['formEmail'] ?: null,
            'company_name' => $validated['formCompany'] ?: null,
            'status' => $validated['formStatus'],
            'owner_id' => (int) $validated['formOwnerId'],
            'tag_ids' => $validated['formTagIds'],
        ];

        try {
            if ($this->editingId) {
                $contact = Contact::query()->findOrFail($this->editingId);
                $this->authorize('update', $contact);
                $updateAction->execute($contact, $payload, auth()->user());
                $message = __('contacts.updated');
            } else {
                $this->authorize('create', Contact::class);
                $createAction->execute($payload, auth()->user());
                $message = __('contacts.created');
            }
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $livewireField = match ($field) {
                    'phone' => 'formPhone',
                    default => 'formName',
                };
                $this->addError($livewireField, $messages[0]);
            }

            return;
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('notify', type: 'success', message: $message);
    }

    public function deleteContact(int $contactId, DeleteContactAction $action): void
    {
        $contact = Contact::query()->findOrFail($contactId);
        $this->authorize('delete', $contact);
        $action->execute($contact);
        $this->dispatch('notify', type: 'success', message: __('contacts.deleted'));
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
        $this->formPhone = '';
        $this->formEmail = '';
        $this->formCompany = '';
        $this->formStatus = 'active';
        $this->formOwnerId = '';
        $this->formTagIds = [];
        $this->resetValidation();
    }

    public function with(): array
    {
        $query = Contact::query()->with(['owner', 'tags']);

        if ($this->search !== '') {
            $normalized = app(PhoneNormalizationService::class)->normalize($this->search);
            $term = $this->search;

            $query->where(function ($builder) use ($term, $normalized): void {
                $builder->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('company_name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");

                if ($normalized !== '') {
                    $builder->orWhere('normalized_phone', 'like', "%{$normalized}%");
                }
            });
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        if ($this->ownerId !== '') {
            $query->where('owner_id', (int) $this->ownerId);
        }

        if ($this->tagId !== '') {
            $query->whereHas('tags', fn ($builder) => $builder->where('tags.id', (int) $this->tagId));
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        return [
            'contacts' => $query->paginate(10),
            'owners' => User::query()->forCurrentTenant()->orderBy('name')->get(['id', 'name']),
            'tags' => Tag::query()->orderBy('name')->get(['id', 'name', 'color']),
        ];
    }
};
?>

<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-semibold text-text-primary">{{ __('contacts.title') }}</h2>
            <p class="text-sm text-text-secondary">{{ __('contacts.subtitle') }}</p>
        </div>

        @can('create', App\Models\Contact::class)
            <button type="button" wire:click="openCreateForm" class="crm-btn-primary !w-auto px-5 py-2.5">
                {{ __('contacts.add') }}
            </button>
        @endcan
    </div>

    <div class="crm-card mb-6 space-y-4">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
            <input wire:model.live.debounce.300ms="search" type="search" class="crm-input xl:col-span-2" placeholder="{{ __('contacts.search_placeholder') }}">

            <x-ui.select-menu>
<select wire:model.live="status" class="crm-input">
                <option value="">{{ __('contacts.all_statuses') }}</option>
                <option value="active">{{ __('contacts.status_active') }}</option>
                <option value="inactive">{{ __('contacts.status_inactive') }}</option>
                <option value="blocked">{{ __('contacts.status_blocked') }}</option>
            </select>
</x-ui.select-menu>

            <x-ui.select-menu>
<select wire:model.live="ownerId" class="crm-input">
                <option value="">{{ __('contacts.all_owners') }}</option>
                @foreach ($owners as $owner)
                    <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                @endforeach
            </select>
</x-ui.select-menu>

            <x-ui.select-menu>
<select wire:model.live="tagId" class="crm-input">
                <option value="">{{ __('contacts.all_tags') }}</option>
                @foreach ($tags as $tag)
                    <option value="{{ $tag->id }}">{{ $tag->name }}</option>
                @endforeach
            </select>
</x-ui.select-menu>
        </div>

        @if ($search || $status || $ownerId || $tagId)
            <button type="button" wire:click="clearFilters" class="text-sm text-primary hover:text-primary-hover">
                {{ __('contacts.clear_filters') }}
            </button>
        @endif
    </div>

    <div class="crm-card overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-slate-700/50 text-text-secondary">
                    <th class="px-4 py-3 text-start">
                        <button type="button" wire:click="sortBy('name')" class="hover:text-text-primary">{{ __('contacts.name') }}</button>
                    </th>
                    <th class="px-4 py-3 text-start">{{ __('contacts.phone') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('contacts.owner') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('contacts.status') }}</th>
                    <th class="px-4 py-3 text-start">{{ __('contacts.tags') }}</th>
                    <th class="px-4 py-3 text-end">{{ __('contacts.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($contacts as $contact)
                    <tr class="border-b border-slate-700/30 hover:bg-slate-800/30" wire:key="contact-{{ $contact->id }}">
                        <td class="px-4 py-3">
                            <div class="font-medium text-text-primary">{{ $contact->name }}</div>
                            @if ($contact->company_name)
                                <div class="text-xs text-text-secondary">{{ $contact->company_name }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-text-secondary">{{ $contact->phone }}</td>
                        <td class="px-4 py-3 text-text-secondary">{{ $contact->owner?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-primary/10 px-2 py-1 text-xs text-primary">{{ __("contacts.status_{$contact->status}") }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @foreach ($contact->tags as $tag)
                                    <span class="rounded-full px-2 py-0.5 text-xs" style="background-color: {{ $tag->color }}22; color: {{ $tag->color }}">{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-3 text-end">
                            <div class="flex justify-end gap-1">
                                <a href="{{ route('contacts.show', $contact) }}" class="inline-flex rounded-md p-1.5 text-text-secondary hover:text-text-primary" title="{{ __('app.view_contact') }}" aria-label="{{ __('app.view_contact') }}">
                                    <x-ui.action-icon name="view" />
                                </a>
                                @can('update', $contact)
                                    <button type="button" wire:click="openEditForm({{ $contact->id }})" class="inline-flex rounded-md p-1.5 text-primary hover:text-primary-hover" title="{{ __('contacts.edit') }}" aria-label="{{ __('contacts.edit') }}">
                                        <x-ui.action-icon name="edit" />
                                    </button>
                                @endcan
                                @can('delete', $contact)
                                    <button type="button" wire:click="deleteContact({{ $contact->id }})" wire:confirm="{{ __('contacts.confirm_delete') }}" class="inline-flex rounded-md p-1.5 text-red-400 hover:text-red-300" title="{{ __('contacts.delete') }}" aria-label="{{ __('contacts.delete') }}">
                                        <x-ui.action-icon name="delete" />
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-text-secondary">{{ __('contacts.no_results') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4">{{ $contacts->links() }}</div>
    </div>

    @if ($showForm)
        <x-ui.modal :title="$editingId ? __('contacts.edit') : __('contacts.add')" on-close="cancelForm">
            <form wire:submit="save" class="space-y-4">
                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('contacts.name') }}</label>
                        <input wire:model="formName" type="text" class="crm-input">
                        @error('formName') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('contacts.phone') }}</label>
                        <input wire:model="formPhone" type="text" class="crm-input" dir="ltr">
                        @error('formPhone') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('contacts.email') }}</label>
                        <input wire:model="formEmail" type="email" class="crm-input">
                        @error('formEmail') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm text-text-secondary">{{ __('contacts.company') }}</label>
                        <input wire:model="formCompany" type="text" class="crm-input">
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('contacts.status') }}</label>
                            <x-ui.select-menu>
<select wire:model="formStatus" class="crm-input">
                                <option value="active">{{ __('contacts.status_active') }}</option>
                                <option value="inactive">{{ __('contacts.status_inactive') }}</option>
                                <option value="blocked">{{ __('contacts.status_blocked') }}</option>
                            </select>
</x-ui.select-menu>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm text-text-secondary">{{ __('contacts.owner') }}</label>
                            <x-ui.select-menu>
<select wire:model="formOwnerId" class="crm-input">
                                @foreach ($owners as $owner)
                                    <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                                @endforeach
                            </select>
</x-ui.select-menu>
                            @error('formOwnerId') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @if ($tags->isNotEmpty())
                        <div>
                            <label class="mb-2 block text-sm text-text-secondary">{{ __('contacts.tags') }}</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($tags as $tag)
                                    <label class="inline-flex items-center gap-2 rounded-lg border border-slate-700 px-3 py-2 text-sm">
                                        <input type="checkbox" wire:model="formTagIds" value="{{ $tag->id }}" class="rounded border-slate-600 bg-input text-primary">
                                        <span>{{ $tag->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" wire:click="cancelForm" class="crm-btn-secondary">{{ __('contacts.cancel') }}</button>
                        <button type="submit" class="crm-btn-primary !w-auto px-5 py-2.5">{{ __('contacts.save') }}</button>
                    </div>
                </form>
        </x-ui.modal>
    @endif
</div>
