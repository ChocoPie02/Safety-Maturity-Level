<?php

namespace App\Livewire\Builder;

use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;

/**
 * Bagian Builder yang berbentuk satu formulir dengan tombol simpan.
 *
 * @property-read Schema $form
 */
abstract class LayarIsian extends LayarBagian
{
    /** @var array<string, mixed>|null */
    public ?array $data = [];

    abstract protected function jenis(): string;

    /** @return list<Component> */
    abstract protected function isian(): array;

    /**
     * @param  array<string, mixed>  $isi
     * @return string|null penjelasan jika isian ini tidak bisa disimpan
     */
    protected function periksa(array $isi): ?string
    {
        return null;
    }

    public function mount(): void
    {
        $this->form->fill($this->kuesioner->isiBagian($this->jenis()) ?? []);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Form::make($this->isian())->livewireSubmitHandler('simpan')
                ->footer([Actions::make([Action::make('simpan')->label('Simpan perubahan')->submit('simpan')])]),
        ]);
    }

    public function simpan(): void
    {
        $isi = $this->form->getState();
        $this->ubah(function () use ($isi): ?string {
            if ($masalah = $this->periksa($isi)) {
                return $masalah;
            }
            $this->kuesioner->tulisBagian($this->jenis(), $isi);

            return null;
        }, 'Perubahan tersimpan');
    }

    public function render(): View
    {
        return view('livewire.builder.isian');
    }
}
