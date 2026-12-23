<?php

namespace App\Builder;

use App\Livewire\Builder\Pertanyaan;
use App\Models\Kuesioner;

class BagianPertanyaan implements JenisBagian
{
    public function kunci(): string
    {
        return 'pertanyaan';
    }

    public function judul(): string
    {
        return 'Pertanyaan';
    }

    public function keterangan(): string
    {
        return 'Pertanyaan, jenis jawaban, dan urutannya.';
    }

    public function bisaDilepas(): bool
    {
        return false;
    }

    public function ringkasan(Kuesioner $k): string
    {
        return $k->pertanyaan()->count().' pertanyaan';
    }

    public function bawaan(): array
    {
        return [];
    }

    public function layar(): string
    {
        return Pertanyaan::class;
    }
}
