<?php

namespace App\Enums;

enum AppealStatus: string
{
    case New = 'new';
    case Answered = 'answered';
    case Closed = 'closed';
}
