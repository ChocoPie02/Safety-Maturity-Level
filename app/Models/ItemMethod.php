<?php

namespace App\Models;

use App\Enums\KelompokSasaran;
use App\Enums\Metode;
use App\Models\Concerns\MencatatPerubahan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu butir isian: item yang dinilai dengan satu metode untuk satu kelompok.
 *
 * @property int $id
 * @property Metode $metode
 * @property KelompokSasaran $kelompok
 * @property string|null $pertanyaan
 * @property string|null $perlu_ditinjau
 * @property string|null $usulan
 * @property int $urutan
 * @property-read MeasurementItem $item
 */
#[Fillable(['pertanyaan', 'perlu_ditinjau', 'usulan'])]
class ItemMethod extends Model
{
    use MencatatPerubahan;

    protected static function booted(): void
    {
        // Pertanyaan yang sudah ditulis ulang tidak perlu ditinjau lagi.
        static::updating(fn (ItemMethod $b) => $b->isDirty('pertanyaan') ? $b->fill(['perlu_ditinjau' => null, 'usulan' => null]) : null);
    }

    public static function kolomTercatat(): array
    {
        return ['pertanyaan' => 'Pertanyaan'];
    }

    public function judulPerubahan(): string
    {
        return "Item {$this->item->code}, {$this->judul()}";
    }

    public function judul(): string
    {
        return $this->metode->getLabel().($this->kelompok === KelompokSasaran::Umum ? '' : ' '.$this->kelompok->getLabel());
    }

    /** @return BelongsTo<MeasurementItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(MeasurementItem::class, 'measurement_item_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['metode' => Metode::class, 'kelompok' => KelompokSasaran::class];
    }
}
