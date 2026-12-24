<?php

namespace App\Penilaian;

use App\Enums\StatusPeriode;
use App\Exceptions\PeriodeDitolak;
use App\Models\AssessmentPeriod;
use App\Models\MeasurementItem;
use App\Models\User;

/** Membekukan hasil saat dipublikasikan, dan menariknya kembali. Versi lama tidak pernah dihapus. */
class Publikasi
{
    public static function terbitkan(AssessmentPeriod $p, User $user, ?string $alasan = null): void
    {
        AlurPeriode::pindah($p, StatusPeriode::Ditutup, StatusPeriode::Terbit, function (AssessmentPeriod $p) use ($user, $alasan): void {
            $hasil = HasilPeriode::hitung($p);
            $alasan = trim((string) $alasan) ?: null;
            if ($hasil['persen'] === null || $hasil['level'] === null) {
                throw new PeriodeDitolak('Belum ada skor yang bisa dipublikasikan.');
            }
            if ($hasil['sementara'] && $alasan === null) {
                throw new PeriodeDitolak("Masih ada {$hasil['butir']['kosong']} butir yang kosong. Tulis alasan mempublikasikannya sebelum lengkap.");
            }
            $versi = (int) $p->hasil()->max('versi') + 1;
            $kode = [];
            foreach ($hasil['indikator'] as $i) {
                foreach ($i['parameter'] as $x) {
                    $kode = [...$kode, ...array_column($x['item'], 'kode')];
                }
            }
            $p->hasil()->create([
                'versi' => $versi, 'persen' => $hasil['persen'], 'level' => $hasil['level'], 'hasil' => $hasil, 'alasan' => $hasil['sementara'] ? $alasan : null, 'user_id' => $user->id, 'terbit_pada' => now(),
                'rubrik' => MeasurementItem::query()->whereIn('code', $kode)->get()->mapWithKeys(fn (MeasurementItem $x) => [$x->code => array_values($x->rubrik())])->all(),
            ]);
            Program::susun($p, $hasil);
            $p->catat('Hasil dipublikasikan', "Versi $versi, skor ".angka($hasil['persen']).'%', $hasil['sementara'] ? $alasan : null);
        });
    }

    public static function tarik(AssessmentPeriod $p, User $user, string $alasan): void
    {
        AlurPeriode::pindah($p, StatusPeriode::Terbit, StatusPeriode::Ditutup, function (AssessmentPeriod $p) use ($user, $alasan): void {
            trim($alasan) !== '' || throw new PeriodeDitolak('Tulis alasannya dahulu.');
            $p->hasil()->berlaku()->update(['ditarik_pada' => now(), 'ditarik_oleh' => $user->id, 'alasan_ditarik' => trim($alasan)]);
            $p->catat('Publikasi dibatalkan', alasan: trim($alasan));
        });
    }
}
