<?php

namespace App\Skor;

use App\Models\Indicator;
use App\Models\ItemMethod;
use App\Models\MeasurementItem;
use App\Models\Parameter;

/**
 * Menyiapkan standar dari database untuk ScoreCalculator.
 *
 * @phpstan-import-type Indikator from ScoreCalculator
 */
final class Standar
{
    /**
     * @param  list<string>|null  $indikator  kode indikator yang dinilai; null berarti semuanya
     * @return list<Indikator>
     */
    public static function susunan(?array $indikator = null): array
    {
        return array_values(Indicator::query()->with(['parameters.items' => fn ($q) => $q->where('is_active', true)->with('methods')])
            ->when($indikator, fn ($q) => $q->whereIn('code', $indikator))->orderBy('sort')->get()
            ->map(fn (Indicator $i) => [
                'kode' => $i->code, 'nama' => $i->name, 'bobot' => (float) $i->weight,
                'parameter' => array_values($i->parameters->map(fn (Parameter $p) => [
                    'kode' => $p->code, 'nama' => $p->name, 'bobot' => (float) $p->weight,
                    'item' => array_values($p->items->map(fn (MeasurementItem $x) => [
                        'kode' => $x->code, 'nama' => $x->name,
                        'butir' => array_values($x->methods->map(fn (ItemMethod $b) => ['id' => $b->id, 'metode' => $b->metode->value, 'kelompok' => $b->kelompok->value])->all()),
                    ])->all()),
                ])->all()),
            ])->all());
    }
}
