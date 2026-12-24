<?php

namespace App\Penilaian;

use App\Enums\CaraSampel;
use App\Models\AssessmentPeriod;
use App\Models\Kuesioner;
use App\Models\Participation;
use App\Models\ResponseContext;
use App\Models\SamplingGroup;
use App\Models\SamplingTarget;
use App\Sampling\Sampel;

/**
 * Berapa orang yang sudah mengisi dibanding targetnya. Dengan identitas, angkanya dari daftar hadir, bukan dari jawaban.
 *
 * @phpstan-type Jabatan array{kunci: string, nama: string, karyawan: int, target: int|null, masuk: int}
 * @phpstan-type Kelompok array{kunci: string, nama: string, cara: \App\Enums\CaraSampel, nilai: float|null, karyawan: int, target: int|null, masuk: int, terpenuhi: bool, jabatan: list<Jabatan>}
 */
final class Pemenuhan
{
    /** @return list<Kelompok> */
    public static function periode(AssessmentPeriod $p): array
    {
        $susunan = array_values($p->sampel()->with('jabatan')->get()->map(fn (SamplingGroup $g) => [
            'kunci' => $g->kunci, 'nama' => $g->nama, 'cara' => $g->cara, 'nilai' => $g->nilai,
            'jabatan' => array_values($g->jabatan->map(fn (SamplingTarget $j) => ['kunci' => $j->kunci, 'nama' => $j->nama, 'karyawan' => $j->karyawan, 'target' => $j->target])->all()),
        ])->all());

        return self::gabung($susunan, self::masuk($p->kuesioner, $p->site_id, $p->id));
    }

    /** @return list<Kelompok> untuk kuesioner tanpa periode; targetnya mengikuti jumlah karyawan saat ini */
    public static function kuesioner(Kuesioner $k, int $siteId): array
    {
        return self::gabung(Sampel::untuk($k, $siteId), self::masuk($k, $siteId, null));
    }

    /** @return array<string, int> kunci jabatan => jumlah yang sudah mengisi */
    public static function masuk(Kuesioner $k, int $siteId, ?int $periode): array
    {
        $kunci = $k->isiBagian('jabatan') === null ? "'".Sampel::SEMUA."'" : 'jabatan';
        $q = $k->punyaIdentitas()
            ? Participation::query()->where('form_id', $k->id)->where('period_id', $periode ?? 0)->when(! $periode, fn ($q) => $q->whereRelation('employee', 'site_id', $siteId))
            : ResponseContext::query()->whereIn('response_id', $k->responses()->select('id'))->where('site_id', $siteId)->where('period_id', $periode)->where('sah', true);

        return $q->toBase()->groupBy('kunci')->selectRaw("$kunci as kunci, count(*) as n")->pluck('n', 'kunci')->map(fn (mixed $n): int => (int) $n)->all();
    }

    /**
     * @param  list<array{kunci: string, nama: string, cara: CaraSampel, nilai: float|null, jabatan: list<array{kunci: string, nama: string, karyawan: int, target: int|null}>}>  $susunan
     * @param  array<string, int>  $masuk
     * @return list<Kelompok>
     */
    public static function gabung(array $susunan, array $masuk): array
    {
        return array_map(function (array $g) use ($masuk): array {
            $jabatan = array_map(fn (array $j) => [...$j, 'masuk' => $masuk[$j['kunci']] ?? 0], $g['jabatan']);
            $target = array_filter(array_column($jabatan, 'target'), fn (?int $t) => $t !== null);

            return [
                'kunci' => $g['kunci'], 'nama' => $g['nama'], 'cara' => $g['cara'], 'nilai' => $g['nilai'],
                'karyawan' => array_sum(array_column($jabatan, 'karyawan')), 'target' => $target ? array_sum($target) : null, 'masuk' => array_sum(array_column($jabatan, 'masuk')),
                'terpenuhi' => ! array_filter($jabatan, fn (array $j) => $j['masuk'] < ($j['target'] ?? 0)), 'jabatan' => $jabatan,
            ];
        }, $susunan);
    }

    /** @param list<Kelompok> $kelompok */
    public static function semuaTerpenuhi(array $kelompok): bool
    {
        return array_sum(array_column($kelompok, 'target')) > 0 && ! array_filter($kelompok, fn (array $g) => ! $g['terpenuhi']);
    }
}
