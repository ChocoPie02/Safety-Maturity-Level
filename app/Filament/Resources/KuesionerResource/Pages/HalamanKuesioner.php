<?php

namespace App\Filament\Resources\KuesionerResource\Pages;

use App\Filament\Resources\KuesionerResource;
use App\Models\Kuesioner;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;

/** Dasar untuk halaman di dalam satu kuesioner. */
abstract class HalamanKuesioner extends Page
{
    use InteractsWithRecord;

    protected static string $resource = KuesionerResource::class;

    /** Izin di KuesionerPolicy yang diperlukan untuk membuka halaman ini. */
    protected static string $izin = 'view';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        Gate::authorize(static::$izin, $this->record);
    }

    /** Izin diperiksa lagi pada setiap tindakan, karena bisa dicabut saat halaman masih terbuka. */
    public function hydrate(): void
    {
        Gate::authorize(static::$izin, $this->record);
    }

    /** @param array<string, mixed> $parameters */
    public static function canAccess(array $parameters = []): bool
    {
        $k = $parameters['record'] ?? null;

        return parent::canAccess($parameters) && (! $k instanceof Kuesioner || KuesionerResource::pengguna()->can(static::$izin, $k));
    }

    public function kuesioner(): Kuesioner
    {
        $k = $this->getRecord();
        assert($k instanceof Kuesioner);

        return $k;
    }

    public function getHeading(): string|Htmlable
    {
        return $this->kuesioner()->name;
    }

    public function getSubheading(): ?string
    {
        return $this->kuesioner()->is_active ? null : 'Diarsipkan. Semua link berhenti menerima jawaban.';
    }

    public function getBreadcrumbs(): array
    {
        return [KuesionerResource::getUrl() => 'Kuesioner', static::getNavigationLabel()];
    }
}
