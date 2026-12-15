<?php

namespace App\Enums;

enum ServiceAudience: string
{
    case Private = 'particulier';
    case Business = 'zakelijk';

    public function label(): string
    {
        return match ($this) {
            self::Private => 'Particulier',
            self::Business => 'Zakelijk',
        };
    }
}
