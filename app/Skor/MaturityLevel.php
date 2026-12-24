<?php

namespace App\Skor;

use Filament\Support\Contracts\HasLabel;

/** Lima kategori kematangan. Batas dan warnanya hanya ditulis di sini. */
enum MaturityLevel: int implements HasLabel
{
    case Dasar = 1;
    case Reaktif = 2;
    case Terencana = 3;
    case Proaktif = 4;
    case Resilient = 5;

    /** @param float $persen sudah dibulatkan dua angka, supaya angka dan kategorinya selalu cocok */
    public static function dari(float $persen): self
    {
        return match (true) {
            $persen >= 90 => self::Resilient,
            $persen >= 80 => self::Proaktif,
            $persen >= 70 => self::Terencana,
            $persen >= 50 => self::Reaktif,
            default => self::Dasar,
        };
    }

    public function getLabel(): string
    {
        return $this->name;
    }

    public function batas(): string
    {
        return match ($this) {
            self::Dasar => 'di bawah 50,00',
            self::Reaktif => '50,00 sampai 69,99',
            self::Terencana => '70,00 sampai 79,99',
            self::Proaktif => '80,00 sampai 89,99',
            self::Resilient => '90,00 ke atas',
        };
    }

    public function warna(): string
    {
        return match ($this) {
            self::Dasar => '#DC2626',
            self::Reaktif => '#EA580C',
            self::Terencana => '#CA8A04',
            self::Proaktif => '#2563EB',
            self::Resilient => '#16A34A',
        };
    }
}
