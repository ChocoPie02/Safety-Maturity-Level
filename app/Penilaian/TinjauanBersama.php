<?php

namespace App\Penilaian;

use App\Enums\JenisAturan;
use App\Enums\Metode;
use App\Enums\StatusPeriode;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentScore;
use App\Models\AssessmentSession;
use App\Models\Document;
use App\Models\ItemMethod;
use App\Models\ItemRule;
use App\Models\Parameter;
use App\Models\SmkpValue;
use App\Models\User;
use App\Skor\SkorOtomatis;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Pekerjaan yang mengisi banyak butir sekaligus di tinjauan dokumen dan analisa. */
class TinjauanBersama
{
    /**
     * Elemen audit yang dipakai periode ini, beserta item yang diisinya.
     *
     * @return Collection<string, Collection<int, ItemRule>> kunci: elemen
     */
    public static function elemen(AssessmentPeriod $p): Collection
    {
        return collect(ItemRule::query()->with('item')->where('jenis', JenisAturan::Smkp)
            ->whereIn('measurement_item_id', $p->butir()->where('metode', Metode::Dokumen)->select('measurement_item_id'))
            ->get()->all())->sortBy(fn (ItemRule $r) => self::urutan((string) $r->sumber), SORT_NATURAL)
            ->groupBy(fn (ItemRule $r): string => (string) $r->sumber);
    }

    /**
     * Menyimpan nilai audit, lalu mengisi semua itemnya. Skor yang sudah diganti assessor dibiarkan.
     *
     * @param  array<string, array{tahun_1: float|null, tahun_2: float|null}>  $nilai
     * @return int jumlah item yang terisi
     */
    public static function simpanSmkp(AssessmentPeriod $p, User $user, array $nilai, ?Document $bukti = null): int
    {
        return DB::transaction(function () use ($p, $user, $nilai, $bukti): int {
            $s = Isian::bersama($p, $user, Metode::Dokumen);
            $jumlah = 0;
            foreach (self::elemen($p) as $sumber => $aturan) {
                if (! isset($nilai[$sumber])) {
                    continue;
                }
                SmkpValue::query()->updateOrCreate(['period_id' => $p->id, 'sumber' => $sumber], [...$nilai[$sumber], 'user_id' => $user->id]);
                foreach ($aturan as $r) {
                    $angka = Isian::angkaSmkp($p, $sumber) ?? [];
                    $otomatis = SkorOtomatis::hitung($r, $angka);
                    $butir = ItemMethod::query()->with('item.aturan')->where(['measurement_item_id' => $r->measurement_item_id, 'metode' => Metode::Dokumen])->firstOrFail();
                    Isian::ubah($s, $butir, $user, function (AssessmentScore $x) use ($angka, $otomatis, $bukti): void {
                        $x->fill(['angka' => $angka, 'skor' => $x->na || $x->alasan_ganti ? $x->skor : $otomatis, 'skor_otomatis' => $otomatis]);
                        if ($bukti && $otomatis !== null) {
                            $x->bukti()->updateOrCreate(['document_id' => $bukti->id], ['perlu_ditinjau' => false]);
                        }
                    });
                    $jumlah += $otomatis === null ? 0 : 1;
                }
            }

            return $jumlah;
        });
    }

    /** Menandai semua butir satu parameter sebagai tidak berlaku. */
    public static function tandaiNa(AssessmentSession $s, Parameter $parameter, User $user, string $alasan): int
    {
        return DB::transaction(function () use ($s, $parameter, $user, $alasan): int {
            $butir = $s->butir()->with('item.aturan')->whereHas('item', fn (Builder $q) => $q->where('parameter_id', $parameter->id))->get();
            foreach ($butir as $b) {
                Isian::ubah($s, $b, $user, fn (AssessmentScore $x) => $x->fill(['na' => true, 'skor' => null, 'alasan_ganti' => null, 'catatan' => $alasan]));
            }

            return $butir->count();
        });
    }

    /** Penilaian terakhir di site yang sama sebelum periode ini. */
    public static function periodeLalu(AssessmentPeriod $p): ?AssessmentPeriod
    {
        return AssessmentPeriod::query()->where('site_id', $p->site_id)->whereKeyNot($p->id)->where('mulai', '<=', $p->mulai)->where('id', '<', $p->id)
            ->whereIn('status', [StatusPeriode::Ditutup, StatusPeriode::Terbit])->whereHas('isian', fn (Builder $q) => $q->whereNotNull('kunci_bersama'))
            ->orderByDesc('mulai')->orderByDesc('id')->first();
    }

    /** @return Collection<int, AssessmentScore> kunci: id butir */
    public static function skorLalu(AssessmentSession $s): Collection
    {
        $lalu = $s->bersama() ? self::periodeLalu($s->periode) : null;

        return AssessmentScore::query()->where('sah', true)->with('bukti.dokumen')
            ->whereRelation('isian', 'kunci_bersama', $lalu ? "{$lalu->id}-{$s->metode?->value}" : '')->get()->keyBy('item_method_id');
    }

    /** Membawa dokumen dari periode lalu ke butir yang belum punya bukti. Skornya tidak disalin. */
    public static function pakaiDokumenLalu(AssessmentSession $s, User $user): int
    {
        return DB::transaction(function () use ($s, $user): int {
            $punya = $s->skor()->whereHas('bukti')->pluck('item_method_id')->flip();
            $butir = $s->butir()->with('item.aturan')->get()->keyBy('id');
            $jumlah = 0;
            foreach (self::skorLalu($s) as $id => $lalu) {
                if ($lalu->bukti->isEmpty() || $punya->has($id) || ! $butir->has($id)) {
                    continue;
                }
                Isian::ubah($s, $butir[$id], $user, function (AssessmentScore $x) use ($lalu): void {
                    foreach ($lalu->bukti as $b) {
                        $x->bukti()->firstOrCreate(['document_id' => $b->document_id], ['perlu_ditinjau' => true]);
                    }
                });
                $jumlah++;
            }

            return $jumlah;
        });
    }

    /** Elemen ditulis dengan angka Romawi, jadi urutannya perlu diterjemahkan. */
    private static function urutan(string $sumber): string
    {
        $romawi = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6, 'VII' => 7];
        [$awal, $sisa] = [strtok($sumber, '.'), strstr($sumber, '.') ?: ''];

        return ($romawi[$awal] ?? 9).$sisa;
    }
}
