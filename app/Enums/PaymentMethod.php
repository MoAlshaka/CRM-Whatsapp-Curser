<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Online = 'online';
    case BankTransfer = 'bank_transfer';
    case Manual = 'manual';
}
