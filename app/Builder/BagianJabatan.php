<?php

namespace App\Builder;

use App\Livewire\Builder\Jabatan;
use App\Models\Kuesioner;

/** Isi: kelompok [{kunci, nama}] dan jabatan [{kunci, nama, kelompok, position_ids[]}]. */
class BagianJabatan implements JenisBagian
{
    public function kunci(): string
    {
        return 'jabatan';
    }

    public function judul(): string
    {
        return 'Jabatan';
    }

    public function keterangan(): string
    {
        return 'Kelompok dan jabatan yang berlaku di kuesioner ini.';
    }

    public function bisaDilepas(): bool
    {
        return true;
    }

    public function ringkasan(Kuesioner $k): string
    {
        $isi = $k->isiBagian('jabatan') ?? [];

        return count($isi['kelompok'] ?? []).' kelompok, '.count($isi['jabatan'] ?? []).' jabatan';
    }

    public function bawaan(): array
    {
        return [
            'kelompok' => [
                ['kunci' => 'pekerja', 'nama' => 'Pekerja'],
                ['kunci' => 'pengawas', 'nama' => 'Pengawas'],
                ['kunci' => 'management', 'nama' => 'Management'],
            ],
            'jabatan' => [],
        ];
    }

    public function layar(): string
    {
        return Jabatan::class;
    }
}
