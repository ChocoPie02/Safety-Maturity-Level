<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Bukti berupa berkas atau tautan. Disimpan satu kali, lalu dipakai banyak butir.
 *
 * @property int $id
 * @property int $site_id
 * @property string $judul
 * @property string|null $path
 * @property string|null $nama_berkas
 * @property string|null $url
 * @property Carbon|null $tanggal
 * @property Carbon|null $berlaku_sampai
 * @property-read Site $site
 */
#[Fillable(['site_id', 'judul', 'path', 'nama_berkas', 'ukuran', 'url', 'tanggal', 'berlaku_sampai', 'user_id'])]
class Document extends Model
{
    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return HasMany<EvidenceLink, $this> */
    public function dipakai(): HasMany
    {
        return $this->hasMany(EvidenceLink::class);
    }

    public function kedaluwarsa(): bool
    {
        return $this->berlaku_sampai !== null && $this->berlaku_sampai->lt(today());
    }

    public function alamat(): string
    {
        return $this->url ?? route('dokumen', $this);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['tanggal' => 'date', 'berlaku_sampai' => 'date'];
    }
}
