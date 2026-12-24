<?php

namespace App\Penilaian;

use App\Enums\JenisPeriode;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentScore;
use App\Models\ButirJawaban;
use App\Models\Pertanyaan;
use App\Services\EksporJawaban;
use App\Skor\ScoreCalculator;
use App\Skor\Standar;

/**
 * Mengumpulkan semua skor sah satu periode, lalu menghitungnya.
 *
 * @phpstan-import-type Skor from ScoreCalculator
 * @phpstan-import-type Hasil from ScoreCalculator
 */
class HasilPeriode
{
    /** @return Hasil */
    public static function hitung(AssessmentPeriod $p): array
    {
        $rumus = new ScoreCalculator;
        $baru = $rumus->hitung(Standar::susunan($p->kodeIndikator()), self::skor($p));
        $dasar = $p->jenis === JenisPeriode::Sebagian ? $p->dasar : null;
        $lama = $dasar?->hasil()->orderByRaw('ditarik_pada is null desc')->orderByDesc('versi')->first();

        return $dasar && $lama && $baru['persen'] !== null ? $rumus->lengkapi($baru, $lama->hasil, ['periode' => $dasar->nama, 'tanggal' => $dasar->selesai->toDateString()]) : $baru;
    }

    /**
     * Hasil untuk ditampilkan: yang sudah terbit dibaca dari salinan bekunya, selain itu dihitung sekarang.
     *
     * @return Hasil
     */
    public static function tampil(AssessmentPeriod $p): array
    {
        return self::samarkan($p->hasilBerlaku ? $p->hasilBerlaku->hasil : self::hitung($p));
    }

    /**
     * Rata-rata kuesioner per kelompok hanya tampil jika semua kelompoknya cukup besar. Jika satu saja disembunyikan,
     * angkanya bisa dihitung balik dari kelompok lain.
     *
     * @param  Hasil  $h
     * @return Hasil
     */
    private static function samarkan(array $h): array
    {
        foreach ($h['indikator'] as &$i) {
            foreach ($i['parameter'] as &$p) {
                foreach ($p['item'] as &$x) {
                    $kel = $x['metode']['KS']['kelompok'] ?? [];
                    if ($kel && min(array_column($kel, 'n')) < EksporJawaban::MINIMAL) {
                        $x['metode']['KS']['kelompok'] = [];
                    }
                }
            }
        }

        return $h;
    }

    /** @return list<Skor> */
    public static function skor(AssessmentPeriod $p): array
    {
        return [...self::kuesioner($p), ...self::assessor($p)];
    }

    /** @return list<Skor> */
    private static function assessor(AssessmentPeriod $p): array
    {
        return array_values(AssessmentScore::query()->toBase()->where('sah', true)
            ->whereIn('session_id', $p->isian()->dihitung()->select('id'))->get(['item_method_id', 'skor', 'na'])
            ->map(fn (object $x) => ['butir' => (int) $x->item_method_id, 'skor' => $x->na ? null : (int) $x->skor, 'na' => (bool) $x->na])->all());
    }

    /** @return list<Skor> jawaban kuesioner dibaca langsung, tidak disalin ke tabel lain */
    private static function kuesioner(AssessmentPeriod $p): array
    {
        $butir = $p->kuesioner->pertanyaan()->filter(fn (Pertanyaan $q) => (bool) $q->opsi('butir'))->mapWithKeys(fn (Pertanyaan $q) => [$q->id => (int) $q->opsi('butir')])->all();
        $jawaban = (new ButirJawaban)->getTable();

        return array_values(ButirJawaban::query()->toBase()->join('response_contexts as c', 'c.response_id', '=', "$jawaban.response_id")
            ->where(['c.period_id' => $p->id, 'c.sah' => true])->whereIn("$jawaban.field_id", array_keys($butir))->whereIn("$jawaban.response", ['1', '2', '3', '4', '5'])
            ->get(["$jawaban.field_id", "$jawaban.response"])->map(fn (object $x) => ['butir' => $butir[(int) $x->field_id], 'skor' => (int) $x->response])->all());
    }

    /**
     * Berapa butir tiap metode yang sudah punya skor sah.
     *
     * @return array<string, array{total: int, terisi: int}> kunci: metode/kelompok
     */
    public static function kemajuan(AssessmentPeriod $p): array
    {
        $ada = array_flip(array_column(self::skor($p), 'butir'));
        $hasil = [];
        foreach ($p->butir()->toBase()->get(['id', 'metode', 'kelompok']) as $b) {
            $kunci = "{$b->metode}/{$b->kelompok}";
            $hasil[$kunci] ??= ['total' => 0, 'terisi' => 0];
            $hasil[$kunci]['total']++;
            $hasil[$kunci]['terisi'] += isset($ada[$b->id]) ? 1 : 0;
        }

        return $hasil;
    }
}
