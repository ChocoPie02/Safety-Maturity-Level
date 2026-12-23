<?php

namespace App\Builder;

use App\Livewire\Builder\Responden;
use App\Models\Kuesioner;

/** Isi: kenal (id|tanpa) dan umum [{kunci, label, pilihan[], aktif}]. */
class BagianResponden implements JenisBagian
{
    private const UMUM = [
        ['kelamin', 'Jenis kelamin', ['Laki-laki', 'Perempuan']],
        ['pendidikan', 'Pendidikan terakhir', ['SD', 'SMP', 'SMA/SMK', 'D1-D3', 'S1/D4', 'S2 ke atas']],
        ['masakerja', 'Masa kerja', ['Kurang dari 1 tahun', '1-3 tahun', '3-5 tahun', '5-10 tahun', 'Lebih dari 10 tahun']],
        ['usia', 'Usia', ['Di bawah 21', '21-25', '26-30', '31-35', '36-40', '41-50', 'Di atas 50']],
    ];

    public function kunci(): string
    {
        return 'responden';
    }

    public function judul(): string
    {
        return 'Data responden';
    }

    public function keterangan(): string
    {
        return 'Cara mengenali responden dan data umum yang ditanyakan.';
    }

    public function bisaDilepas(): bool
    {
        return true;
    }

    public function ringkasan(Kuesioner $k): string
    {
        $isi = $k->isiBagian('responden') ?? [];
        $n = count(array_filter($isi['umum'] ?? [], fn (array $u) => $u['aktif']));

        return (($isi['kenal'] ?? '') === 'id' ? 'ID dan nama' : 'Tanpa identitas').($n ? ", $n data umum" : '');
    }

    public function bawaan(): array
    {
        return [
            'kenal' => 'tanpa',
            'umum' => array_map(fn (array $u) => ['kunci' => $u[0], 'label' => $u[1], 'pilihan' => $u[2], 'aktif' => false], self::UMUM),
        ];
    }

    public function layar(): string
    {
        return Responden::class;
    }
}
