<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $data_type
 * @property string $judul
 * @property string $kolom
 * @property string|null $lama
 * @property string|null $baru
 * @property string|null $catatan
 * @property Carbon $created_at
 * @property-read User|null $user
 */
#[Fillable(['data_type', 'data_id', 'judul', 'user_id', 'kolom', 'lama', 'baru', 'catatan'])]
class MasterChange extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function namaKolom(): string
    {
        return $this->kolom === 'hapus' ? 'Dihapus' : (($this->data_type)::kolomTercatat()[$this->kolom] ?? $this->kolom);
    }

    /** Tanpa pengguna berarti diperbaiki saat data diambil dari Excel. */
    public function oleh(): string
    {
        return $this->user->name ?? ($this->catatan ? 'Dari Excel' : 'Akun tidak dikenal');
    }
}
