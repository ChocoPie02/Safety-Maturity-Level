<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Alasan menilai ulang sebelum tiga tahun. */
enum PemicuPenilaian: string implements HasLabel
{
    case Manajemen = 'manajemen';
    case Karyawan = 'karyawan';
    case Proses = 'proses';
    case Fatal = 'fatal';

    public function getLabel(): string
    {
        return match ($this) {
            self::Manajemen => 'Pergantian manajemen puncak',
            self::Karyawan => 'Pergantian karyawan di atas 30%',
            self::Proses => 'Perubahan proses utama',
            self::Fatal => 'Kecelakaan berakibat mati',
        };
    }
}
