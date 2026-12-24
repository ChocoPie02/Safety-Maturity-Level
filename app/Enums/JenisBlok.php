<?php

namespace App\Enums;

use App\Models\Kuesioner;
use App\Models\Pertanyaan;
use Filament\Support\Contracts\HasLabel;

/** Blok siap pakai untuk dashboard satu kuesioner. */
enum JenisBlok: string implements HasLabel
{
    case Angka = 'angka';
    case Batang = 'batang';
    case Sebaran = 'sebaran';
    case Radar = 'radar';
    case Tren = 'tren';
    case Terlemah = 'terlemah';
    case Tabel = 'tabel';
    case Teks = 'teks';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

    public function keterangan(): string
    {
        return match ($this) {
            self::Angka => 'Satu angka: jumlah jawaban, rata-rata, atau persen.',
            self::Batang => 'Rata-rata tiap pertanyaan, site, departemen, atau kelompok.',
            self::Sebaran => 'Berapa orang memilih tiap jawaban.',
            self::Radar => 'Rata-rata tiap bagian kuesioner. Perlu paling sedikit 3 bagian berskala.',
            self::Tren => 'Perubahan dari bulan ke bulan atau dari periode ke periode.',
            self::Terlemah => 'Pertanyaan berskala dengan nilai paling rendah.',
            self::Tabel => 'Jumlah jawaban dan rata-rata tiap site, departemen, atau kelompok.',
            self::Teks => 'Judul dan catatan Anda sendiri.',
        };
    }

    /** Hanya blok yang cocok dengan pertanyaannya yang ditawarkan. */
    public function cocok(Kuesioner $k): bool
    {
        $jenis = fn (callable $f): bool => $k->pertanyaan()->contains(fn (Pertanyaan $p) => $f($p->jenis()));

        return match ($this) {
            self::Sebaran => $jenis(fn (JenisPertanyaan $j) => $j->berpilihan()),
            self::Batang => $jenis(fn (JenisPertanyaan $j) => $j->berangka()),
            self::Terlemah => $jenis(fn (JenisPertanyaan $j) => $j === JenisPertanyaan::Skala),
            self::Radar => $k->sections->filter(fn ($b) => $b->fields->contains(fn (Pertanyaan $p) => $p->jenis() === JenisPertanyaan::Skala))->count() > 2,
            default => true,
        };
    }
}
