<?php

namespace App\Models;

use App\Enums\StatusProgram;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Program perbaikan untuk satu parameter di bawah target.
 *
 * @property int $id
 * @property int $period_id
 * @property int $parameter_id
 * @property float $persen
 * @property float $dampak
 * @property string $tindakan
 * @property string|null $penanggung_jawab
 * @property Carbon|null $tenggat
 * @property StatusProgram $status
 * @property string|null $catatan
 * @property bool $disunting
 * @property-read Parameter $parameter
 */
#[Fillable(['parameter_id', 'persen', 'dampak', 'tindakan', 'penanggung_jawab', 'tenggat', 'status', 'catatan', 'disunting', 'user_id'])]
class ImprovementProgram extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'belum', 'disunting' => false];

    /** @return BelongsTo<Parameter, $this> */
    public function parameter(): BelongsTo
    {
        return $this->belongsTo(Parameter::class);
    }

    public function terlambat(): bool
    {
        return $this->status !== StatusProgram::Selesai && $this->tenggat !== null && $this->tenggat->lt(today());
    }

    public function sebutanStatus(): string
    {
        return $this->terlambat() ? 'Terlambat' : $this->status->getLabel();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['persen' => 'float', 'dampak' => 'float', 'tenggat' => 'date', 'status' => StatusProgram::class, 'disunting' => 'boolean'];
    }
}
