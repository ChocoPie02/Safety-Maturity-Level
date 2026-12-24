<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PeranTim: string implements HasLabel
{
    case Ketua = 'ketua';
    case Auditor = 'auditor';
    case PerwakilanPekerja = 'perwakilan_pekerja';
    case Anggota = 'anggota';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ketua => 'Ketua tim',
            self::Auditor => 'Auditor internal SMKP',
            self::PerwakilanPekerja => 'Perwakilan pekerja',
            self::Anggota => 'Anggota',
        };
    }
}
