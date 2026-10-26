<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Ready = 'ready';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function isTerminal(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled, self::Returned], true);
    }

    /**
     * @return array<int, self>
     */
    public static function fulfillmentFlow(): array
    {
        return [
            self::Pending,
            self::Confirmed,
            self::Processing,
            self::Ready,
            self::OutForDelivery,
            self::Delivered,
        ];
    }
}
