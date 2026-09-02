<?php

namespace Tests\Unit;

use App\Enums\ConversationStatus;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Tenant;
use App\Services\WhatsApp\MessagingWindowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingWindowServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_allows_reply_within_24_hours(): void
    {
        $conversation = $this->makeConversation(now()->subHours(2));

        $this->assertTrue(app(MessagingWindowService::class)->canSendFreeformReply($conversation));
    }

    public function test_blocks_reply_after_24_hours(): void
    {
        $conversation = $this->makeConversation(now()->subHours(25));

        $this->assertFalse(app(MessagingWindowService::class)->canSendFreeformReply($conversation));
    }

    public function test_blocks_reply_without_inbound_message(): void
    {
        $conversation = $this->makeConversation(null);

        $this->assertFalse(app(MessagingWindowService::class)->canSendFreeformReply($conversation));
    }

    private function makeConversation(?\Illuminate\Support\Carbon $lastInboundAt): Conversation
    {
        $tenant = Tenant::query()->create([
            'name' => 'Window Test Tenant',
            'slug' => 'window-test',
            'status' => 'active',
        ]);

        $channel = Channel::query()->create([
            'tenant_id' => $tenant->id,
            'provider' => 'meta_cloud',
            'verify_token' => 'token',
            'status' => 'connected',
        ]);

        $contact = Contact::query()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Test',
            'phone' => '01012345678',
            'normalized_phone' => '+201012345678',
            'status' => 'active',
        ]);

        return Conversation::query()->create([
            'tenant_id' => $tenant->id,
            'channel_id' => $channel->id,
            'contact_id' => $contact->id,
            'status' => ConversationStatus::Open,
            'last_inbound_at' => $lastInboundAt,
        ]);
    }
}
