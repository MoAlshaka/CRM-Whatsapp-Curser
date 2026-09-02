<?php

namespace Database\Seeders;

use App\Actions\Leads\CreateLeadAction;
use App\Actions\Pipelines\CreateDefaultPipelineAction;
use App\Models\Contact;
use App\Models\Pipeline;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoLeadSeeder extends Seeder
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

        $pipeline = Pipeline::query()->where('tenant_id', $tenant->id)->where('is_default', true)->first();

        if (! $pipeline) {
            $pipeline = app(CreateDefaultPipelineAction::class)->execute($tenant);
        }

        $firstStage = $pipeline->stages()->orderBy('sort_order')->first();
        $qualifiedStage = $pipeline->stages()->where('sort_order', 3)->first() ?? $firstStage;

        if (! $firstStage) {
            return;
        }

        $contacts = Contact::query()->where('tenant_id', $tenant->id)->get();
        $action = app(CreateLeadAction::class);

        foreach ($contacts as $index => $contact) {
            $stage = $index === 0 ? $firstStage : ($qualifiedStage ?? $firstStage);

            $exists = \App\Models\Lead::query()
                ->where('tenant_id', $tenant->id)
                ->where('contact_id', $contact->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $action->execute([
                'contact_id' => $contact->id,
                'pipeline_id' => $pipeline->id,
                'stage_id' => $stage->id,
                'owner_id' => $owner->id,
                'source' => $index === 0 ? 'whatsapp' : 'manual',
                'value' => $index === 0 ? 5000 : 12000,
            ], $owner);
        }
    }
}
