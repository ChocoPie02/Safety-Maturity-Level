<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StatusProgram: string implements HasLabel
{
    case Belum = 'belum';
    case Berjalan = 'berjalan';
    case Selesai = 'selesai';

    public function getLabel(): string
    {
        return match ($this) {
            self::Belum => 'Belum dimulai',
            self::Berjalan => 'Berjalan',
            self::Selesai => 'Selesai',
        };
    }
}
