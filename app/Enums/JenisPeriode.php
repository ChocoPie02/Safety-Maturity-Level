<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum JenisPeriode: string implements HasDescription, HasLabel
{
    case Penuh = 'penuh';
    case Sebagian = 'sebagian';

    public function getLabel(): string
    {
        return $this === self::Penuh ? 'Penuh' : 'Sebagian';
    }

    public function getDescription(): string
    {
        return $this === self::Penuh ? 'Keempat indikator, 194 item. Paling lama tiap 3 tahun.'
            : 'Hanya indikator yang dipilih. Indikator lain memakai hasil penilaian penuh terakhir.';
    }
}
