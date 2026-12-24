<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Catatan bahwa seseorang sudah mengisi. Tidak terhubung ke jawabannya.
 *
 * @property Carbon $tanggal
 */
#[Fillable(['form_id', 'employee_id', 'period_id', 'jabatan', 'jabatan_nama', 'tanggal'])]
class Participation extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'employee_id';

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
