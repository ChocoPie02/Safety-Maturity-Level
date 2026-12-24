<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** Cara menghitung target sampel. Rumus bebas sengaja tidak ada, supaya hasilnya selalu bisa dijelaskan ke auditor. */
enum CaraSampel: string implements HasLabel
{
    case Slovin = 'slovin';
    case Semua = 'semua';
    case Persen = 'persen';
    case Tetap = 'tetap';
    case Tanpa = 'tanpa';

    public function getLabel(): string
    {
        return match ($this) {
            self::Slovin => 'Rumus Slovin',
            self::Semua => 'Semua orang',
            self::Persen => 'Persentase karyawan',
            self::Tetap => 'Jumlah tetap',
            self::Tanpa => 'Tanpa target',
        };
    }

    /** @return array{string, string}|null nama dan satuan angkanya; null jika cara ini tidak memakai angka */
    public function isian(): ?array
    {
        return match ($this) {
            self::Slovin => ['Batas kesalahan', '%'],
            self::Persen => ['Bagian dari karyawan', '%'],
            self::Tetap => ['Jumlah orang', 'orang'],
            default => null,
        };
    }

    public function nilaiBawaan(): ?float
    {
        return match ($this) {
            self::Slovin => 5.0,
            self::Persen => 50.0,
            self::Tetap => 30.0,
            default => null,
        };
    }

    /** Batas angka yang diterima. */
    public function sah(?float $nilai): bool
    {
        return match ($this) {
            self::Slovin => $nilai !== null && $nilai >= 1 && $nilai <= 20,
            self::Persen => $nilai !== null && $nilai > 0 && $nilai <= 100,
            self::Tetap => $nilai !== null && $nilai >= 1 && $nilai <= 100000 && floor($nilai) === $nilai,
            default => true,
        };
    }
}
