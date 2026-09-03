<?php

namespace App\Actions\Support;

use App\Actions\Audit\LogActivityAction;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class CreateSupportTicketAction
{
    public function __construct(
        private readonly LogActivityAction $audit,
    ) {}

    public function execute(User $actor, array $data): SupportTicket
    {
        if (! $actor->tenant_id) {
            throw ValidationException::withMessages([
                'subject' => [__('support.no_tenant')],
            ]);
        }

        $ticket = SupportTicket::query()->create([
            'tenant_id' => $actor->tenant_id,
            'user_id' => $actor->id,
            'subject' => $data['subject'],
            'body' => $data['body'],
            'status' => 'open',
        ]);

        $this->audit->execute(
            'support.ticket_created',
            $ticket,
            ['subject' => $ticket->subject],
            $actor,
            $actor->tenant_id,
        );

        return $ticket;
    }
}
