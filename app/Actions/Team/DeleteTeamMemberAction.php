<?php

namespace App\Actions\Team;

use App\Actions\Audit\LogActivityAction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class DeleteTeamMemberAction
{
    public function execute(User $member, User $actor): void
    {
        if ((int) $member->tenant_id !== (int) $actor->tenant_id) {
            abort(403);
        }

        if ($member->is_tenant_owner || $member->id === $actor->id) {
            throw ValidationException::withMessages([
                'member' => [__('team.cannot_delete_owner')],
            ]);
        }

        app(LogActivityAction::class)->execute(
            'team.member_deleted',
            $member,
            ['email' => $member->email],
            $actor,
            (int) $actor->tenant_id,
        );

        $member->delete();
    }
}
