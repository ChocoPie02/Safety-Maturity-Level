<?php

namespace App\Models;

use App\Enums\CaraSampel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Target satu kelompok pada satu periode, disalin dari Builder saat periode dibuat.
 *
 * @property string $kunci
 * @property string $nama
 * @property CaraSampel $cara
 * @property float|null $nilai
 * @property-read Collection<int, SamplingTarget> $jabatan
 */
#[Fillable(['kunci', 'nama', 'cara', 'nilai', 'urutan'])]
class SamplingGroup extends Model
{
    public $timestamps = false;

    /** @return HasMany<SamplingTarget, $this> */
    public function jabatan(): HasMany
    {
        return $this->hasMany(SamplingTarget::class)->orderBy('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['cara' => CaraSampel::class, 'nilai' => 'float'];
    }
}
