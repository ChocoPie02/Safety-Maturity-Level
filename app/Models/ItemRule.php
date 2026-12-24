<?php

namespace App\Models;

use App\Enums\JenisAturan;
use App\Models\Concerns\MencatatPerubahan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Batas angka satu item yang skornya bisa dihitung otomatis.
 *
 * @phpstan-type Batas array{tanda: string, nilai: float|int}
 *
 * @property int $measurement_item_id
 * @property JenisAturan $jenis
 * @property string|null $sumber kode elemen audit SMKP
 * @property string $sebutan
 * @property float|null $maks
 * @property array<int|string, Batas> $batas kunci: skor 5 sampai 2
 * @property string|null $syarat syarat selain angka yang harus dipastikan assessor
 * @property-read MeasurementItem $item
 */
#[Fillable(['measurement_item_id', 'jenis', 'sumber', 'sebutan', 'maks', 'batas', 'syarat'])]
class ItemRule extends Model
{
    use MencatatPerubahan;

    public static function kolomTercatat(): array
    {
        return ['batas' => 'Batas angka', 'syarat' => 'Syarat selain angka'];
    }

    public function judulPerubahan(): string
    {
        return "Item {$this->item->code}, skor otomatis";
    }

    /** @return BelongsTo<MeasurementItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(MeasurementItem::class, 'measurement_item_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['jenis' => JenisAturan::class, 'maks' => 'float', 'batas' => 'array'];
    }
}
