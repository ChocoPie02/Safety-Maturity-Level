<?php

namespace App\Models;

use App\Enums\PemicuPenilaian;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $site_id
 * @property PemicuPenilaian $jenis
 * @property Carbon $tanggal
 * @property string|null $catatan
 */
#[Fillable(['site_id', 'jenis', 'tanggal', 'catatan', 'user_id'])]
class SiteTrigger extends Model
{
    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['jenis' => PemicuPenilaian::class, 'tanggal' => 'date'];
    }
}
