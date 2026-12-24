<?php

namespace App\Filament\Resources\KuesionerResource\Pages;

use App\Filament\Resources\KuesionerResource;
use App\Kuesioner\Rekap;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/** Hitungan jawaban tiap pertanyaan. */
class RekapKuesioner extends HalamanKuesioner
{
    protected static ?string $title = 'Rekap';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected string $view = 'filament.kuesioner.rekap';

    #[Url]
    public string $periode = '';

    #[Url]
    public string $site = '';

    #[Url]
    public string $kelompok = '';

    #[Url]
    public string $bulan = '';

    public function rekap(): Rekap
    {
        return new Rekap($this->kuesioner(), KuesionerResource::pengguna(), (int) $this->site ?: null, $this->kelompok ?: null, $this->bulan ?: null, (int) $this->periode ?: null);
    }
}
