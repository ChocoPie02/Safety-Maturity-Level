<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/** Pengaturan umum yang berlaku di seluruh aplikasi. */
class Pengaturan
{
    public const BAWAAN = ['nama_aplikasi' => 'HSE Insight', 'warna' => '#0d3f49', 'logo' => null];

    private const KUNCI = 'pengaturan';

    public static function ambil(string $kunci): ?string
    {
        /** @var array<string, ?string> $semua */
        $semua = Cache::rememberForever(self::KUNCI, fn () => Setting::query()->pluck('value', 'key')->all());

        return $semua[$kunci] ?? self::BAWAAN[$kunci] ?? null;
    }

    /** @param array<string, ?string> $nilai */
    public static function simpan(array $nilai): void
    {
        foreach (array_intersect_key($nilai, self::BAWAAN) as $kunci => $isi) {
            Setting::query()->updateOrCreate(['key' => $kunci], ['value' => $isi]);
        }
        Cache::forget(self::KUNCI);
    }

    public static function alamatLogo(): ?string
    {
        $logo = self::ambil('logo');

        return $logo ? Storage::disk('public')->url($logo) : null;
    }

    /**
     * Tingkatan warna untuk panel admin. Filament membuat warna gelap menjadi terang mencolok,
     * jadi di sini warna aslinya dipertahankan di tingkat 600.
     *
     * @return array<int, string>
     */
    public static function palet(): array
    {
        $dasar = array_map(hexdec(...), str_split(substr(self::ambil('warna') ?? self::BAWAAN['warna'], 1), 2));
        $campur = fn (int $ke, float $bagian): string => vsprintf('#%02x%02x%02x', array_map(fn (int|float $x) => (int) round($x + ($ke - $x) * $bagian), $dasar));

        return [
            50 => $campur(255, .94), 100 => $campur(255, .87), 200 => $campur(255, .74), 300 => $campur(255, .56), 400 => $campur(255, .34), 500 => $campur(255, .14),
            600 => $campur(0, 0), 700 => $campur(0, .15), 800 => $campur(0, .3), 900 => $campur(0, .45), 950 => $campur(0, .6),
        ];
    }

    /** Warna utama menjadi latar tulisan putih, jadi kontrasnya minimal 4,5 banding 1 (WCAG AA). */
    public static function cukupGelap(string $warna): bool
    {
        if (! preg_match('/^#[0-9a-f]{6}$/i', $warna)) {
            return false;
        }
        [$r, $g, $b] = array_map(function (string $x): float {
            $v = hexdec($x) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($warna, 1), 2));

        return 1.05 / (0.2126 * $r + 0.7152 * $g + 0.0722 * $b + 0.05) >= 4.5;
    }
}
