<?php

namespace App\Models;

use App\Builder\DaftarBagian;
use App\Enums\IzinModul;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LaraZeus\Bolt\Models\Form;

/**
 * @property int $id
 * @property int $module_id
 * @property int|null $site_id
 * @property string $name
 * @property string|null $description
 * @property bool $is_active
 * @property-read Module $module
 * @property-read Collection<int, Bagian> $sections
 * @property-read Collection<int, BagianBuilder> $bagianBuilder
 */
class Kuesioner extends Form
{
    /** @var array<int, string> */
    public array $translatable = [];

    /** @var list<string> */
    protected $appends = [];

    protected static function booted(): void
    {
        // Lebih dahulu dari Bolt, yang akan ikut menghapus semua jawabannya.
        static::deleting(fn (Kuesioner $k) => $k->responses()->withTrashed()->exists() || $k->links()->where('terpakai', '>', 0)->exists() ? false : null);
        parent::booted();
    }

    public function getForeignKey(): string
    {
        return 'form_id';
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /** @param array<string, mixed> $isi */
    public static function buat(array $isi): self
    {
        return DB::transaction(function () use ($isi): self {
            $k = self::query()->create([
                'slug' => Str::lower(Str::random(16)), 'is_active' => true, 'user_id' => auth()->id(), 'options' => [], ...$isi,
            ]);
            $k->sections()->create(['name' => 'Bagian 1', 'ordering' => 1]);
            $k->tulisBagian('responden', DaftarBagian::ambil('responden')->bawaan());

            return $k;
        });
    }

    /** Salinan berisi pertanyaan dan pengaturannya, tanpa link dan jawaban. Dashboardnya menjadi draf. */
    public function salin(string $nama, ?int $siteId): self
    {
        return DB::transaction(function () use ($nama, $siteId): self {
            $baru = self::query()->create([
                'module_id' => $this->module_id, 'site_id' => $siteId, 'name' => $nama, 'description' => $this->description,
                'slug' => Str::lower(Str::random(16)), 'is_active' => true, 'user_id' => auth()->id(), 'options' => $this->options ?? [],
            ]);
            foreach ($this->sections()->with('fields')->get() as $s) {
                $bagian = $baru->sections()->create($s->only(['name', 'description', 'ordering', 'options']));
                foreach ($s->fields as $f) {
                    $bagian->fields()->create($f->only(['name', 'description', 'type', 'ordering', 'options']));
                }
            }
            foreach ($this->bagianBuilder as $b) {
                $isi = $b->jenis === 'dashboard' ? [...$b->isi, 'terbit' => null] : $b->isi;
                $baru->bagianBuilder()->create([...$b->only(['jenis', 'is_active']), 'isi' => $isi]);
            }

            return $baru;
        });
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** @return HasMany<Bagian, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(Bagian::class)->orderBy('ordering')->orderBy('id');
    }

    /** @return HasMany<Respon, $this> */
    public function responses(): HasMany
    {
        return $this->hasMany(Respon::class);
    }

    /** @return HasMany<ShareLink, $this> */
    public function links(): HasMany
    {
        return $this->hasMany(ShareLink::class);
    }

    /** @return HasMany<Participation, $this> */
    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class);
    }

    /** @return HasMany<AssessmentPeriod, $this> */
    public function periode(): HasMany
    {
        return $this->hasMany(AssessmentPeriod::class);
    }

    /** @return HasMany<BagianBuilder, $this> */
    public function bagianBuilder(): HasMany
    {
        return $this->hasMany(BagianBuilder::class);
    }

    /**
     * Isi satu bagian Builder, atau null jika bagian itu tidak dipasang.
     *
     * @return array<string, mixed>|null
     */
    public function isiBagian(string $jenis): ?array
    {
        $b = $this->bagianBuilder->firstWhere('jenis', $jenis);

        return $b?->is_active ? $b->isi : null;
    }

    /** @param array<string, mixed> $isi */
    public function tulisBagian(string $jenis, array $isi): void
    {
        $this->bagianBuilder()->updateOrCreate(['jenis' => $jenis], ['isi' => $isi, 'is_active' => true]);
        $this->unsetRelation('bagianBuilder');
    }

    public function pasang(string $jenis): void
    {
        $lama = $this->bagianBuilder()->firstWhere('jenis', $jenis);
        $this->tulisBagian($jenis, $lama->isi ?? DaftarBagian::ambil($jenis)->bawaan());
    }

    /** Isinya tetap disimpan, supaya kembali saat bagian ini dipasang lagi. */
    public function lepas(string $jenis): void
    {
        $this->bagianBuilder()->where('jenis', $jenis)->update(['is_active' => false]);
        $this->unsetRelation('bagianBuilder');
    }

    /**
     * Pertanyaan menurut urutan yang dilihat responden.
     *
     * @return Collection<int, Pertanyaan>
     */
    public function pertanyaan(): Collection
    {
        $this->loadMissing('sections.fields');

        return new Collection($this->sections->flatMap(fn (Bagian $b) => $b->fields)->all());
    }

    /** Jawabannya dihitung ke skor SML, jadi linknya selalu milik satu periode. */
    public function dinilai(): bool
    {
        return $this->pertanyaan()->contains(fn (Pertanyaan $p) => $p->opsi('butir') !== null);
    }

    public function punyaIdentitas(): bool
    {
        return ($this->isiBagian('responden')['kenal'] ?? null) === 'id';
    }

    /** @return array<string, string> kunci kelompok => nama */
    public function kelompok(): array
    {
        return array_column($this->isiBagian('jabatan')['kelompok'] ?? [], 'nama', 'kunci');
    }

    /**
     * Pengaturan yang saling bergantung tidak boleh terputus. Mengembalikan penjelasan, atau null jika semuanya cocok.
     */
    public function masalahSusunan(): ?string
    {
        $this->unsetRelation('sections')->unsetRelation('bagianBuilder');
        $kelompok = $this->kelompok();
        $lewat = [];

        foreach ($this->sections()->with('fields')->get() as $s) {
            if ($kelompok && array_diff($s->options['kelompok'] ?? [], array_keys($kelompok))) {
                return "Kelompok ini masih dipakai di bagian \"{$s->name}\".";
            }
            foreach ($s->fields as $f) {
                $teks = Str::limit($f->name, 60);
                if ($kelompok && array_diff($f->opsi('kelompok', []), array_keys($kelompok))) {
                    return "Kelompok ini masih dipakai di pertanyaan \"$teks\".";
                }
                if ($syarat = $f->opsi('syarat')) {
                    $sumber = $lewat[$syarat['kunci']] ?? null;
                    if (! $sumber) {
                        return "Pertanyaan \"$teks\" muncul menurut jawaban pertanyaan lain, dan pertanyaan itu harus ada sebelumnya.";
                    }
                    if (array_diff($syarat['nilai'], array_map(strval(...), array_keys($sumber->pilihan())))) {
                        return "Pilihan ini dipakai sebagai syarat munculnya pertanyaan \"$teks\".";
                    }
                }
                $lewat[$f->kunci()] = $f;
            }
        }

        return null;
    }

    /**
     * Kuesioner yang boleh dibuka pengguna ini.
     *
     * @param  Builder<self>  $q
     */
    public function scopeUntuk(Builder $q, User $user): void
    {
        $modul = Module::query()->get()->filter(fn (Module $m) => $user->bisaModul($m, IzinModul::KelolaKuesioner))->modelKeys();
        $q->whereIn('module_id', $modul)
            ->when(! $user->adminPusat(), fn (Builder $q) => $q->where(fn (Builder $q) => $q->whereNull('site_id')->orWhere('site_id', $user->site_id)));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
