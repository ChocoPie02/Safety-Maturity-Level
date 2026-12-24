<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

enum JenisPertanyaan: string implements HasLabel
{
    case Skala = 'skala';
    case Tunggal = 'tunggal';
    case Ganda = 'ganda';
    case YaTidak = 'ya_tidak';
    case Angka = 'angka';
    case Tanggal = 'tanggal';
    case Teks = 'teks';
    case Paragraf = 'paragraf';

    public const LABEL_SKALA = ['Sangat tidak setuju', 'Tidak setuju', 'Netral', 'Setuju', 'Sangat setuju'];

    public function getLabel(): string
    {
        return match ($this) {
            self::Skala => 'Skala 1-5',
            self::Tunggal => 'Pilihan tunggal',
            self::Ganda => 'Pilihan ganda',
            self::YaTidak => 'Ya atau tidak',
            self::Angka => 'Angka',
            self::Tanggal => 'Tanggal',
            self::Teks => 'Teks pendek',
            self::Paragraf => 'Teks panjang',
        };
    }

    /** Bisa dirata-ratakan. */
    public function berangka(): bool
    {
        return in_array($this, [self::Skala, self::Angka], true);
    }

    public function berpilihan(): bool
    {
        return in_array($this, [self::Skala, self::Tunggal, self::Ganda, self::YaTidak], true);
    }

    /**
     * Nilai yang disimpan => tulisan yang dilihat responden.
     *
     * @param  array<string, mixed>  $opsi
     * @return array<string, string>
     */
    public function pilihan(array $opsi): array
    {
        $hasil = match ($this) {
            self::Skala => array_combine(['1', '2', '3', '4', '5'], array_replace(self::LABEL_SKALA, array_filter($opsi['label_skala'] ?? [], filled(...)))),
            self::YaTidak => ['ya' => 'Ya', 'tidak' => 'Tidak'],
            self::Tunggal, self::Ganda => array_column($opsi['pilihan'] ?? [], 'label', 'kunci'),
            default => [],
        };

        return array_map(strval(...), $hasil);
    }

    /**
     * Memeriksa jawaban dan mengubahnya ke bentuk yang disimpan. Null berarti tidak sah.
     *
     * @param  array<string, mixed>  $opsi
     */
    public function rapikan(mixed $nilai, array $opsi): ?string
    {
        if ($this === self::Ganda) {
            if (! is_array($nilai) || ! $nilai) {
                return null;
            }
            // Urutan mengikuti kuesioner, dan nilai di luar pilihan ditolak.
            $sah = array_values(array_intersect(array_map(strval(...), array_keys($this->pilihan($opsi))), array_filter($nilai, is_string(...))));

            return count($sah) === count($nilai) ? json_encode($sah, JSON_THROW_ON_ERROR) : null;
        }
        if (! is_string($nilai) && ! is_int($nilai) && ! is_float($nilai)) {
            return null;
        }
        $x = trim((string) $nilai);

        return match ($this) {
            self::Skala, self::Tunggal, self::YaTidak => array_key_exists($x, $this->pilihan($opsi)) ? $x : null,
            self::Angka => $this->angka($x, $opsi),
            self::Tanggal => $this->tanggal($x),
            self::Teks => $x !== '' && Str::length($x) <= 255 ? $x : null,
            self::Paragraf => $x !== '' && Str::length($x) <= 2000 ? $x : null,
        };
    }

    /** @param array<string, mixed> $opsi */
    public function tampilkan(string $simpan, array $opsi): string
    {
        $pilihan = $this->pilihan($opsi);

        return match ($this) {
            self::Skala => $simpan.' - '.($pilihan[$simpan] ?? ''),
            self::Tunggal, self::YaTidak => $pilihan[$simpan] ?? $simpan,
            self::Ganda => implode(', ', array_map(fn (string $x) => $pilihan[$x] ?? $x, (array) json_decode($simpan, true))),
            self::Tanggal => Carbon::parse($simpan)->translatedFormat('j F Y'),
            self::Angka => str_replace('.', ',', $simpan),
            default => $simpan,
        };
    }

    /** @param array<string, mixed> $opsi */
    private function angka(string $x, array $opsi): ?string
    {
        if (! preg_match('/^-?\d{1,12}(\.\d{1,4})?$/', $x)) {
            return null;
        }
        $min = $opsi['min'] ?? null;
        $maks = $opsi['maks'] ?? null;

        return (is_numeric($min) && (float) $x < (float) $min) || (is_numeric($maks) && (float) $x > (float) $maks) ? null : $x;
    }

    private function tanggal(string $x): ?string
    {
        try {
            return Carbon::createFromFormat('!Y-m-d', $x)?->format('Y-m-d') === $x ? $x : null;
        } catch (Throwable) {
            return null;
        }
    }
}
