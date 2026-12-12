<?php

namespace App\Enums;

enum MembershipStatus: string
{
    case ACTIVE = 'active';
    case FROZEN = 'frozen';
    case VOID = 'void';
}
