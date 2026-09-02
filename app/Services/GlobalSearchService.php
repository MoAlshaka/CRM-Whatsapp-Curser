<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Lead;
use Illuminate\Support\Collection;

final class GlobalSearchService
{
    public function __construct(
        private readonly PhoneNormalizationService $phoneNormalizer,
    ) {}

    /**
     * @return Collection<int, array{type: string, id: int, title: string, subtitle: string|null, url: string|null}>
     */
    public function search(string $query, int $limit = 20): Collection
    {
        $query = trim($query);

        if ($query === '' || tenant_id() === null) {
            return collect();
        }

        $perType = (int) ceil($limit / 2);

        return $this->searchContacts($query, $perType)
            ->merge($this->searchLeads($query, $perType))
            ->take($limit)
            ->values();
    }

    /**
     * @return Collection<int, array{type: string, id: int, title: string, subtitle: string|null, url: string|null}>
     */
    private function searchContacts(string $query, int $limit): Collection
    {
        $normalizedPhone = $this->phoneNormalizer->normalize($query);

        $contacts = Contact::query()
            ->where(function ($builder) use ($query, $normalizedPhone): void {
                $builder->where('name', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%")
                    ->orWhere('company_name', 'like', "%{$query}%");

                if ($normalizedPhone !== '') {
                    $builder->orWhere('normalized_phone', 'like', "%{$normalizedPhone}%")
                        ->orWhere('phone', 'like', "%{$query}%");
                }
            })
            ->latest('updated_at')
            ->limit($limit)
            ->get();

        $locale = app()->getLocale();

        return $contacts->map(fn (Contact $contact) => [
            'type' => 'contact',
            'id' => $contact->id,
            'title' => $contact->name,
            'subtitle' => $contact->phone,
            'url' => route('app.contacts', ['locale' => $locale]).'?search='.urlencode($contact->name),
        ]);
    }

    /**
     * @return Collection<int, array{type: string, id: int, title: string, subtitle: string|null, url: string|null}>
     */
    private function searchLeads(string $query, int $limit): Collection
    {
        $leads = Lead::query()
            ->with(['contact', 'stage'])
            ->where(function ($builder) use ($query): void {
                $builder->where('source', 'like', "%{$query}%")
                    ->orWhereHas('contact', function ($contactQuery) use ($query): void {
                        $contactQuery->where('name', 'like', "%{$query}%")
                            ->orWhere('phone', 'like', "%{$query}%");
                    });
            })
            ->latest('updated_at')
            ->limit($limit)
            ->get();

        $locale = app()->getLocale();

        return $leads->map(fn (Lead $lead) => [
            'type' => 'lead',
            'id' => $lead->id,
            'title' => $lead->contact?->name ?? __('leads.lead'),
            'subtitle' => $lead->stage?->name,
            'url' => route('app.leads', ['locale' => $locale]).'?search='.urlencode($lead->contact?->name ?? ''),
        ]);
    }
}
