<?php

namespace App\Sampling;

use App\Enums\CaraSampel;
use App\Models\Employee;
use App\Models\Kuesioner;

/**
 * Menghitung target sampel. Target kelompok dibagi menurut jumlah karyawan tiap jabatan, lalu dibulatkan ke atas.
 *
 * @phpstan-type Kelompok array{kunci: string, nama: string, cara: CaraSampel, nilai: float|null, jabatan: list<array{kunci: string, nama: string, karyawan: int, target: int|null}>}
 */
final class Sampel
{
    /** Dipakai jika kuesioner tidak memasang bagian Jabatan. */
    public const SEMUA = 'semua';

    /**
     * @param  array<string, int>  $karyawan  jabatan => jumlah karyawan
     * @return array<string, int|null> null berarti tanpa target
     */
    public static function bagi(CaraSampel $cara, ?float $nilai, array $karyawan): array
    {
        $total = array_sum($karyawan);
        if ($cara === CaraSampel::Tanpa) {
            return array_map(fn () => null, $karyawan);
        }
        if ($total === 0) {
            return array_map(fn () => 0, $karyawan);
        }
        $e = (float) $nilai / 100;
        $target = match ($cara) {
            CaraSampel::Slovin => $total / (1 + $total * $e * $e),
            CaraSampel::Semua => $total,
            CaraSampel::Persen => $total * $e,
            CaraSampel::Tetap => min((float) $nilai, $total),
        };

        // Pembulatan enam angka membuang sisa hitungan komputer, supaya 30,0000000001 tidak menjadi 31.
        return array_map(fn (int $n): int => $n === 0 ? 0 : max(1, min($n, (int) ceil(round($target * $n / $total, 6)))), $karyawan);
    }

    /**
     * Susunan sampel satu kuesioner untuk satu site, dengan jumlah karyawan aktif saat ini.
     *
     * @return list<Kelompok>
     */
    public static function untuk(Kuesioner $k, int $siteId): array
    {
        $aktif = Employee::query()->where('site_id', $siteId)->where('is_active', true);
        $perJabatan = (clone $aktif)->groupBy('position_id')->selectRaw('position_id, count(*) as n')->pluck('n', 'position_id')->map(fn (mixed $n): int => (int) $n);
        $jabatan = $k->isiBagian('jabatan');
        $aturan = array_column($k->isiBagian('sampling')['kelompok'] ?? [], null, 'kelompok');

        $hasil = [];
        foreach ($jabatan['kelompok'] ?? [['kunci' => self::SEMUA, 'nama' => 'Semua karyawan']] as $g) {
            $cara = CaraSampel::from($aturan[$g['kunci']]['cara'] ?? CaraSampel::Slovin->value);
            $baris = $jabatan === null
                ? [['kunci' => self::SEMUA, 'nama' => 'Semua jabatan', 'karyawan' => $aktif->count()]]
                : array_values(array_map(
                    fn (array $j) => ['kunci' => $j['kunci'], 'nama' => $j['nama'], 'karyawan' => (int) $perJabatan->only($j['position_ids'])->sum()],
                    array_filter($jabatan['jabatan'], fn (array $j) => $j['kelompok'] === $g['kunci']),
                ));
            $nilai = isset($aturan[$g['kunci']]) ? ($aturan[$g['kunci']]['nilai'] ?? null) : $cara->nilaiBawaan();
            $hasil[] = self::lengkapi(['kunci' => $g['kunci'], 'nama' => $g['nama'], 'cara' => $cara, 'nilai' => $nilai === null ? null : (float) $nilai, 'jabatan' => $baris]);
        }

        return $hasil;
    }

    /**
     * @param  array{kunci: string, nama: string, cara: CaraSampel, nilai: float|null, jabatan: list<array{kunci: string, nama: string, karyawan: int}>}  $kelompok
     * @return Kelompok
     */
    public static function lengkapi(array $kelompok): array
    {
        $target = self::bagi($kelompok['cara'], $kelompok['nilai'], array_column($kelompok['jabatan'], 'karyawan', 'kunci'));
        $kelompok['jabatan'] = array_map(fn (array $j) => ['kunci' => $j['kunci'], 'nama' => $j['nama'], 'karyawan' => $j['karyawan'], 'target' => $target[$j['kunci']]], $kelompok['jabatan']);

        return $kelompok;
    }

    /** Karyawan aktif yang jabatannya belum dipasangkan di Builder, jadi tidak ikut dihitung. */
    public static function belumBerpasangan(Kuesioner $k, int $siteId): int
    {
        $jabatan = $k->isiBagian('jabatan');

        return $jabatan === null ? 0 : Employee::query()->where('site_id', $siteId)->where('is_active', true)
            ->whereNotIn('position_id', array_merge(...array_column($jabatan['jabatan'], 'position_ids')))->count();
    }
}
