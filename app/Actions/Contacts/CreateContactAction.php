<?php

namespace App\Actions\Contacts;

use App\Models\Contact;
use App\Models\User;
use App\Services\PhoneNormalizationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateContactAction
{
    public function __construct(
        private readonly PhoneNormalizationService $phoneNormalizer,
    ) {}

    public function execute(array $data, User $actor): Contact
    {
        return DB::transaction(function () use ($data, $actor) {
            $tenantId = $actor->tenant_id;

            if (! app(\App\Services\LimitEnforcerService::class)->allows($actor->tenant, 'contacts')) {
                throw ValidationException::withMessages([
                    'phone' => [__('billing.limit_reached', ['metric' => __('billing.metric_contacts')])],
                ]);
            }

            $country = $data['country'] ?? 'EG';
            $normalizedPhone = $this->phoneNormalizer->normalize($data['phone'], $country);

            if ($normalizedPhone === '') {
                throw ValidationException::withMessages([
                    'phone' => [__('contacts.invalid_phone')],
                ]);
            }

            $tenantId = $actor->tenant_id;

            if (Contact::query()->where('tenant_id', $tenantId)->where('normalized_phone', $normalizedPhone)->exists()) {
                throw ValidationException::withMessages([
                    'phone' => [__('contacts.duplicate_phone')],
                ]);
            }

            $contact = Contact::query()->create([
                'tenant_id' => $tenantId,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'normalized_phone' => $normalizedPhone,
                'email' => $data['email'] ?? null,
                'country' => $country,
                'company_name' => $data['company_name'] ?? null,
                'source' => $data['source'] ?? 'manual',
                'owner_id' => $data['owner_id'] ?? $actor->id,
                'status' => $data['status'] ?? 'active',
            ]);

            $this->syncTags($contact, $data['tag_ids'] ?? []);

            return $contact->load(['owner', 'tags']);
        });
    }

    /**
     * @param  array<int>  $tagIds
     */
    private function syncTags(Contact $contact, array $tagIds): void
    {
        if ($tagIds === []) {
            return;
        }

        $syncData = collect($tagIds)->mapWithKeys(
            fn (int $tagId) => [$tagId => ['tenant_id' => $contact->tenant_id]]
        )->all();

        $contact->tags()->sync($syncData);
    }
}
