<?php

namespace App\Penilaian;

use App\Enums\Metode;
use App\Services\EksporJawaban;
use App\Skor\ScoreCalculator;

/**
 * Membandingkan kuesioner dengan metode lain pada item yang sama.
 *
 * @phpstan-import-type Hasil from ScoreCalculator
 * @phpstan-import-type HasilItem from ScoreCalculator
 *
 * @phpstan-type Beda array{kode: string, nama: string, metode: string, kuesioner: float, lain: float, selisih: float}
 */
class Banding
{
    public const BATAS = 1.0;

    private const LAWAN = ['FGD', 'WWC', 'OBS', 'TD'];

    /**
     * Perbedaan yang perlu diperhatikan pada satu item.
     *
     * @param  HasilItem  $item
     * @return list<Beda>
     */
    public static function item(array $item): array
    {
        $ks = self::kuesioner($item);
        $hasil = [];
        foreach ($ks === null ? [] : self::LAWAN as $m) {
            $lain = $item['metode'][$m]['rata'] ?? null;
            // Dibulatkan dahulu, supaya 1,0 tidak meleset karena cara komputer menyimpan pecahan.
            if ($lain !== null && abs(round($ks - $lain, 6)) >= self::BATAS) {
                $hasil[] = ['kode' => $item['kode'], 'nama' => $item['nama'], 'metode' => Metode::from($m)->getLabel(), 'kuesioner' => $ks, 'lain' => $lain, 'selisih' => round($ks - $lain, 6)];
            }
        }

        return $hasil;
    }

    /**
     * Rata-rata kuesioner satu item, atau null jika jawabannya terlalu sedikit untuk ditampilkan.
     *
     * @param  HasilItem  $item
     */
    private static function kuesioner(array $item): ?float
    {
        return ($item['metode']['KS']['n'] ?? 0) >= EksporJawaban::MINIMAL ? $item['metode']['KS']['rata'] : null;
    }

    /**
     * Rata-rata tiap metode terhadap kuesioner, hanya dari item yang dinilai dengan keduanya.
     *
     * @param  Hasil  $h
     * @return array{metode: list<array{metode: string, item: int, kuesioner: float, lain: float, jauh: int}>, beda: list<Beda>, kelompok: array<string, array{rata: float, item: int}>}
     */
    public static function ringkas(array $h): array
    {
        $kumpul = $beda = $kel = [];
        foreach ($h['indikator'] as $i) {
            foreach ($i['asal'] ? [] : $i['parameter'] as $p) {
                foreach ($p['item'] as $x) {
                    $ks = self::kuesioner($x);
                    if ($ks === null) {
                        continue;
                    }
                    foreach ($x['metode']['KS']['kelompok'] ?? [] as $k => $r) {
                        $kel[$k === 'pekerja' ? 'Non Pengawas' : 'Pengawas dan management'][] = $r['rata'];
                    }
                    $jauh = self::item($x);
                    $beda = [...$beda, ...$jauh];
                    foreach (self::LAWAN as $m) {
                        if (($lain = $x['metode'][$m]['rata'] ?? null) !== null) {
                            $kumpul[$m][] = [$ks, $lain, in_array(Metode::from($m)->getLabel(), array_column($jauh, 'metode'), true)];
                        }
                    }
                }
            }
        }
        $rata = fn (array $x): float => array_sum($x) / max(1, count($x));
        usort($beda, fn (array $a, array $b) => abs($b['selisih']) <=> abs($a['selisih']) ?: strnatcmp($a['kode'], $b['kode']));

        return [
            'metode' => array_map(fn (string $m, array $d) => [
                'metode' => Metode::from($m)->getLabel(), 'item' => count($d), 'kuesioner' => $rata(array_column($d, 0)), 'lain' => $rata(array_column($d, 1)), 'jauh' => count(array_filter(array_column($d, 2))),
            ], array_keys($kumpul), $kumpul),
            'beda' => $beda,
            'kelompok' => array_map(fn (array $x) => ['rata' => $rata($x), 'item' => count($x)], $kel),
        ];
    }
}
