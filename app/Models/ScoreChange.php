<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Perubahan skor yang sudah ikut dihitung.
 *
 * @property int|null $user_id
 * @property array<string, mixed> $lama
 * @property array<string, mixed> $baru
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'lama', 'baru'])]
class ScoreChange extends Model
{
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['lama' => 'array', 'baru' => 'array'];
    }
}
