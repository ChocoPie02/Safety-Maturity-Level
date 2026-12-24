<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusPeriode: string implements HasColor, HasLabel
{
    case Draf = 'draf';
    case Dibuka = 'dibuka';
    case Ditutup = 'ditutup';
    case Terbit = 'terbit';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Dibuka => 'Dibuka',
            self::Ditutup => 'Ditutup',
            self::Terbit => 'Dipublikasikan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draf => 'gray',
            self::Dibuka => 'success',
            self::Ditutup => 'warning',
            self::Terbit => 'info',
        };
    }
}
