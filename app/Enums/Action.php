<?php

namespace App\Enums;

enum Action: string
{
    case View = 'view';
    case Add = 'add';
    case Edit = 'edit';
    case Delete = 'delete';

    public function label(): string
    {
        return match ($this) {
            self::View => 'Podgląd',
            self::Add => 'Dodawanie',
            self::Edit => 'Edycja',
            self::Delete => 'Usuwanie',
        };
    }
}
