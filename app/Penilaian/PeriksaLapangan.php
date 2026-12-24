<?php

namespace App\Penilaian;

use App\Models\AssessmentPeriod;
use App\Models\AssessmentScore;
use App\Models\EvidenceLink;

/** Menyusun butir dokumen yang sebaiknya dipastikan di lapangan. */
class PeriksaLapangan
{
    /** Selisih rata-rata dokumen dan kuesioner yang dianggap jauh. */
    public const SELISIH = 1.0;

    /** @return list<array{kode: string, nama: string, skor: int, sebab: list<string>}> */
    public static function daftar(AssessmentPeriod $p): array
    {
        $kuesioner = [];
        foreach (HasilPeriode::hitung($p)['indikator'] as $i) {
            foreach ($i['parameter'] as $par) {
                foreach ($par['item'] as $x) {
                    $kuesioner[$x['kode']] = $x['metode']['KS']['rata'] ?? null;
                }
            }
        }
        $hasil = [];
        $skor = AssessmentScore::query()->with(['butir.item', 'bukti.dokumen'])->where('sah', true)->whereNotNull('skor')->whereRelation('isian', fn ($q) => $q->where('period_id', $p->id)->whereNotNull('kunci_bersama'))->get();
        foreach ($skor->sortBy('butir.item.sort') as $x) {
            $dok = $x->bukti;
            $tinggi = $x->skor >= 4;
            $rata = $kuesioner[$x->butir->item->code] ?? null;
            $sebab = array_values(array_filter([
                $dok->contains(fn (EvidenceLink $b) => $b->dokumen->kedaluwarsa()) ? 'Ada dokumen yang masa berlakunya habis.' : null,
                $tinggi && $x->alasan_ganti ? 'Skor tinggi ini menggantikan skor otomatis.' : null,
                $tinggi && $dok->count() === 1 && ! $x->catatan ? 'Skor tinggi dengan satu dokumen tanpa justifikasi.' : null,
                $rata !== null && abs($rata - $x->skor) >= self::SELISIH ? 'Kuesioner '.angka($rata, 1).", dokumen {$x->skor}." : null,
            ]));
            if ($sebab) {
                $hasil[] = ['kode' => $x->butir->item->code, 'nama' => $x->butir->item->name, 'skor' => (int) $x->skor, 'sebab' => $sebab];
            }
        }

        return $hasil;
    }
}
