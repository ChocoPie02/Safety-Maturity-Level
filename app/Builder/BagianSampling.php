<?php

namespace App\Builder;

use App\Livewire\Builder\Sampling;
use App\Models\Kuesioner;

/** Isi: kelompok [{kelompok, cara, nilai}]. Kelompoknya mengikuti bagian Jabatan. */
class BagianSampling implements JenisBagian
{
    public function kunci(): string
    {
        return 'sampling';
    }

    public function judul(): string
    {
        return 'Sampling';
    }

    public function keterangan(): string
    {
        return 'Berapa orang dari tiap kelompok yang diharapkan mengisi.';
    }

    public function bisaDilepas(): bool
    {
        return true;
    }

    public function ringkasan(Kuesioner $k): string
    {
        $cara = array_unique(array_map(fn (array $g) => $g['cara']->getLabel(), Sampling::susunan($k)));

        return implode(', ', $cara);
    }

    public function bawaan(): array
    {
        return ['kelompok' => []];
    }

    public function layar(): string
    {
        return Sampling::class;
    }
}
