<?php

namespace App\Actions\WhatsApp;

use App\Enums\ChannelStatus;
use App\Models\Channel;
use App\Models\ChannelCredential;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateWhatsAppChannelAction
{
    public function execute(Tenant $tenant, array $data): Channel
    {
        return DB::transaction(function () use ($tenant, $data) {
            $channel = Channel::query()->create([
                'tenant_id' => $tenant->id,
                'provider' => $data['provider'] ?? 'meta_cloud',
                'phone_number_id' => $data['phone_number_id'] ?? null,
                'business_account_id' => $data['business_account_id'] ?? null,
                'display_phone' => $data['display_phone'] ?? null,
                'verify_token' => $data['verify_token'] ?? Str::random(32),
                'status' => ChannelStatus::Connected,
                'connected_at' => now(),
            ]);

            if (! empty($data['access_token'])) {
                $credential = new ChannelCredential([
                    'channel_id' => $channel->id,
                    'credential_metadata' => $data['credential_metadata'] ?? null,
                ]);
                $credential->storeAccessToken($data['access_token']);
                $credential->save();
            }

            return $channel->load('credentials');
        });
    }
}
