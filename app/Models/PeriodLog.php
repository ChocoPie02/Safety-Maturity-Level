<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Kejadian penting dalam satu periode. Tidak bisa diubah dari layar mana pun.
 *
 * @property string $kejadian
 * @property string|null $rincian
 * @property string|null $alasan
 * @property Carbon $created_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'kejadian', 'rincian', 'alasan'])]
class PeriodLog extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
