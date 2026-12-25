<?php

namespace App\Enums;

enum UserRole: string
{
    case Citizen = 'citizen';
    case Staff = 'staff';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Citizen => 'Citizen',
            self::Staff => 'Municipal staff',
            self::Admin => 'Administrator',
        };
    }

    public function isMunicipal(): bool
    {
        return $this !== self::Citizen;
    }
}
