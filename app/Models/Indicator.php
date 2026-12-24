<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $weight
 */
class Indicator extends Model
{
    public $timestamps = false;

    /** @return HasMany<Parameter, $this> */
    public function parameters(): HasMany
    {
        return $this->hasMany(Parameter::class)->orderBy('sort');
    }

    /** @return HasManyThrough<MeasurementItem, Parameter, $this> */
    public function items(): HasManyThrough
    {
        return $this->hasManyThrough(MeasurementItem::class, Parameter::class)->where('is_active', true);
    }

    public function judul(): string
    {
        return "{$this->code} {$this->name}";
    }
}
