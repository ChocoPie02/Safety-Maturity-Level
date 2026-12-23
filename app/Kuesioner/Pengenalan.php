<?php

namespace App\Kuesioner;

use App\Exceptions\KirimanDitolak;
use App\Models\Employee;
use App\Models\Kuesioner;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Mencocokkan ID dan nama dengan daftar karyawan. */
class Pengenalan
{
    private const MAKS_SALAH = 8;

    private const JEDA = 600;

    public static function kenali(Kuesioner $k, string $no, string $nama): Employee
    {
        $no = Str::lower(trim($no));
        $kunci = 'kenal:'.sha1($no);
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_SALAH)) {
            throw new KirimanDitolak('Terlalu banyak percobaan untuk ID ini. Coba lagi 10 menit lagi, atau hubungi tim HSE.', 'identitas');
        }

        $orang = $no === '' ? null : Employee::query()->with('position', 'department')->where('employee_no', $no)->where('is_active', true)->first();
        if (! $orang || self::rapi($orang->name) === '' || self::rapi($orang->name) !== self::rapi($nama)) {
            RateLimiter::hit($kunci, self::JEDA);
            // Tidak menyebut bagian mana yang salah, supaya nama karyawan tidak bisa ditebak dari ID.
            throw new KirimanDitolak('ID dan nama tidak cocok dengan daftar karyawan. Periksa lagi, atau hubungi tim HSE.', 'identitas');
        }

        if ($k->participations()->where('employee_id', $orang->id)->exists()) {
            throw new KirimanDitolak('ID ini sudah mengisi kuesioner. Terima kasih.', 'sudah_mengisi');
        }

        return $orang;
    }

    private static function rapi(string $x): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($x)));
    }
}
