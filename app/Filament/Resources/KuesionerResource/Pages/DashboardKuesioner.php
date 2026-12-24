<?php

namespace App\Filament\Resources\KuesionerResource\Pages;

use App\Dashboard\Papan;
use App\Filament\Resources\KuesionerResource;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/** Dashboard kuesioner ini, sama dengan yang dilihat pembaca dashboard. */
class DashboardKuesioner extends HalamanKuesioner
{
    protected static ?string $title = 'Dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected string $view = 'filament.kuesioner.dashboard';

    public function terbit(): bool
    {
        return Papan::boleh(KuesionerResource::pengguna(), $this->kuesioner());
    }
}
