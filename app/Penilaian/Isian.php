<?php

namespace App\Penilaian;

use App\Enums\JenisAturan;
use App\Enums\KelompokSasaran;
use App\Enums\Metode;
use App\Exceptions\IsianBentrok;
use App\Exceptions\PeriodeDitolak;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentScore;
use App\Models\AssessmentSession;
use App\Models\ItemMethod;
use App\Models\ItemRule;
use App\Models\SmkpValue;
use App\Models\User;
use App\Skor\SkorOtomatis;
use Closure;
use Illuminate\Support\Facades\DB;

/** Semua aturan pengisian oleh assessor. Layar hanya mengirim isian dan menampilkan jawabannya. */
class Isian
{
    public const LAPANGAN = [Metode::Fgd, Metode::Wawancara, Metode::Observasi, Metode::Pengujian];

    public const BERSAMA = [Metode::Dokumen, Metode::Analisa];

    /** Perubahan beruntun oleh orang yang sama dicatat sebagai satu perubahan. */
    private const MENIT_GABUNG = 15;

    public static function mulai(AssessmentPeriod $p, User $user, Metode $metode, KelompokSasaran $kelompok): AssessmentSession
    {
        if (! $p->terbuka() || ! $p->butir()->where(['metode' => $metode, 'kelompok' => $kelompok])->exists()) {
            throw new PeriodeDitolak('Penilaian ini tidak tersedia pada periode yang dipilih.');
        }
        if (in_array($metode, self::BERSAMA, true)) {
            return self::bersama($p, $user, $metode);
        }

        // Menekan tombol dua kali tidak membuat dua draf kosong.
        return $p->isian()->whereNull(['dikirim_pada', 'calibration_id'])->whereDoesntHave('skor')->firstOrCreate(
            ['metode' => $metode, 'kelompok' => $kelompok, 'user_id' => $user->id], ['tanggal' => today()],
        );
    }

    public static function bersama(AssessmentPeriod $p, User $user, Metode $metode): AssessmentSession
    {
        return AssessmentSession::query()->createOrFirst(['kunci_bersama' => "{$p->id}-{$metode->value}"], [
            'period_id' => $p->id, 'metode' => $metode, 'kelompok' => KelompokSasaran::Umum, 'user_id' => $user->id, 'tanggal' => today(),
        ]);
    }

    /** @param array{skor?: int|null, na?: bool, catatan?: string|null, angka?: array<string, mixed>|null, alasan_ganti?: string|null, versi?: int} $isi */
    public static function simpan(AssessmentSession $s, ItemMethod $butir, User $user, array $isi): AssessmentScore
    {
        return self::ubah($s, $butir, $user, function (AssessmentScore $x) use ($s, $butir, $user, $isi): void {
            if ($s->bersama() && $x->exists && $x->user_id !== $user->id && $x->versi !== ($isi['versi'] ?? 0)) {
                throw new IsianBentrok("Butir ini baru saja diubah {$x->user?->name}. Periksa isian terbarunya, lalu ubah lagi jika perlu.");
            }
            $na = $isi['na'] ?? false;
            $aturan = self::aturan($butir);
            $angka = $aturan ? ($aturan->jenis === JenisAturan::Smkp ? self::angkaSmkp($s->periode, (string) $aturan->sumber, $isi['angka'] ?? []) : $isi['angka'] ?? null) : null;
            $otomatis = $aturan && $angka ? SkorOtomatis::hitung($aturan, $angka) : null;
            $x->fill([
                'na' => $na, 'skor' => $na ? null : $isi['skor'] ?? $otomatis, 'catatan' => self::rapi($isi['catatan'] ?? null),
                'angka' => $angka ?: null, 'skor_otomatis' => $otomatis,
                'alasan_ganti' => $aturan && ! $na && ($isi['skor'] ?? $otomatis) !== $otomatis ? self::rapi($isi['alasan_ganti'] ?? null) : null,
            ]);
        });
    }

    /**
     * Satu pintu untuk setiap perubahan butir: mengunci, memeriksa ulang syarat bukti, dan mencatat.
     *
     * @param  Closure(AssessmentScore): mixed  $kerja
     */
    public static function ubah(AssessmentSession $s, ItemMethod $butir, User $user, Closure $kerja): AssessmentScore
    {
        return DB::transaction(function () use ($s, $butir, $user, $kerja): AssessmentScore {
            AssessmentPeriod::query()->sharedLock()->findOrFail($s->period_id)->terbuka() || throw new PeriodeDitolak('Periode ini sudah ditutup. Isian tidak bisa diubah lagi.');
            // Memastikan barisnya ada dahulu, supaya dua permintaan bersamaan tidak membuat dua baris.
            $s->skor()->insertOrIgnore(['session_id' => $s->id, 'item_method_id' => $butir->id, 'created_at' => now(), 'updated_at' => now()]);
            $x = $s->skor()->where('item_method_id', $butir->id)->lockForUpdate()->firstOrFail();
            $lama = self::potret($x);
            $kerja($x);
            $x->fill(['user_id' => $user->id, 'versi' => $x->versi + 1]);
            $x->setRelation('isian', $s)->setRelation('butir', $butir);
            $x->sah = self::kurang($x) === [];
            $x->save();
            if (($s->terkirim() || $s->bersama()) && ! $s->calibration_id && ($lama['skor'] !== null || $lama['na'])) {
                self::catat($x, $user, $lama, self::potret($x));
            }

            return $x;
        });
    }

    /**
     * Yang masih harus dilengkapi supaya butir ini ikut dihitung.
     *
     * @return list<string>
     */
    public static function kurang(AssessmentScore $x): array
    {
        $catatan = trim((string) $x->catatan) !== '';
        if ($x->na) {
            return $catatan ? [] : ['Tulis alasan mengapa item ini tidak berlaku.'];
        }
        if ($x->skor === null) {
            return ['Pilih skornya.'];
        }
        $kurang = [];
        if (self::aturan($x->butir) && $x->skor !== $x->skor_otomatis && trim((string) $x->alasan_ganti) === '') {
            $kurang[] = $x->skor_otomatis === null ? 'Masukkan angkanya, atau tulis alasan menilai tanpa angka.' : "Skor otomatisnya {$x->skor_otomatis}. Tulis alasan menggantinya.";
        }
        if ($x->skor >= 4) {
            $bukti = match ($x->butir->metode) {
                Metode::Observasi, Metode::Pengujian => $catatan || $x->foto()->exists() ? null : 'Skor 4 dan 5 memerlukan foto atau justifikasi.',
                Metode::Fgd, Metode::Wawancara => $catatan ? null : 'Skor 4 dan 5 memerlukan justifikasi, misalnya contoh nyata yang disebut peserta.',
                // Latihan hanya membandingkan skor, jadi tidak perlu melampirkan dokumen.
                Metode::Dokumen, Metode::Analisa => $x->isian->calibration_id || $x->bukti()->where('perlu_ditinjau', false)->exists() ? null : 'Skor 4 dan 5 memerlukan dokumen yang sudah ditinjau.',
                Metode::Kuesioner => null,
            };
            $kurang = [...$kurang, ...array_filter([$bukti])];
        }

        return $kurang;
    }

    public static function kirim(AssessmentSession $s): void
    {
        DB::transaction(function () use ($s): void {
            AssessmentPeriod::query()->sharedLock()->findOrFail($s->period_id)->terbuka() || throw new PeriodeDitolak('Periode ini sudah ditutup. Isian tidak bisa dikirim lagi.');
            $s = AssessmentSession::query()->with(['skor.butir.item.aturan', 'skor.isian'])->lockForUpdate()->findOrFail($s->id);
            if ($s->terkirim() || $s->bersama()) {
                return;
            }
            if ($s->perluLokasi() && ! $s->lokasi) {
                throw new PeriodeDitolak('Isi lokasinya dahulu.');
            }
            if ($s->metode === Metode::Pengujian && ! $s->pekerjaan) {
                throw new PeriodeDitolak('Isi deskripsi pekerjaan yang diuji dahulu.');
            }
            $terisi = $s->skor->filter(fn (AssessmentScore $x) => $x->skor !== null || $x->na);
            $terisi->isNotEmpty() || throw new PeriodeDitolak('Belum ada butir yang dinilai.');
            $belum = $terisi->reject(fn (AssessmentScore $x) => self::kurang($x) === [])->map(fn (AssessmentScore $x) => $x->butir->item->code);
            $belum->isEmpty() || throw new PeriodeDitolak('Lengkapi dahulu item '.$belum->implode(', ').'.');
            if ($s->calibration_id && $terisi->count() < $s->butir()->count()) {
                throw new PeriodeDitolak('Latihan dikirim setelah semua butirnya dinilai.');
            }
            $s->update(['dikirim_pada' => now()]);
        });
        $s->refresh();
    }

    public static function aturan(ItemMethod $butir): ?ItemRule
    {
        return $butir->metode === Metode::Dokumen ? $butir->item->aturan : null;
    }

    /**
     * @param  array<string, mixed>  $lain
     * @return array<string, mixed>|null
     */
    public static function angkaSmkp(AssessmentPeriod $p, string $sumber, array $lain = []): ?array
    {
        $v = SmkpValue::query()->where(['period_id' => $p->id, 'sumber' => $sumber])->first();

        return $v ? ['tahun_1' => $v->tahun_1, 'tahun_2' => $v->tahun_2, ...array_intersect_key($lain, ['syarat' => 0])] : null;
    }

    private static function rapi(?string $x): ?string
    {
        return trim((string) $x) === '' ? null : trim((string) $x);
    }

    /** @return array{skor: int|null, na: bool, catatan: string|null, alasan_ganti: string|null} */
    private static function potret(AssessmentScore $x): array
    {
        return ['skor' => $x->skor, 'na' => $x->na, 'catatan' => $x->catatan, 'alasan_ganti' => $x->alasan_ganti];
    }

    /**
     * @param  array<string, mixed>  $lama
     * @param  array<string, mixed>  $baru
     */
    private static function catat(AssessmentScore $x, User $user, array $lama, array $baru): void
    {
        if ($lama === $baru) {
            return;
        }
        $akhir = $x->perubahan()->first();
        if ($akhir && $akhir->user_id === $user->id && $akhir->updated_at->gt(now()->subMinutes(self::MENIT_GABUNG))) {
            $akhir->update(['baru' => $baru]);
        } else {
            $x->perubahan()->create(['user_id' => $user->id, 'lama' => $lama, 'baru' => $baru]);
        }
    }
}
