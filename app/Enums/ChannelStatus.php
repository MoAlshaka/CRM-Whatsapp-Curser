<?php

namespace App\Enums;

enum ChannelStatus: string
{
    case Pending = 'pending';
    case Connected = 'connected';
    case Disconnected = 'disconnected';
}
