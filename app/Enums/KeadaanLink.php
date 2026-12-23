<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum KeadaanLink: string implements HasColor, HasLabel
{
    case Terbuka = 'terbuka';
    case BelumDibuka = 'belum_dibuka';
    case Ditutup = 'ditutup';
    case Penuh = 'penuh';

    public function getLabel(): string
    {
        return match ($this) {
            self::Terbuka => 'Terbuka',
            self::BelumDibuka => 'Belum dibuka',
            self::Ditutup => 'Ditutup',
            self::Penuh => 'Penuh',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Terbuka => 'success',
            self::BelumDibuka => 'warning',
            self::Ditutup, self::Penuh => 'gray',
        };
    }

    /** @return array{judul: string, isi: string} */
    public function pesan(): array
    {
        return match ($this) {
            self::BelumDibuka => ['judul' => 'Kuesioner belum dibuka', 'isi' => 'Link ini belum bisa dipakai. Coba lagi nanti atau tanyakan jadwalnya ke tim HSE di site Anda.'],
            self::Penuh => ['judul' => 'Kuesioner sudah penuh', 'isi' => 'Jumlah jawaban untuk link ini sudah tercapai. Terima kasih atas kesediaan Anda.'],
            default => ['judul' => 'Link ini tidak aktif', 'isi' => 'Kuesioner sudah ditutup atau alamatnya salah. Minta link terbaru dari tim HSE di site Anda.'],
        };
    }
}
