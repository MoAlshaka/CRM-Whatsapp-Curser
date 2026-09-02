<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Database\Seeders\DemoTenantSeeder;
use Database\Seeders\PlansSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppWebhookTest extends TestCase
{
    use RefreshDatabase;

    private Channel $channel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RolesAndPermissionsSeeder::class,
            PlansSeeder::class,
            DemoTenantSeeder::class,
        ]);

        $owner = User::query()->where('email', 'owner@demo.local')->firstOrFail();
        set_tenant($owner->tenant);

        $this->channel = Channel::query()->create([
            'tenant_id' => $owner->tenant_id,
            'provider' => 'meta_cloud',
            'phone_number_id' => '123456789',
            'verify_token' => 'test-verify-token',
            'status' => 'connected',
            'connected_at' => now(),
        ]);
    }

    public function test_webhook_verification_succeeds_with_valid_token(): void
    {
        $this->get('/api/v1/webhooks/whatsapp/'.$this->channel->id.'?'.http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'test-verify-token',
            'hub_challenge' => 'challenge-token',
        ]))
            ->assertOk()
            ->assertSee('challenge-token');
    }

    public function test_webhook_verification_fails_with_invalid_token(): void
    {
        $this->get('/api/v1/webhooks/whatsapp/'.$this->channel->id.'?'.http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'wrong-token',
            'hub_challenge' => 'challenge-token',
        ]))->assertForbidden();
    }

    public function test_incoming_webhook_creates_contact_conversation_and_message(): void
    {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'contacts' => [[
                            'profile' => ['name' => 'Webhook Customer'],
                            'wa_id' => '201012345678',
                        ]],
                        'messages' => [[
                            'from' => '201012345678',
                            'id' => 'wamid.test123',
                            'timestamp' => (string) now()->timestamp,
                            'type' => 'text',
                            'text' => ['body' => 'Hello from WhatsApp'],
                        ]],
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/v1/webhooks/whatsapp/'.$this->channel->id, $payload)
            ->assertOk();

        $this->assertDatabaseHas('contacts', [
            'tenant_id' => $this->channel->tenant_id,
            'name' => 'Webhook Customer',
            'source' => 'whatsapp',
        ]);

        $contact = Contact::query()->where('name', 'Webhook Customer')->firstOrFail();

        $this->assertDatabaseHas('conversations', [
            'tenant_id' => $this->channel->tenant_id,
            'channel_id' => $this->channel->id,
            'contact_id' => $contact->id,
        ]);

        $this->assertDatabaseHas('messages', [
            'tenant_id' => $this->channel->tenant_id,
            'provider_message_id' => 'wamid.test123',
            'body' => 'Hello from WhatsApp',
            'direction' => 'inbound',
        ]);
    }

    public function test_duplicate_webhook_does_not_create_duplicate_message(): void
    {
        $payload = [
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'from' => '2010555666777',
                            'id' => 'wamid.duplicate',
                            'timestamp' => (string) now()->timestamp,
                            'type' => 'text',
                            'text' => ['body' => 'Duplicate test'],
                        ]],
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/v1/webhooks/whatsapp/'.$this->channel->id, $payload)->assertOk();
        $this->postJson('/api/v1/webhooks/whatsapp/'.$this->channel->id, $payload)->assertOk();

        $this->assertSame(1, Message::query()->where('provider_message_id', 'wamid.duplicate')->count());
    }
}
