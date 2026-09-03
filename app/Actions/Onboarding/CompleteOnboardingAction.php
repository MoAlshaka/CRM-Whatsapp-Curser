<?php

namespace App\Actions\Onboarding;

use App\Actions\Audit\LogActivityAction;
use App\Models\Tenant;
use App\Models\User;

final class CompleteOnboardingAction
{
    public function __construct(
        private readonly LogActivityAction $audit,
    ) {}

    public function execute(Tenant $tenant, User $actor): Tenant
    {
        $tenant->forceFill(['onboarding_completed_at' => now()])->save();

        $this->audit->execute(
            'onboarding.completed',
            $tenant,
            [],
            $actor,
            $tenant->id,
        );

        return $tenant->fresh();
    }
}
