<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Kuncinya sama dengan kelompok bawaan di Builder. */
enum KelompokSasaran: string implements HasLabel
{
    case Management = 'management';
    case Pengawas = 'pengawas';
    case Pekerja = 'pekerja';
    case Umum = 'umum';

    public function getLabel(): string
    {
        return match ($this) {
            self::Management => 'Management',
            self::Pengawas => 'Pengawas',
            self::Pekerja => 'Pekerja',
            self::Umum => 'Umum',
        };
    }
}
