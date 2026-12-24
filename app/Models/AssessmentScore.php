<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Skor satu butir di satu isian.
 *
 * @property int $id
 * @property int $session_id
 * @property int $item_method_id
 * @property int|null $skor
 * @property bool $na
 * @property string|null $catatan justifikasi, atau alasan jika N/A
 * @property array<string, float|bool|null>|null $angka
 * @property int|null $skor_otomatis
 * @property string|null $alasan_ganti
 * @property bool $sah
 * @property int $versi
 * @property int|null $user_id
 * @property Carbon $updated_at
 * @property-read AssessmentSession $isian
 * @property-read ItemMethod $butir
 * @property-read User|null $user
 * @property-read Collection<int, AssessmentPhoto> $foto
 * @property-read Collection<int, EvidenceLink> $bukti
 */
#[Fillable(['item_method_id', 'skor', 'na', 'catatan', 'angka', 'skor_otomatis', 'alasan_ganti', 'sah', 'versi', 'user_id'])]
class AssessmentScore extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['na' => false, 'sah' => false, 'versi' => 0];

    /** @return BelongsTo<AssessmentSession, $this> */
    public function isian(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class, 'session_id');
    }

    /** @return BelongsTo<ItemMethod, $this> */
    public function butir(): BelongsTo
    {
        return $this->belongsTo(ItemMethod::class, 'item_method_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<AssessmentPhoto, $this> */
    public function foto(): HasMany
    {
        return $this->hasMany(AssessmentPhoto::class, 'score_id')->orderBy('id');
    }

    /** @return HasMany<EvidenceLink, $this> */
    public function bukti(): HasMany
    {
        return $this->hasMany(EvidenceLink::class, 'score_id')->orderBy('id');
    }

    /** @return HasMany<ScoreChange, $this> */
    public function perubahan(): HasMany
    {
        return $this->hasMany(ScoreChange::class, 'score_id')->latest('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['skor' => 'integer', 'na' => 'boolean', 'angka' => 'array', 'skor_otomatis' => 'integer', 'sah' => 'boolean', 'versi' => 'integer'];
    }
}
