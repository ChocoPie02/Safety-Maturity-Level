<?php

namespace App\Builder;

use App\Models\Kuesioner;

final class DaftarBagian
{
    private const KELAS = [BagianPertanyaan::class, BagianResponden::class, BagianJabatan::class, BagianSampling::class, BagianDashboard::class];

    /** @return array<string, JenisBagian> */
    public static function semua(): array
    {
        $hasil = [];
        foreach (self::KELAS as $kelas) {
            $b = new $kelas;
            $hasil[$b->kunci()] = $b;
        }

        return $hasil;
    }

    public static function ambil(string $kunci): JenisBagian
    {
        return self::semua()[$kunci];
    }

    /** @return array<string, JenisBagian> */
    public static function terpasang(Kuesioner $k): array
    {
        return array_filter(self::semua(), fn (JenisBagian $b) => ! $b->bisaDilepas() || $k->isiBagian($b->kunci()) !== null);
    }

    /** @return array<string, JenisBagian> */
    public static function belumTerpasang(Kuesioner $k): array
    {
        return array_diff_key(self::semua(), self::terpasang($k));
    }
}
