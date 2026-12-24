<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Latihan menyamakan persepsi: dua assessor menilai butir yang sama secara terpisah.
 *
 * @property int $id
 * @property int $period_id
 * @property string $nama
 * @property list<int> $butir
 * @property int $assessor_a
 * @property int $assessor_b
 * @property-read AssessmentPeriod $periode
 * @property-read User $a
 * @property-read User $b
 * @property-read Collection<int, AssessmentSession> $isian
 */
#[Fillable(['period_id', 'nama', 'butir', 'assessor_a', 'assessor_b', 'user_id'])]
class Calibration extends Model
{
    public const SELISIH = 2;

    /** @return BelongsTo<AssessmentPeriod, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(AssessmentPeriod::class, 'period_id');
    }

    /** @return BelongsTo<User, $this> */
    public function a(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_a');
    }

    /** @return BelongsTo<User, $this> */
    public function b(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_b');
    }

    /** @return HasMany<AssessmentSession, $this> */
    public function isian(): HasMany
    {
        return $this->hasMany(AssessmentSession::class, 'calibration_id');
    }

    /** Hasilnya baru terbuka setelah keduanya mengirim, supaya penilaiannya tetap terpisah. */
    public function selesai(): bool
    {
        return $this->isian->filter->terkirim()->count() === 2;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['butir' => 'array'];
    }
}
