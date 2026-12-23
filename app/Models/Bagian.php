<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LaraZeus\Bolt\Models\Section;

/**
 * Kelompok pertanyaan di dalam satu kuesioner.
 *
 * @property int $id
 * @property int $form_id
 * @property string $name
 * @property string|null $description
 * @property array<string, mixed>|null $options
 * @property-read Kuesioner $form
 * @property-read Collection<int, Pertanyaan> $fields
 */
class Bagian extends Section
{
    /** @var array<int, string> */
    public array $translatable = [];

    protected static function booted(): void
    {
        static::deleting(fn (Bagian $b) => $b->punyaJawaban() ? false : null);
        parent::booted();
    }

    public function getForeignKey(): string
    {
        return 'section_id';
    }

    /** @return HasMany<Pertanyaan, $this> */
    public function fields(): HasMany
    {
        return $this->hasMany(Pertanyaan::class)->orderBy('ordering')->orderBy('id');
    }

    /** @return BelongsTo<Kuesioner, $this> */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Kuesioner::class, 'form_id');
    }

    public function punyaJawaban(): bool
    {
        return ButirJawaban::withTrashed()->whereIn('field_id', $this->fields()->withTrashed()->select('id'))->exists();
    }
}
