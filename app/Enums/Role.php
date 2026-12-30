<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Operator = 'operator';

    public function managesCatalog(): bool
    {
        return $this !== self::Operator;
    }
}
