<?php

namespace App\Filament\Pages;

use App\Skor\DataContoh;
use App\Skor\ScoreCalculator;
use App\Skor\Standar;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Hitungan skor langkah demi langkah dengan data karangan. Tidak ada di server produksi.
 *
 * @phpstan-import-type Hasil from ScoreCalculator
 * @phpstan-import-type HasilParameter from ScoreCalculator
 */
class SimulasiSkor extends Page
{
    protected static ?string $title = 'Simulasi skor';

    protected static ?string $slug = 'simulasi-skor';

    protected static string|UnitEnum|null $navigationGroup = 'Safety Maturity Level';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?int $navigationSort = 9;

    protected string $view = 'filament.simulasi-skor';

    #[Url]
    public string $parameter = '1.1';

    public static function canAccess(): bool
    {
        return ! app()->isProduction() && (auth()->user()?->adminPusat() ?? false);
    }

    /** @return Hasil */
    #[Computed]
    public function hasil(): array
    {
        $standar = Standar::susunan();

        return (new ScoreCalculator)->hitung($standar, DataContoh::skor($standar));
    }

    /** @return HasilParameter */
    public function pilihan(): array
    {
        $semua = array_merge(...array_column($this->hasil()['indikator'], 'parameter'));

        return array_find($semua, fn (array $p) => $p['kode'] === $this->parameter) ?? $semua[0];
    }
}
