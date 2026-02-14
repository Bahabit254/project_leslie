<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case MPESA = 'mpesa';
    case CREDIT_CARD = 'credit_card';
    case COD = 'COD';
}