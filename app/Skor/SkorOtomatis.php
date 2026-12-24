<?php

namespace App\Skor;

use App\Enums\JenisAturan;
use App\Models\ItemRule;

/** Mengubah angka yang dimasukkan assessor menjadi skor 1 sampai 5 menurut batas di data master. */
final class SkorOtomatis
{
    /** @param array<string, mixed> $angka */
    public static function hitung(ItemRule $aturan, array $angka): ?int
    {
        $nilai = self::nilai($aturan->jenis, $angka);
        if ($nilai === null || ($aturan->syarat && ! ($angka['syarat'] ?? false))) {
            return null;
        }
        foreach ([5, 4, 3, 2] as $skor) {
            $b = $aturan->batas[$skor] ?? null;
            if ($b && match ($b['tanda']) {
                '>=' => $nilai >= $b['nilai'], '>' => $nilai > $b['nilai'], '<=' => $nilai <= $b['nilai'], '<' => $nilai < $b['nilai'], default => false,
            }) {
                return $skor;
            }
        }

        return 1;
    }

    /**
     * Angka yang dibandingkan dengan batas. Dua tahun dirata-ratakan, realisasi dibagi target.
     *
     * @param  array<string, mixed>  $angka
     */
    public static function nilai(JenisAturan $jenis, array $angka): ?float
    {
        $ambil = fn (string $kunci): ?float => is_numeric($angka[$kunci] ?? null) ? (float) $angka[$kunci] : null;
        if ($jenis === JenisAturan::Persen && $ambil('target') !== null) {
            return $ambil('realisasi') === null || $ambil('target') <= 0 ? null : round($ambil('realisasi') / $ambil('target') * 100, 6);
        }
        if (in_array($jenis, [JenisAturan::Smkp, JenisAturan::Rasio], true)) {
            $tahun = array_filter([$ambil('tahun_1'), $ambil('tahun_2')], fn (?float $x) => $x !== null);

            return $tahun ? round(array_sum($tahun) / count($tahun), 6) : null;
        }

        return $ambil('nilai');
    }

    /** Batasnya dalam kalimat pendek, untuk ditampilkan di samping rubrik. */
    public static function batas(ItemRule $aturan, int $skor): string
    {
        $b = $aturan->batas[$skor] ?? null;
        if (! $b) {
            return 'selain itu';
        }
        $sebutan = ['>=' => 'mulai', '>' => 'di atas', '<=' => 'paling banyak', '<' => 'di bawah'][$b['tanda']] ?? '';

        return "$sebutan ".rtrim(rtrim(angka($b['nilai']), '0'), ',').($aturan->jenis === JenisAturan::Persen ? '%' : ($aturan->maks ? ' dari '.rtrim(rtrim(angka($aturan->maks), '0'), ',') : ''));
    }
}
