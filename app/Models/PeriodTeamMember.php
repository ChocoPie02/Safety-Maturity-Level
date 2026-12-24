<?php

namespace App\Models;

use App\Enums\PeranTim;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $nama
 * @property PeranTim $peran
 * @property string|null $no_registrasi
 */
#[Fillable(['nama', 'peran', 'no_registrasi'])]
class PeriodTeamMember extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['peran' => PeranTim::class];
    }
}
