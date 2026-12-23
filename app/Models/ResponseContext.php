<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** @property array<string, array{label: string, nilai: string}> $data_umum */
#[Fillable(['response_id', 'share_link_id', 'kunci_kirim', 'site_id', 'site_name', 'department_id', 'department_name', 'kelompok', 'kelompok_nama', 'jabatan', 'jabatan_nama', 'data_umum'])]
class ResponseContext extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'response_id';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['data_umum' => 'array'];
    }
}
