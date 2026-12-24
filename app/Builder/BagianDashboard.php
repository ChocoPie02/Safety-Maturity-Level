<?php

namespace App\Builder;

use App\Dashboard\Papan;
use App\Livewire\Builder\Dashboard;
use App\Models\Kuesioner;

/** Isi: draf dan terbit, masing-masing {judul, blok[]}. Bentuk bloknya ada di Papan. */
class BagianDashboard implements JenisBagian
{
    public function kunci(): string
    {
        return 'dashboard';
    }

    public function judul(): string
    {
        return 'Dashboard';
    }

    public function keterangan(): string
    {
        return 'Angka dan grafik yang dilihat pembaca dashboard dari kuesioner ini.';
    }

    public function bisaDilepas(): bool
    {
        return true;
    }

    public function ringkasan(Kuesioner $k): string
    {
        [$draf, $terbit] = [Papan::isi($k, true), Papan::isi($k)];

        return count($draf['blok'] ?? []).' blok, '.match (true) {
            ! $terbit => 'belum terbit', $draf != $terbit => 'ada perubahan', default => 'sudah terbit',
        };
    }

    public function bawaan(): array
    {
        return ['draf' => ['judul' => 'Dashboard', 'blok' => []], 'terbit' => null];
    }

    public function layar(): string
    {
        return Dashboard::class;
    }
}
