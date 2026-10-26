<?php

namespace App\Actions\Platform;

use App\Actions\Audit\LogActivityAction;
use App\Models\Invoice;
use App\Models\Plan;
use Illuminate\Validation\ValidationException;

final class DeletePlanAction
{
    public function execute(Plan $plan): void
    {
        if ($plan->subscriptions()->exists() || Invoice::query()->where('plan_id', $plan->id)->exists()) {
            throw ValidationException::withMessages([
                'plan' => [__('billing.plan_delete_blocked')],
            ]);
        }

        app(LogActivityAction::class)->execute('plan.deleted', $plan, ['name' => $plan->name]);
        $plan->delete();
    }
}
