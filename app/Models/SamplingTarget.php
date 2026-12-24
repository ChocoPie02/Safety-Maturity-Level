<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $kunci
 * @property string $nama
 * @property int $karyawan
 * @property int|null $target
 */
#[Fillable(['kunci', 'nama', 'karyawan', 'target'])]
class SamplingTarget extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['karyawan' => 'integer', 'target' => 'integer'];
    }
}
