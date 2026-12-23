<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use LaraZeus\Bolt\Models\Response;

/**
 * Satu kali pengisian. Tidak menyimpan siapa pengisinya.
 *
 * @property int $id
 * @property int $form_id
 * @property Carbon $created_at
 * @property-read ResponseContext $konteks
 */
class Respon extends Response
{
    /** @var list<string> */
    protected $with = [];

    public function getForeignKey(): string
    {
        return 'response_id';
    }

    /** @return HasMany<ButirJawaban, $this> */
    public function fieldsResponses(): HasMany
    {
        return $this->hasMany(ButirJawaban::class);
    }

    /** @return HasOne<ResponseContext, $this> */
    public function konteks(): HasOne
    {
        return $this->hasOne(ResponseContext::class);
    }

    /** @return BelongsTo<Kuesioner, $this> */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Kuesioner::class, 'form_id');
    }
}
