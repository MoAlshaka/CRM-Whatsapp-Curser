<?php

namespace Tests\Feature;

use App\Enums\ConversationStatus;
use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Database\Seeders\DemoContactSeeder;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConversationApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoTenantSeeder::class,
            DemoContactSeeder::class,
        ]);

        $this->owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        set_tenant($this->owner->tenant);

        $channel = Channel::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'provider' => 'meta_cloud',
            'phone_number_id' => '123456789',
            'verify_token' => 'token',
            'status' => 'connected',
            'connected_at' => now(),
        ]);

        $channel->credentials()->create([
            'encrypted_access_token' => encrypt('test-token'),
        ]);

        $contact = Contact::query()->where('tenant_id', $this->owner->tenant_id)->firstOrFail();

        $this->conversation = Conversation::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'channel_id' => $channel->id,
            'contact_id' => $contact->id,
            'status' => ConversationStatus::Open,
            'last_inbound_at' => now()->subHour(),
            'last_message_at' => now()->subHour(),
            'unread_count' => 1,
        ]);

        Message::query()->create([
            'tenant_id' => $this->owner->tenant_id,
            'conversation_id' => $this->conversation->id,
            'direction' => MessageDirection::Inbound,
            'type' => MessageType::Text,
            'body' => 'Inbound hello',
            'status' => MessageStatus::Delivered,
            'sent_at' => now()->subHour(),
        ]);
    }

    public function test_can_list_conversations_via_api(): void
    {
        $token = $this->owner->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.id', $this->conversation->id);
    }

    public function test_can_send_message_within_messaging_window(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messages' => [['id' => 'wamid.sent123']],
            ], 200),
        ]);

        $token = $this->owner->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/conversations/'.$this->conversation->id.'/messages', [
                'body' => 'Reply from API',
            ])
            ->assertCreated()
            ->assertJsonPath('data.body', 'Reply from API')
            ->assertJsonPath('data.direction', 'outbound');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $this->conversation->id,
            'body' => 'Reply from API',
            'direction' => 'outbound',
        ]);
    }

    public function test_cannot_send_message_outside_messaging_window(): void
    {
        $this->conversation->forceFill([
            'last_inbound_at' => now()->subHours(30),
        ])->save();

        $token = $this->owner->createToken('api')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/v1/conversations/'.$this->conversation->id.'/messages', [
                'body' => 'Too late',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);
    }
}
