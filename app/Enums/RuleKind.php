<?php

namespace App\Enums;

enum RuleKind: string
{
    case Always = 'always';
    case Never = 'never';
}
