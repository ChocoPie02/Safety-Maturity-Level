<?php

namespace App\Kuesioner;

/** Tanda bahwa satu jawaban perlu dilihat lagi. Jawabannya tetap dihitung sampai admin menyatakannya tidak sah. */
final class TandaJawaban
{
    public const LABEL = ['seragam' => 'Semua jawaban sama', 'cepat' => 'Selesai kurang dari 1 menit'];

    private const MINIMAL_BUTIR = 5;

    /**
     * @param  list<string>  $skala
     * @return list<string>
     */
    public static function untuk(array $skala, ?int $detik): array
    {
        return array_keys(array_filter([
            'seragam' => count($skala) >= self::MINIMAL_BUTIR && count(array_unique($skala)) === 1,
            // Lama pengisian dikirim oleh HP responden, jadi hanya dipakai sebagai petunjuk.
            'cepat' => count($skala) >= self::MINIMAL_BUTIR && $detik !== null && $detik >= 0 && $detik < 60,
        ]));
    }
}
