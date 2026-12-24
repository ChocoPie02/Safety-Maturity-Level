<?php

namespace App\Filament\Resources\PeriodeResource\Pages;

use App\Exceptions\PeriodeDitolak;
use App\Filament\Resources\KuesionerResource;
use App\Filament\Resources\PeriodeResource;
use App\Models\AssessmentPeriod;
use Closure;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Gate;

/** Dasar untuk halaman di dalam satu periode. */
abstract class HalamanPeriode extends Page
{
    use InteractsWithRecord;

    protected static string $resource = PeriodeResource::class;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        Gate::authorize('view', $this->record);
    }

    /** Izin diperiksa lagi pada setiap tindakan, karena bisa dicabut saat halaman masih terbuka. */
    public function hydrate(): void
    {
        Gate::authorize('update', $this->record);
    }

    /** @param array<string, mixed> $parameters */
    public static function canAccess(array $parameters = []): bool
    {
        $p = $parameters['record'] ?? null;

        return parent::canAccess($parameters) && (! $p instanceof AssessmentPeriod || KuesionerResource::pengguna()->can('view', $p));
    }

    public function periode(): AssessmentPeriod
    {
        $p = $this->getRecord();
        assert($p instanceof AssessmentPeriod);

        return $p;
    }

    /** Menjalankan satu langkah dan menampilkan alasannya jika ditolak. */
    protected function jalankan(Closure $kerja, string $berhasil): bool
    {
        try {
            $kerja();
        } catch (PeriodeDitolak $e) {
            Notification::make()->danger()->title('Belum bisa dijalankan')->body($e->getMessage())->persistent()->send();

            return false;
        }
        Notification::make()->success()->title($berhasil)->send();

        return true;
    }

    public function getHeading(): string
    {
        return $this->periode()->nama;
    }

    public function getSubheading(): string
    {
        $p = $this->periode();

        return "{$p->site->name}, {$p->mulai->translatedFormat('j M Y')} sampai {$p->selesai->translatedFormat('j M Y')}. Status: {$p->status->getLabel()}.";
    }

    public function getBreadcrumbs(): array
    {
        return [PeriodeResource::getUrl() => 'Periode penilaian', static::getNavigationLabel()];
    }
}
