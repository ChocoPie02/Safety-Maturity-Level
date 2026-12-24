<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Nilai satu elemen audit internal SMKP pada dua tahun terakhir.
 *
 * @property string $sumber
 * @property float|null $tahun_1
 * @property float|null $tahun_2
 */
#[Fillable(['period_id', 'sumber', 'tahun_1', 'tahun_2', 'user_id'])]
class SmkpValue extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['tahun_1' => 'float', 'tahun_2' => 'float'];
    }
}
