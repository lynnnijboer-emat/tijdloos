<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ServiceAudience: string implements HasLabel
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

    public function getLabel(): string
    {
        return $this->label();
    }
}
