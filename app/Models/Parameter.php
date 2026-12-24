<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $weight
 * @property-read Indicator $indicator
 */
class Parameter extends Model
{
    public $timestamps = false;

    /** @return BelongsTo<Indicator, $this> */
    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class);
    }

    /** @return HasMany<MeasurementItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(MeasurementItem::class)->orderBy('sort');
    }

    public function judul(): string
    {
        return "{$this->code} {$this->name}";
    }
}
