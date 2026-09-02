<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PhoneNormalizationService;
use Illuminate\Database\Seeder;

class DemoContactSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', 'demo-company')->first();

        if (! $tenant) {
            return;
        }

        set_tenant($tenant);

        $owner = User::query()->where('tenant_id', $tenant->id)->first();

        if (! $owner) {
            return;
        }

        $vip = Tag::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'vip'],
            ['name' => 'VIP', 'color' => '#7c3aed']
        );

        $whatsapp = Tag::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'whatsapp'],
            ['name' => 'WhatsApp', 'color' => '#25d366']
        );

        $normalizer = app(PhoneNormalizationService::class);

        $samples = [
            ['name' => 'Mohamed Hassan', 'phone' => '01012345678', 'email' => 'mohamed@example.com', 'tags' => [$whatsapp->id]],
            ['name' => 'Sara Ahmed', 'phone' => '01098765432', 'email' => 'sara@example.com', 'tags' => [$vip->id, $whatsapp->id]],
        ];

        foreach ($samples as $sample) {
            $normalized = $normalizer->normalize($sample['phone']);

            $contact = Contact::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'normalized_phone' => $normalized],
                [
                    'name' => $sample['name'],
                    'phone' => $sample['phone'],
                    'email' => $sample['email'],
                    'owner_id' => $owner->id,
                    'source' => 'manual',
                    'status' => 'active',
                ]
            );

            $contact->tags()->sync(
                collect($sample['tags'])->mapWithKeys(fn ($id) => [$id => ['tenant_id' => $tenant->id]])->all()
            );
        }
    }
}
