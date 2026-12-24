<?php

namespace App\Penilaian;

use App\Exceptions\PeriodeDitolak;
use App\Models\AssessmentPhoto;
use App\Models\AssessmentScore;
use App\Models\AssessmentSession;
use App\Models\ItemMethod;
use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Foto bukti. Selalu dibuat ulang sebagai JPG, jadi lokasi dan data kamera di berkas aslinya hilang. */
class Foto
{
    public const KB = 10240;

    public const MAKS = 6;

    private const SISI = 1600;

    /** Di atas ini memori PHP bisa habis. Layar sudah memperkecil foto sebelum mengirim. */
    private const PIKSEL = 17_000_000;

    public static function tambah(AssessmentSession $s, ItemMethod $butir, User $user, UploadedFile $berkas): AssessmentScore
    {
        $jpg = self::rapikan($berkas);
        $path = "foto/{$s->id}/".Str::random(40).'.jpg';
        Storage::disk('local')->put($path, $jpg);
        try {
            return Isian::ubah($s, $butir, $user, function (AssessmentScore $x) use ($path, $jpg, $user): void {
                $x->foto()->count() < self::MAKS || throw new PeriodeDitolak('Satu item paling banyak '.self::MAKS.' foto.');
                $x->foto()->create(['path' => $path, 'ukuran' => strlen($jpg), 'user_id' => $user->id]);
            });
        } catch (PeriodeDitolak $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }

    public static function hapus(AssessmentSession $s, ItemMethod $butir, User $user, AssessmentPhoto $foto): AssessmentScore
    {
        $x = Isian::ubah($s, $butir, $user, fn () => $foto->delete());
        Storage::disk('local')->delete($foto->path);

        return $x;
    }

    public static function buang(AssessmentPhoto $foto): void
    {
        $foto->delete();
        Storage::disk('local')->delete($foto->path);
    }

    private static function rapikan(UploadedFile $berkas): string
    {
        $rusak = new PeriodeDitolak('Foto ini tidak bisa dibaca. Ambil ulang fotonya.');
        [$l, $t, $jenis] = @getimagesize($berkas->getRealPath()) ?: throw $rusak;
        if ($l * $t > self::PIKSEL) {
            throw new PeriodeDitolak('Ukuran foto terlalu besar. Pilih ukuran foto yang lebih kecil di kamera.');
        }
        $asal = match ($jenis) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($berkas->getRealPath()), IMAGETYPE_PNG => @imagecreatefrompng($berkas->getRealPath()),
            IMAGETYPE_WEBP => @imagecreatefromwebp($berkas->getRealPath()), default => false,
        } ?: throw $rusak;

        $skala = min(1, self::SISI / max($l, $t));
        $baru = imagecreatetruecolor(max(1, (int) ($l * $skala)), max(1, (int) ($t * $skala)));
        imagefill($baru, 0, 0, (int) imagecolorallocate($baru, 255, 255, 255));
        imagecopyresampled($baru, $asal, 0, 0, 0, 0, imagesx($baru), imagesy($baru), $l, $t);
        $baru = self::tegakkan($baru, $jenis === IMAGETYPE_JPEG ? (int) (@exif_read_data($berkas->getRealPath())['Orientation'] ?? 1) : 1);
        ob_start();
        imagejpeg($baru, null, 82);

        return (string) ob_get_clean();
    }

    private static function tegakkan(GdImage $g, int $arah): GdImage
    {
        $putar = [3 => 180, 6 => 270, 8 => 90][$arah] ?? 0;

        return $putar ? (imagerotate($g, $putar, 0) ?: $g) : $g;
    }
}
