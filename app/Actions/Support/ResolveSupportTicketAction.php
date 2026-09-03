<?php

namespace App\Actions\Support;

use App\Actions\Audit\LogActivityAction;
use App\Models\PlatformUser;
use App\Models\SupportTicket;

final class ResolveSupportTicketAction
{
    public function __construct(
        private readonly LogActivityAction $audit,
    ) {}

    public function execute(SupportTicket $ticket, PlatformUser $actor): SupportTicket
    {
        $ticket->forceFill([
            'status' => 'resolved',
            'resolved_at' => now(),
        ])->save();

        $this->audit->execute(
            'support.ticket_resolved',
            $ticket,
            ['subject' => $ticket->subject],
            $actor,
            $ticket->tenant_id,
        );

        return $ticket->fresh();
    }
}
