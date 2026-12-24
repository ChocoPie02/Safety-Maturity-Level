<?php

namespace App\Penilaian;

use App\Models\AssessmentPeriod;
use App\Models\ImprovementProgram;
use App\Models\Parameter;
use App\Skor\ScoreCalculator;
use Illuminate\Support\Facades\DB;

/**
 * Usulan program untuk parameter di bawah target, dimulai dari yang paling menaikkan skor.
 *
 * @phpstan-import-type Hasil from ScoreCalculator
 */
class Program
{
    public const TARGET = 70.0;

    /**
     * Isian yang sudah disunting tetap, hanya angkanya yang diperbarui.
     *
     * @param  Hasil  $hasil
     */
    public static function susun(AssessmentPeriod $p, array $hasil): void
    {
        DB::transaction(function () use ($p, $hasil): void {
            $ada = $p->program()->lockForUpdate()->get()->keyBy('parameter_id');
            $master = Parameter::query()->get()->keyBy('code');
            $perlu = [];
            foreach ($hasil['indikator'] as $i) {
                // Indikator yang dipinjam dari penilaian sebelumnya sudah punya programnya sendiri.
                foreach ($i['asal'] ? [] : $i['parameter'] as $x) {
                    $par = $master[$x['kode']] ?? null;
                    if (! $par || $x['persen'] === null || $x['persen'] >= self::TARGET) {
                        continue;
                    }
                    $perlu[] = $par->id;
                    $isi = ['persen' => $x['persen'], 'dampak' => self::dampak($x['bobot'], $x['persen'])];
                    $lama = $ada->get($par->id);
                    match (true) {
                        ! $lama => $p->program()->create([...$isi, 'parameter_id' => $par->id, 'tindakan' => $par->contoh_program ?: 'Tentukan tindakan perbaikan.']),
                        $lama->disunting => $lama->update($isi),
                        default => $lama->update([...$isi, 'tindakan' => $par->contoh_program ?: $lama->tindakan]),
                    };
                }
            }
            $ada->reject(fn (ImprovementProgram $x) => $x->disunting || in_array($x->parameter_id, $perlu, true))->each->delete();
        });
    }

    /** Poin yang bertambah pada skor total jika parameter mencapai target. */
    public static function dampak(float $bobot, float $persen): float
    {
        return round($bobot * (self::TARGET - $persen), 3);
    }
}
