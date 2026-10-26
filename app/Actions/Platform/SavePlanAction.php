<?php

namespace App\Actions\Platform;

use App\Actions\Audit\LogActivityAction;
use App\Models\Plan;
use Illuminate\Support\Str;

final class SavePlanAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?Plan $plan = null): Plan
    {
        $payload = [
            'name' => trim((string) $data['name']),
            'price_monthly' => $data['price_monthly'],
            'price_yearly' => $data['price_yearly'],
            'currency' => strtoupper((string) ($data['currency'] ?: 'EGP')),
            'users_limit' => (int) $data['users_limit'],
            'contacts_limit' => (int) $data['contacts_limit'],
            'messages_limit' => (int) $data['messages_limit'],
            'channels_limit' => (int) $data['channels_limit'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        if ($plan) {
            $plan->fill($payload)->save();
            $saved = $plan->fresh();
            app(LogActivityAction::class)->execute('plan.updated', $saved, ['name' => $saved->name]);

            return $saved;
        }

        $payload['slug'] = $this->uniqueSlug($payload['name']);
        $payload['sort_order'] = ((int) Plan::query()->max('sort_order')) + 1;
        $payload['storage_limit_mb'] = 512;
        $payload['automation_limit'] = 10;
        $payload['quick_replies_limit'] = 50;

        $saved = Plan::query()->create($payload);
        app(LogActivityAction::class)->execute('plan.created', $saved, ['name' => $saved->name]);

        return $saved;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        $suffix = 2;

        while (Plan::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
