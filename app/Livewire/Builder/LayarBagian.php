<?php

namespace App\Livewire\Builder;

use App\Models\Kuesioner;
use Closure;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/** Dasar layar pengaturan satu bagian Builder. */
abstract class LayarBagian extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    #[Locked]
    public Kuesioner $kuesioner;

    public function booted(): void
    {
        Gate::authorize('update', $this->kuesioner);
    }

    /**
     * Menyimpan hanya jika bagian lain yang bergantung padanya tetap cocok.
     *
     * @param  Closure(): ?string  $kerja  mengembalikan penjelasan jika tidak bisa disimpan
     */
    protected function ubah(Closure $kerja, ?string $berhasil = null): bool
    {
        DB::beginTransaction();
        try {
            $masalah = $kerja() ?? $this->kuesioner->masalahSusunan();
            $masalah ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        $this->kuesioner->unsetRelations();

        if ($masalah) {
            Notification::make()->danger()->title('Belum disimpan')->body($masalah)->persistent()->send();

            return false;
        }
        $this->dispatch('susunan-berubah');
        if ($berhasil) {
            Notification::make()->success()->title($berhasil)->send();
        }

        return true;
    }
}
