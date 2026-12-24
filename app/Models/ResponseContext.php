<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, array{label: string, nilai: string}> $data_umum
 * @property int $site_id
 * @property int|null $period_id
 * @property string|null $kelompok
 * @property string|null $kelompok_nama
 * @property bool $sah jawaban yang tidak sah tetap tersimpan, tetapi tidak dihitung
 * @property list<string>|null $tanda
 */
#[Fillable(['response_id', 'share_link_id', 'period_id', 'kunci_kirim', 'site_id', 'site_name', 'department_id', 'department_name', 'kelompok', 'kelompok_nama', 'jabatan', 'jabatan_nama', 'data_umum', 'sah', 'tanda', 'alasan_tidak_sah'])]
class ResponseContext extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'response_id';

    /** @return BelongsTo<AssessmentPeriod, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(AssessmentPeriod::class, 'period_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['data_umum' => 'array', 'sah' => 'boolean', 'tanda' => 'array'];
    }
}
