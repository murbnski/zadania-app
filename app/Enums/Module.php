<?php

namespace App\Enums;

enum Module: string
{
    case Guide = 'guide';
    case Users = 'users';
    case Permissions = 'permissions';

    public function label(): string
    {
        return match ($this) {
            self::Guide => 'Poradnik CMP',
            self::Users => 'Użytkownicy',
            self::Permissions => 'Zarządzanie uprawnieniami',
        };
    }
}
