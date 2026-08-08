<?php

namespace App\Enums;

enum MilestoneStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case Completed = 'completed';
}
