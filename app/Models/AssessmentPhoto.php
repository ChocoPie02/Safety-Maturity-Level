<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $path
 * @property-read AssessmentScore $skor
 */
#[Fillable(['path', 'ukuran', 'user_id'])]
class AssessmentPhoto extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<AssessmentScore, $this> */
    public function skor(): BelongsTo
    {
        return $this->belongsTo(AssessmentScore::class, 'score_id');
    }
}
