<?php

namespace Database\Seeders;

use App\Actions\WhatsApp\CreateWhatsAppChannelAction;
use App\Enums\ConversationStatus;
use App\Enums\MessageDirection;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoWhatsAppSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('slug', 'demo-company')->first()
            ?? Tenant::query()->first();

        if (! $tenant) {
            return;
        }

        set_tenant($tenant);

        $owner = User::query()->where('tenant_id', $tenant->id)->where('is_tenant_owner', true)->first();

        $channel = app(CreateWhatsAppChannelAction::class)->execute($tenant, [
            'phone_number_id' => 'demo-phone-number-id',
            'business_account_id' => 'demo-waba-id',
            'display_phone' => '+20 100 000 0000',
            'verify_token' => 'demo-verify-token',
            'access_token' => 'demo-access-token',
        ]);

        $contacts = Contact::query()->where('tenant_id', $tenant->id)->take(3)->get();

        foreach ($contacts as $index => $contact) {
            $conversation = Conversation::query()->firstOrCreate(
                [
                    'channel_id' => $channel->id,
                    'contact_id' => $contact->id,
                ],
                [
                    'tenant_id' => $tenant->id,
                    'assigned_to' => $owner?->id,
                    'status' => ConversationStatus::Open,
                    'unread_count' => 0,
                ]
            );

            $inboundAt = now()->subHours(2 - $index);

            Message::query()->create([
                'tenant_id' => $tenant->id,
                'conversation_id' => $conversation->id,
                'provider_message_id' => 'demo-inbound-'.$contact->id,
                'direction' => MessageDirection::Inbound,
                'type' => MessageType::Text,
                'body' => 'مرحباً، أريد الاستفسار عن المنتجات.',
                'status' => MessageStatus::Delivered,
                'sent_at' => $inboundAt,
                'delivered_at' => $inboundAt,
            ]);

            Message::query()->create([
                'tenant_id' => $tenant->id,
                'conversation_id' => $conversation->id,
                'provider_message_id' => 'demo-outbound-'.$contact->id,
                'direction' => MessageDirection::Outbound,
                'type' => MessageType::Text,
                'body' => 'أهلاً بك! كيف يمكنني مساعدتك؟',
                'status' => MessageStatus::Sent,
                'sender_id' => $owner?->id,
                'sent_at' => $inboundAt->copy()->addMinutes(5),
            ]);

            $conversation->forceFill([
                'last_message_at' => $inboundAt->copy()->addMinutes(5),
                'last_inbound_at' => $inboundAt,
                'unread_count' => $index === 0 ? 1 : 0,
            ])->save();
        }
    }
}
