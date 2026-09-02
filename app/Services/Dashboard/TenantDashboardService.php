<?php

namespace App\Services\Dashboard;

use App\Enums\ConversationStatus;
use App\Enums\OrderStatus;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Tenant;
use App\Services\TenantSettingsService;

final class TenantDashboardService
{
    public function __construct(
        private readonly TenantSettingsService $settings,
    ) {}

    /**
     * @return array{
     *     total_leads: int,
     *     open_leads: int,
     *     open_conversations: int,
     *     total_orders: int,
     *     delivered_orders: int,
     *     revenue: string,
     *     revenue_raw: float
     * }
     */
    public function kpis(Tenant $tenant): array
    {
        $totalLeads = Lead::query()->where('tenant_id', $tenant->id)->count();
        $openLeads = Lead::query()->where('tenant_id', $tenant->id)->where('status', 'open')->count();

        $openConversations = Conversation::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', [ConversationStatus::Open, ConversationStatus::Pending])
            ->count();

        $totalOrders = Order::query()->where('tenant_id', $tenant->id)->count();
        $deliveredOrders = Order::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', OrderStatus::Delivered)
            ->count();

        $revenueRaw = (float) Order::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', OrderStatus::Delivered)
            ->sum('grand_total');

        return [
            'total_leads' => $totalLeads,
            'open_leads' => $openLeads,
            'open_conversations' => $openConversations,
            'total_orders' => $totalOrders,
            'delivered_orders' => $deliveredOrders,
            'revenue_raw' => $revenueRaw,
            'revenue' => $this->settings->formatMoney($tenant, $revenueRaw),
        ];
    }
}
