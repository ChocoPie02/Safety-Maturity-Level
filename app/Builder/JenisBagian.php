<?php

namespace App\Builder;

use App\Models\Kuesioner;
use Livewire\Component;

/** Satu jenis bagian di Builder. Bagian baru cukup dibuat sebagai kelas lain lalu didaftarkan di DaftarBagian. */
interface JenisBagian
{
    public function kunci(): string;

    public function judul(): string;

    public function keterangan(): string;

    public function bisaDilepas(): bool;

    /** Tulisan singkat di bawah nama bagian. */
    public function ringkasan(Kuesioner $k): string;

    /**
     * Isi awal saat bagian dipasang.
     *
     * @return array<string, mixed>
     */
    public function bawaan(): array;

    /** @return class-string<Component> layar pengaturannya */
    public function layar(): string;
}
