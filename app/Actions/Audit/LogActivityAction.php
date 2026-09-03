<?php

namespace App\Actions\Audit;

use App\Models\ActivityLog;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class LogActivityAction
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function execute(
        string $action,
        ?Model $subject = null,
        array $properties = [],
        ?Model $actor = null,
        ?int $tenantId = null,
    ): ActivityLog {
        $actor ??= Auth::guard('platform')->user() ?? Auth::guard('web')->user();

        if ($tenantId === null && $subject instanceof Tenant) {
            $tenantId = (int) $subject->getKey();
        }

        if ($tenantId === null && $subject && method_exists($subject, 'getAttribute') && $subject->getAttribute('tenant_id')) {
            $tenantId = (int) $subject->getAttribute('tenant_id');
        }

        if ($tenantId === null && $actor && method_exists($actor, 'getAttribute') && $actor->getAttribute('tenant_id')) {
            $tenantId = (int) $actor->getAttribute('tenant_id');
        }

        return ActivityLog::query()->create([
            'tenant_id' => $tenantId,
            'actor_type' => $actor ? $actor->getMorphClass() : null,
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => request()?->ip(),
        ]);
    }
}
