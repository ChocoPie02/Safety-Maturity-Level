<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan tambahan milik satu kuesioner, misalnya data responden atau jabatan.
 *
 * @property string $jenis
 * @property bool $is_active
 * @property array<string, mixed> $isi
 */
#[Fillable(['form_id', 'jenis', 'is_active', 'isi'])]
#[Table('builder_sections')]
class BagianBuilder extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'isi' => 'array'];
    }
}
