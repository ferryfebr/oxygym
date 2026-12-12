<?php

namespace App\Enums;

enum PtSessionStatus: string
{
    case SCHEDULED = 'scheduled';
    case DONE = 'done';
    case CANCELLED = 'cancelled';
    case NO_SHOW = 'no_show';
}
