<?php

namespace App\Penilaian;

use App\Enums\Metode;
use App\Enums\PeranTim;
use App\Enums\StatusPeriode;
use App\Exceptions\PeriodeDitolak;
use App\Models\AssessmentPeriod;
use App\Models\Bagian;
use App\Models\SamplingGroup;
use App\Sampling\Sampel;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Perpindahan status satu periode. Semua syarat diperiksa di sini, bukan di layar.
 *
 * @phpstan-import-type Kelompok from Sampel
 */
class AlurPeriode
{
    /** @return list<array{syarat: string, terpenuhi: bool}> */
    public static function syaratBuka(AssessmentPeriod $p): array
    {
        $pakaiKuesioner = $p->butir()->where('metode', Metode::Kuesioner)->exists();
        $adaOrang = $p->sampel()->whereHas('jabatan', fn ($q) => $q->where('karyawan', '>', 0))->exists();

        return array_values(array_filter([
            $pakaiKuesioner ? ['syarat' => 'Target sampel sudah dihitung', 'terpenuhi' => $adaOrang] : null,
            $pakaiKuesioner ? ['syarat' => 'Kuesioner persepsi siap dipakai', 'terpenuhi' => $p->kuesioner->is_active && $p->kuesioner->dinilai()] : null,
            ['syarat' => 'Tim memuat auditor internal SMKP dengan nomor registrasi', 'terpenuhi' => $p->tim()->whereNotNull('no_registrasi')->exists()],
            ['syarat' => 'Tim memuat perwakilan pekerja', 'terpenuhi' => $p->tim()->where('peran', PeranTim::PerwakilanPekerja)->exists()],
        ]));
    }

    public static function buka(AssessmentPeriod $p): void
    {
        self::pindah($p, StatusPeriode::Draf, StatusPeriode::Dibuka, function (AssessmentPeriod $p): void {
            foreach (self::syaratBuka($p) as $s) {
                $s['terpenuhi'] || throw new PeriodeDitolak("Belum bisa dibuka. {$s['syarat']}: belum terpenuhi.");
            }
            self::siapkanLink($p);
            $p->catat('Periode dibuka');
        });
    }

    public static function tutup(AssessmentPeriod $p): void
    {
        self::pindah($p, StatusPeriode::Dibuka, StatusPeriode::Ditutup, fn (AssessmentPeriod $p) => $p->catat('Periode ditutup', self::kurangTarget($p)));
    }

    public static function bukaLagi(AssessmentPeriod $p, string $alasan): void
    {
        self::pindah($p, StatusPeriode::Ditutup, StatusPeriode::Dibuka, function (AssessmentPeriod $p) use ($alasan): void {
            trim($alasan) !== '' || throw new PeriodeDitolak('Tulis alasannya dahulu.');
            $p->catat('Periode dibuka lagi', alasan: $alasan);
        });
    }

    /** Penjelasan jika target sampel belum tercapai, atau null. */
    public static function kurangTarget(AssessmentPeriod $p): ?string
    {
        $kurang = [];
        foreach (Pemenuhan::periode($p) as $g) {
            foreach ($g['jabatan'] as $j) {
                if ($j['target'] !== null && $j['masuk'] < $j['target']) {
                    $kurang[] = "{$j['nama']} {$j['masuk']} dari {$j['target']}";
                }
            }
        }

        return $kurang ? 'Target sampel belum tercapai: '.implode(', ', $kurang).'.' : null;
    }

    /** Dengan ID dan nama, satu link cukup. Tanpa identitas, tiap bentuk kuesioner mendapat link sendiri. */
    private static function siapkanLink(AssessmentPeriod $p): void
    {
        if ($p->links()->exists() || ! $p->butir()->where('metode', Metode::Kuesioner)->exists()) {
            return;
        }
        $kelompok = $p->kuesioner->punyaIdentitas() ? [] : $p->kuesioner->sections->map(fn (Bagian $b) => $b->options['kelompok'] ?? [])->filter()->unique()->values()->all();
        foreach ($kelompok ?: [null] as $k) {
            $p->links()->create(['form_id' => $p->form_id, 'site_id' => $p->site_id, 'kelompok' => $k]);
        }
    }

    /** @param Closure(AssessmentPeriod): void $kerja */
    public static function pindah(AssessmentPeriod $p, StatusPeriode $dari, StatusPeriode $ke, Closure $kerja): void
    {
        DB::transaction(function () use ($p, $dari, $ke, $kerja): void {
            $kini = AssessmentPeriod::query()->lockForUpdate()->findOrFail($p->id);
            if ($kini->status !== $dari) {
                throw new PeriodeDitolak("Status periode ini sudah berubah menjadi {$kini->status->getLabel()}. Muat ulang halaman.");
            }
            $kerja($kini);
            $kini->update(['status' => $ke]);
        });
        $p->refresh();
    }

    /**
     * Setelah dibuka, target hanya berubah dengan alasan.
     *
     * @param  list<Kelompok>  $kelompok
     */
    public static function ubahSampel(AssessmentPeriod $p, array $kelompok, ?string $alasan): void
    {
        DB::transaction(function () use ($p, $kelompok, $alasan): void {
            $kini = AssessmentPeriod::query()->lockForUpdate()->findOrFail($p->id);
            in_array($kini->status, [StatusPeriode::Draf, StatusPeriode::Dibuka], true) || throw new PeriodeDitolak('Target sampel tidak bisa diubah setelah periode ditutup.');
            if ($kini->status === StatusPeriode::Dibuka && trim((string) $alasan) === '') {
                throw new PeriodeDitolak('Periode sudah dibuka. Tulis alasan perubahan target dahulu.');
            }
            $lama = self::ringkas($kini);
            $kini->tulisSampel($kelompok);
            $baru = self::ringkas($kini);
            if ($kini->status === StatusPeriode::Dibuka && $lama !== $baru) {
                $kini->catat('Target sampel diubah', "Sebelumnya: $lama\nSekarang: $baru", $alasan);
            }
        });
        $p->refresh();
    }

    private static function ringkas(AssessmentPeriod $p): string
    {
        return $p->sampel()->with('jabatan')->get()->map(fn (SamplingGroup $g) => "{$g->nama} ({$g->cara->getLabel()}".($g->nilai === null ? '' : ' '.rtrim(rtrim(angka($g->nilai), '0'), ',')).') '
            .$g->jabatan->map(fn ($j) => "{$j->nama} {$j->karyawan}/".($j->target ?? '-'))->implode(', '))->implode('; ');
    }
}
