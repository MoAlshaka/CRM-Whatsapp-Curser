<?php

namespace App\Actions\Contacts;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Excel\ExcelService;
use App\Services\LimitEnforcerService;
use App\Services\PhoneNormalizationService;
use Illuminate\Support\Facades\DB;

final class ImportContactsAction
{
    public function __construct(
        private readonly ExcelService $excel,
        private readonly PhoneNormalizationService $phoneNormalizer,
        private readonly LimitEnforcerService $limits,
    ) {}

    /**
     * @return array{
     *     imported: int,
     *     skipped: int,
     *     limit_reached: bool,
     *     errors: array<string>
     * }
     */
    public function execute(Tenant $tenant, User $actor, string $filePath): array
    {
        $rows = $this->excel->import($filePath);

        $imported = 0;
        $skipped = 0;
        $limitReached = false;
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // header is row 1

            $data = $this->normalizeRow($row);

            $rawPhone = trim((string) ($data['phone'] ?? ''));
            if ($rawPhone === '') {
                $skipped++;
                $errors[] = "سطر {$rowNumber}: رقم الهاتف مفقود";
                continue;
            }

            $normalizedPhone = $this->phoneNormalizer->normalize($rawPhone, 'EG');
            if ($normalizedPhone === '') {
                $skipped++;
                $errors[] = "سطر {$rowNumber}: رقم الهاتف غير صالح ({$rawPhone})";
                continue;
            }

            // Check duplicate phone within this tenant
            $exists = Contact::query()
                ->where('tenant_id', $tenant->id)
                ->where('normalized_phone', $normalizedPhone)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            // Check subscription limits
            if (! $this->limits->allows($tenant, 'contacts')) {
                $limitReached = true;
                $errors[] = __('billing.limit_reached', ['metric' => __('billing.metric_contacts')]);
                break;
            }

            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                $name = $rawPhone;
            }

            $email = trim((string) ($data['email'] ?? ''));
            $company = trim((string) ($data['company'] ?? ''));
            $status = in_array($data['status'] ?? '', ['active', 'inactive', 'blocked'], true)
                ? $data['status']
                : 'active';

            DB::transaction(function () use ($tenant, $actor, $name, $rawPhone, $normalizedPhone, $email, $company, $status, $data, &$imported) {
                $contact = Contact::query()->create([
                    'tenant_id' => $tenant->id,
                    'name' => $name,
                    'phone' => $rawPhone,
                    'normalized_phone' => $normalizedPhone,
                    'email' => $email !== '' ? $email : null,
                    'company_name' => $company !== '' ? $company : null,
                    'country' => 'EG',
                    'source' => 'import',
                    'owner_id' => $actor->id,
                    'status' => $status,
                ]);

                if (! empty($data['tags'])) {
                    $this->attachTags($contact, $tenant->id, (string) $data['tags']);
                }

                $imported++;
            });
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'limit_reached' => $limitReached,
            'errors' => array_slice($errors, 0, 10), // return up to 10 sample errors
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{name: string, phone: string, email: string, company: string, tags: string, status: string}
     */
    private function normalizeRow(array $row): array
    {
        $normalized = [
            'name' => '',
            'phone' => '',
            'email' => '',
            'company' => '',
            'tags' => '',
            'status' => 'active',
        ];

        foreach ($row as $key => $value) {
            $cleanedKey = mb_strtolower(trim((string) $key));
            $val = trim((string) $value);

            if (in_array($cleanedKey, ['الاسم', 'اسم', 'name', 'full name', 'fullname'], true)) {
                $normalized['name'] = $val;
            } elseif (in_array($cleanedKey, ['الهاتف', 'هاتف', 'الموبايل', 'موبايل', 'phone', 'mobile'], true)) {
                $normalized['phone'] = $val;
            } elseif (in_array($cleanedKey, ['البريد الإلكتروني', 'البريد', 'إيميل', 'ايميل', 'email', 'e-mail'], true)) {
                $normalized['email'] = $val;
            } elseif (in_array($cleanedKey, ['الشركة', 'company', 'company name'], true)) {
                $normalized['company'] = $val;
            } elseif (in_array($cleanedKey, ['الوسوم', 'التاجات', 'وسوم', 'تاجات', 'tags', 'tag'], true)) {
                $normalized['tags'] = $val;
            } elseif (in_array($cleanedKey, ['الحالة', 'status'], true)) {
                $normalized['status'] = $val;
            }
        }

        return $normalized;
    }

    private function attachTags(Contact $contact, int $tenantId, string $tagsString): void
    {
        $tagNames = preg_split('/[,،]/u', $tagsString);
        if (! $tagNames) {
            return;
        }

        $tagIds = [];
        foreach ($tagNames as $name) {
            $name = trim($name);
            if ($name === '') {
                continue;
            }

            $tag = Tag::query()->firstOrCreate(
                ['tenant_id' => $tenantId, 'name' => $name],
                ['color' => '#3b82f6']
            );

            $tagIds[$tag->id] = ['tenant_id' => $tenantId];
        }

        if ($tagIds !== []) {
            $contact->tags()->syncWithoutDetaching($tagIds);
        }
    }
}
