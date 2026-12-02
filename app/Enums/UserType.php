<?php

namespace App\Enums;

enum UserType: string
{
    case Owner = 'owner';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Owner => '店長',
            self::Staff => 'スタッフ',
        };
    }
}
