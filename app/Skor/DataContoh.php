<?php

namespace App\Skor;

/**
 * Skor karangan yang selalu sama, untuk halaman simulasi dan pengujian.
 *
 * @phpstan-import-type Indikator from ScoreCalculator
 * @phpstan-import-type Skor from ScoreCalculator
 */
final class DataContoh
{
    private const JUMLAH = ['KS' => 6, 'FGD' => 2, 'WWC' => 3, 'OBS' => 2];

    private const KOSONG = ['2.3.5', '2.3.7'];

    /**
     * @param  list<Indikator>  $standar
     * @return list<Skor>
     */
    public static function skor(array $standar): array
    {
        $hasil = [];
        foreach ($standar as $i) {
            foreach ($i['parameter'] as $p) {
                foreach ($p['item'] as $x) {
                    foreach (in_array($x['kode'], self::KOSONG, true) ? [] : $x['butir'] as $b) {
                        foreach (range(1, $p['kode'] === '4.9' ? 1 : self::JUMLAH[$b['metode']] ?? 1) as $n) {
                            $na = $p['kode'] === '4.9';
                            $hasil[] = ['butir' => $b['id'], 'skor' => $na ? null : self::karang("{$x['kode']}/{$b['metode']}/{$b['kelompok']}/$n", $b['metode']), 'na' => $na];
                        }
                    }
                }
            }
        }

        return $hasil;
    }

    /** Kuesioner dibuat sedikit lebih tinggi, seperti yang biasa terjadi. */
    public static function karang(string $kunci, string $metode): int
    {
        return ($metode === 'KS' ? [3, 4, 4, 5, 4, 3, 5, 4] : [2, 3, 3, 4, 3, 2, 4, 5])[crc32($kunci) % 8];
    }
}
