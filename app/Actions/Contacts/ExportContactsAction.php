<?php

namespace App\Actions\Contacts;

use App\Models\Contact;
use App\Models\Tenant;
use App\Services\Excel\ExcelService;
use App\Services\PhoneNormalizationService;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportContactsAction
{
    public function __construct(
        private readonly ExcelService $excel,
        private readonly PhoneNormalizationService $phoneNormalizer,
    ) {}

    /**
     * @param  array{search?: string, status?: string, tag_id?: int|string, owner_id?: int|string}  $filters
     */
    public function execute(Tenant $tenant, array $filters = []): StreamedResponse
    {
        $generator = function () use ($tenant, $filters) {
            $query = Contact::query()
                ->where('tenant_id', $tenant->id)
                ->with(['owner', 'tags'])
                ->latest('id');

            if (! empty($filters['search'])) {
                $term = trim($filters['search']);
                $normalized = $this->phoneNormalizer->normalize($term);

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

            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            if (! empty($filters['owner_id'])) {
                $query->where('owner_id', (int) $filters['owner_id']);
            }

            if (! empty($filters['tag_id'])) {
                $query->whereHas('tags', fn ($q) => $q->where('tags.id', (int) $filters['tag_id']));
            }

            foreach ($query->cursor() as $contact) {
                yield [
                    __('contacts.col_name') => $contact->name,
                    __('contacts.col_phone') => $contact->phone,
                    __('contacts.normalized_phone', [], null) ?? 'الهاتف الدولي' => $contact->normalized_phone,
                    __('contacts.col_email') => $contact->email ?? '',
                    __('contacts.col_company') => $contact->company_name ?? '',
                    __('contacts.col_tags') => $contact->tags->pluck('name')->implode(', '),
                    __('contacts.owner') => $contact->owner?->name ?? '',
                    __('contacts.col_status') => __('contacts.status_'.$contact->status),
                    __('contacts.col_created_at') => $contact->created_at?->format('Y-m-d H:i') ?? '',
                ];
            }
        };

        $filename = 'contacts-'.now()->format('Y-m-d-His').'.xlsx';

        return $this->excel->download($generator(), $filename);
    }

    /**
     * Download a sample import template.
     */
    public function downloadSample(): StreamedResponse
    {
        $sampleRows = [
            [
                __('contacts.col_name') => 'أحمد محمد',
                __('contacts.col_phone') => '01012345678',
                __('contacts.col_email') => 'ahmed@example.com',
                __('contacts.col_company') => 'شركة الأمل',
                __('contacts.col_tags') => 'عميل مميز, متابعة',
                __('contacts.col_status') => 'active',
            ],
            [
                __('contacts.col_name') => 'سارة علي',
                __('contacts.col_phone') => '01298765432',
                __('contacts.col_email') => 'sara@example.com',
                __('contacts.col_company') => 'مكتب النور',
                __('contacts.col_tags') => 'جديد',
                __('contacts.col_status') => 'active',
            ],
        ];

        return $this->excel->download($sampleRows, 'contacts-sample-template.xlsx');
    }
}
