<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Cara satu item SML dinilai. */
enum Metode: string implements HasLabel
{
    case Kuesioner = 'KS';
    case Fgd = 'FGD';
    case Wawancara = 'WWC';
    case Observasi = 'OBS';
    case Pengujian = 'PJ';
    case Analisa = 'ANL';
    case Dokumen = 'TD';

    public function getLabel(): string
    {
        return match ($this) {
            self::Kuesioner => 'Kuesioner',
            self::Fgd => 'FGD',
            self::Wawancara => 'Wawancara',
            self::Observasi => 'Observasi',
            self::Pengujian => 'Pengujian',
            self::Analisa => 'Analisa',
            self::Dokumen => 'Tinjauan dokumen',
        };
    }

    public function berpertanyaan(): bool
    {
        return in_array($this, [self::Kuesioner, self::Fgd, self::Wawancara], true);
    }
}
