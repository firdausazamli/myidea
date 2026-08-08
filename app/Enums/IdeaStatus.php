<?php

namespace App\Enums;

enum IdeaStatus: string
{
    case Raw = 'raw';
    case Considering = 'considering';
    case Approved = 'approved';
    case Archived = 'archived';
}
