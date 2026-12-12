<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case PAID = 'paid';
    case VOID = 'void';
}
