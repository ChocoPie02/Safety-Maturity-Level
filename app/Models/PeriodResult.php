<?php

namespace App\Models;

use App\Skor\ScoreCalculator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Hasil satu periode yang dibekukan saat dipublikasikan.
 *
 * @phpstan-import-type Hasil from ScoreCalculator
 *
 * @property int $period_id
 * @property int $versi
 * @property float $persen
 * @property int $level
 * @property Hasil $hasil
 * @property array<string, list<string>> $rubrik kode item => lima rubrik yang berlaku saat itu
 * @property string|null $alasan alasan menerbitkan sebelum lengkap
 * @property Carbon $terbit_pada
 * @property Carbon|null $ditarik_pada
 * @property string|null $alasan_ditarik
 * @property-read AssessmentPeriod $periode
 */
#[Fillable(['versi', 'persen', 'level', 'hasil', 'rubrik', 'alasan', 'user_id', 'terbit_pada', 'ditarik_pada', 'ditarik_oleh', 'alasan_ditarik'])]
class PeriodResult extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<AssessmentPeriod, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(AssessmentPeriod::class, 'period_id');
    }

    /** @param Builder<self> $q */
    public function scopeBerlaku(Builder $q): void
    {
        $q->whereNull('ditarik_pada');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['persen' => 'float', 'hasil' => 'array', 'rubrik' => 'array', 'terbit_pada' => 'datetime', 'ditarik_pada' => 'datetime'];
    }
}
