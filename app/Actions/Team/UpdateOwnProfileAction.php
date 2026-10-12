<?php

namespace App\Actions\Team;

use App\Actions\Audit\LogActivityAction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class UpdateOwnProfileAction
{
    public function execute(User $actor, array $data): User
    {
        $email = strtolower(trim((string) ($data['email'] ?? $actor->email)));

        $taken = User::query()
            ->where('tenant_id', $actor->tenant_id)
            ->where('email', $email)
            ->whereKeyNot($actor->id)
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'email' => [__('team.duplicate_email')],
            ]);
        }

        $payload = [
            'name' => $data['name'],
            'email' => $email,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $actor->fill($payload)->save();

        app(LogActivityAction::class)->execute(
            'team.profile_updated',
            $actor,
            ['email' => $email],
            $actor,
            (int) $actor->tenant_id,
        );

        return $actor->fresh();
    }
}
