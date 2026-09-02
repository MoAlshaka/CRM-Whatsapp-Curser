<?php

namespace App\Actions\Contacts;

use App\Models\Contact;
use App\Models\User;
use App\Services\PhoneNormalizationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateContactAction
{
    public function __construct(
        private readonly PhoneNormalizationService $phoneNormalizer,
    ) {}

    public function execute(Contact $contact, array $data, User $actor): Contact
    {
        return DB::transaction(function () use ($contact, $data, $actor) {
            $country = $data['country'] ?? $contact->country;
            $normalizedPhone = isset($data['phone'])
                ? $this->phoneNormalizer->normalize($data['phone'], $country)
                : $contact->normalized_phone;

            if ($normalizedPhone === '') {
                throw ValidationException::withMessages([
                    'phone' => [__('contacts.invalid_phone')],
                ]);
            }

            if (
                isset($data['phone']) &&
                Contact::query()
                    ->where('tenant_id', $contact->tenant_id)
                    ->where('normalized_phone', $normalizedPhone)
                    ->whereKeyNot($contact->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'phone' => [__('contacts.duplicate_phone')],
                ]);
            }

            $contact->fill([
                'name' => $data['name'] ?? $contact->name,
                'phone' => $data['phone'] ?? $contact->phone,
                'normalized_phone' => $normalizedPhone,
                'email' => array_key_exists('email', $data) ? $data['email'] : $contact->email,
                'country' => $country,
                'company_name' => array_key_exists('company_name', $data) ? $data['company_name'] : $contact->company_name,
                'source' => $data['source'] ?? $contact->source,
                'owner_id' => $data['owner_id'] ?? $contact->owner_id ?? $actor->id,
                'status' => $data['status'] ?? $contact->status,
            ])->save();

            if (array_key_exists('tag_ids', $data)) {
                $syncData = collect($data['tag_ids'])->mapWithKeys(
                    fn (int $tagId) => [$tagId => ['tenant_id' => $contact->tenant_id]]
                )->all();
                $contact->tags()->sync($syncData);
            }

            return $contact->fresh(['owner', 'tags']);
        });
    }
}
