<?php

namespace App\Models;

use App\Models\Concerns\MencatatPerubahan;
use App\Skor\MaturityLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Satu item pengukuran SML. Kode dan induknya tetap, karena menentukan bobot.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string $rubrik_1
 * @property string $rubrik_2
 * @property string $rubrik_3
 * @property string $rubrik_4
 * @property string $rubrik_5
 * @property string|null $dokumen
 * @property string|null $perlu_ditinjau
 * @property bool $is_active
 * @property-read Parameter $parameter
 * @property-read Collection<int, ItemMethod> $methods
 * @property-read ItemRule|null $aturan
 */
#[Fillable(['name', 'rubrik_1', 'rubrik_2', 'rubrik_3', 'rubrik_4', 'rubrik_5', 'dokumen', 'perlu_ditinjau', 'is_active'])]
class MeasurementItem extends Model
{
    use MencatatPerubahan;

    public static function kolomTercatat(): array
    {
        $rubrik = [];
        foreach (MaturityLevel::cases() as $l) {
            $rubrik["rubrik_{$l->value}"] = "Rubrik {$l->value} ({$l->name})";
        }

        return ['name' => 'Nama', ...$rubrik, 'dokumen' => 'Dokumen yang diperiksa', 'perlu_ditinjau' => 'Catatan tinjauan', 'is_active' => 'Aktif'];
    }

    public function judulPerubahan(): string
    {
        return "Item {$this->code}";
    }

    /** @return BelongsTo<Parameter, $this> */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(Parameter::class);
    }

    /** @return HasMany<ItemMethod, $this> */
    public function methods(): HasMany
    {
        return $this->hasMany(ItemMethod::class)->orderBy('id');
    }

    /** @return HasOne<ItemRule, $this> */
    public function aturan(): HasOne
    {
        return $this->hasOne(ItemRule::class);
    }

    /** @return array<int, string> level => isi rubrik */
    public function rubrik(): array
    {
        return array_map(fn (int $n): string => $this->getAttribute("rubrik_$n"), array_combine(range(1, 5), range(1, 5)));
    }

    /** @param Builder<self> $q */
    public function scopePerluDitinjau(Builder $q): void
    {
        $q->where(fn (Builder $q) => $q->whereNotNull('perlu_ditinjau')->orWhereHas('methods', fn (Builder $q) => $q->whereNotNull('perlu_ditinjau')));
    }

    /** @param Builder<self> $q */
    public function scopeCari(Builder $q, string $kata): void
    {
        $kata = addcslashes(trim($kata), '%_\\');
        $q->when($kata !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('code', 'like', "$kata%")->orWhere('name', 'like', "%$kata%")));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
