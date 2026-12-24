<?php

namespace App\Filament\Resources\KuesionerResource\Pages;

use App\Filament\Resources\KuesionerResource;
use App\Models\Site;
use App\Penilaian\Pemenuhan;
use App\Sampling\Sampel;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * Pemenuhan target untuk kuesioner tanpa periode. Kuesioner SML memakai halaman Sampel di periodenya.
 *
 * @phpstan-import-type Kelompok from Pemenuhan
 */
class SampelKuesioner extends HalamanKuesioner
{
    protected static ?string $title = 'Sampel';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected string $view = 'filament.kuesioner.sampel';

    #[Url]
    public string $site = '';

    /** @return array<int, string> */
    public function daftarSite(): array
    {
        $user = KuesionerResource::pengguna();
        $milik = $user->adminPusat() ? $this->kuesioner()->site_id : $user->site_id;

        return Site::query()->where('is_active', true)->when($milik || ! $user->adminPusat(), fn (Builder $q) => $q->whereKey($milik))->orderBy('name')->pluck('name', 'id')->all();
    }

    public function siteKini(): ?int
    {
        return isset($this->daftarSite()[(int) $this->site]) ? (int) $this->site : array_key_first($this->daftarSite());
    }

    /** @return list<Kelompok> */
    public function kelompok(): array
    {
        return $this->siteKini() ? Pemenuhan::kuesioner($this->kuesioner(), $this->siteKini()) : [];
    }

    public function belumBerpasangan(): int
    {
        return $this->siteKini() ? Sampel::belumBerpasangan($this->kuesioner(), $this->siteKini()) : 0;
    }
}
