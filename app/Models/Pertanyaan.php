<?php

namespace App\Models;

use App\Enums\JenisPertanyaan;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use LaraZeus\Bolt\Models\Field;
use LogicException;

/**
 * Pengaturannya di kolom options: htmlId (kunci tetap), is_active, is_required, pilihan,
 * label_skala, min, maks, kelompok, syarat {kunci, nilai}, dan butir (item_methods.id) untuk pertanyaan SML.
 *
 * @property int $id
 * @property int $section_id
 * @property string $name
 * @property string|null $description
 * @property string $type
 * @property int $ordering
 * @property array<string, mixed>|null $options
 * @property-read Bagian $section
 */
class Pertanyaan extends Field
{
    /** Pengaturan yang mengubah arti jawaban lama. */
    private const TERKUNCI = ['htmlId', 'pilihan', 'label_skala', 'butir'];

    /** @var array<int, string> */
    public array $translatable = [];

    protected static function booted(): void
    {
        static::creating(function (Pertanyaan $p): void {
            $p->options = ['htmlId' => self::kunciBaru(), 'is_active' => true, 'is_required' => true, ...($p->options ?? [])];
        });
        static::updating(function (Pertanyaan $p): void {
            if (! $p->isDirty(['type', 'options', 'name', 'description']) || ! $p->punyaJawaban()) {
                return;
            }
            $lama = $p->getOriginal('options') ?? [];
            foreach (self::TERKUNCI as $k) {
                if (($lama[$k] ?? null) != ($p->options[$k] ?? null)) {
                    throw new LogicException('Pilihan pertanyaan yang sudah dijawab tidak bisa diubah.');
                }
            }
            if ($p->isDirty('type')) {
                throw new LogicException('Jenis pertanyaan yang sudah dijawab tidak bisa diubah.');
            }
            if ($p->isDirty(['name', 'description'])) {
                $teks = fn (?string $n, ?string $k): string => trim($n."\n".$k);
                QuestionChange::query()->create([
                    'field_id' => $p->id, 'user_id' => auth()->id(),
                    'lama' => $teks($p->getOriginal('name'), $p->getOriginal('description')), 'baru' => $teks($p->name, $p->description),
                ]);
            }
        });
        // Lebih dahulu dari Bolt, yang akan ikut menghapus jawabannya.
        static::deleting(fn (Pertanyaan $p) => $p->punyaJawaban() ? false : null);
        parent::booted();
    }

    public static function kunciBaru(): string
    {
        return Str::lower(Str::random(8));
    }

    public function getForeignKey(): string
    {
        return 'field_id';
    }

    /** @return BelongsTo<Bagian, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Bagian::class, 'section_id');
    }

    /** @return HasMany<ButirJawaban, $this> */
    public function fieldResponses(): HasMany
    {
        return $this->hasMany(ButirJawaban::class);
    }

    /** @return HasMany<QuestionChange, $this> */
    public function perubahan(): HasMany
    {
        return $this->hasMany(QuestionChange::class);
    }

    public function jenis(): JenisPertanyaan
    {
        return JenisPertanyaan::from($this->type);
    }

    public function opsi(string $nama, mixed $bawaan = null): mixed
    {
        return $this->options[$nama] ?? $bawaan;
    }

    public function kunci(): string
    {
        return $this->opsi('htmlId');
    }

    /** @return array<string, string> */
    public function pilihan(): array
    {
        return $this->jenis()->pilihan($this->options ?? []);
    }

    public function punyaJawaban(): bool
    {
        return $this->fieldResponses()->withTrashed()->exists();
    }
}
