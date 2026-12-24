<?php

namespace App\Models\Concerns;

use App\Models\MasterChange;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Mencatat siapa mengubah apa pada data master. Isi KOLOM adalah nama kolom => nama yang dibaca admin.
 *
 * @mixin Model
 */
trait MencatatPerubahan
{
    abstract public function judulPerubahan(): string;

    /** @return array<string, string> */
    abstract public static function kolomTercatat(): array;

    protected static function bootMencatatPerubahan(): void
    {
        static::updated(function (self $data): void {
            foreach (array_intersect_key(static::kolomTercatat(), $data->getChanges()) as $kolom => $nama) {
                $data->catat($kolom, $data->getOriginal($kolom), $data->getAttribute($kolom));
            }
        });
        static::deleted(fn (self $data) => $data->catat('hapus', $data->judulPerubahan(), null));
    }

    /** @return MorphMany<MasterChange, $this> */
    public function perubahan(): MorphMany
    {
        return $this->morphMany(MasterChange::class, 'data')->latest('id');
    }

    private function catat(string $kolom, mixed $lama, mixed $baru): void
    {
        $teks = fn (mixed $x): ?string => is_bool($x) ? ($x ? 'Ya' : 'Tidak') : (is_array($x) ? json_encode($x, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : ($x === null ? null : (string) $x));
        $this->perubahan()->create([
            'judul' => mb_substr($this->judulPerubahan(), 0, 255), 'user_id' => auth()->id(),
            'kolom' => $kolom, 'lama' => $teks($lama), 'baru' => $teks($baru),
        ]);
    }
}
