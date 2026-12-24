<?php

namespace App\Livewire\Builder;

use App\Enums\CaraSampel;
use App\Models\Kuesioner;
use App\Sampling\Sampel;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class Sampling extends LayarIsian
{
    protected function jenis(): string
    {
        return 'sampling';
    }

    public function mount(): void
    {
        $this->form->fill(['kelompok' => array_map(fn (array $g) => [...$g, 'cara' => $g['cara']->value], self::susunan($this->kuesioner))]);
    }

    /**
     * Selalu satu baris untuk tiap kelompok yang ada di bagian Jabatan sekarang.
     *
     * @return list<array{kelompok: string, nama: string, cara: CaraSampel, nilai: float|null}>
     */
    public static function susunan(Kuesioner $k): array
    {
        $aturan = array_column($k->isiBagian('sampling')['kelompok'] ?? [], null, 'kelompok');
        $hasil = [];
        foreach ($k->isiBagian('jabatan') === null ? [Sampel::SEMUA => 'Semua karyawan'] : $k->kelompok() as $kunci => $nama) {
            $a = $aturan[$kunci] ?? null;
            $cara = CaraSampel::from($a['cara'] ?? CaraSampel::Slovin->value);
            $hasil[] = ['kelompok' => (string) $kunci, 'nama' => $nama, 'cara' => $cara, 'nilai' => $a ? (isset($a['nilai']) ? (float) $a['nilai'] : null) : $cara->nilaiBawaan()];
        }

        return $hasil;
    }

    protected function isian(): array
    {
        $cara = fn (Get $get): CaraSampel => $get('cara') instanceof CaraSampel ? $get('cara') : CaraSampel::from((string) ($get('cara') ?: CaraSampel::Slovin->value));

        return [
            Text::make('Target kelompok dibagi ke tiap jabatan menurut jumlah karyawannya, lalu dibulatkan ke atas. Mencapai target tidak menutup link. Kelompoknya diatur di bagian Jabatan.'),
            Repeater::make('kelompok')->label('Target tiap kelompok')->addable(false)->deletable(false)->reorderable(false)
                ->itemLabel(fn (array $state): string => $state['nama'] ?? '')->columns(['md' => 2])
                ->schema([
                    Hidden::make('kelompok'),
                    Hidden::make('nama')->dehydrated(false),
                    Select::make('cara')->label('Cara menghitung')->options(CaraSampel::class)->required()->native(false)->selectablePlaceholder(false)->live()
                        ->afterStateUpdated(fn (Set $set, Get $get) => $set('nilai', $cara($get)->nilaiBawaan())),
                    TextInput::make('nilai')->label(fn (Get $get) => $cara($get)->isian()[0] ?? 'Angka')->suffix(fn (Get $get) => $cara($get)->isian()[1] ?? null)
                        ->visible(fn (Get $get) => $cara($get)->isian() !== null)->required()->numeric()
                        ->rule(fn (Get $get) => fn (string $attribute, mixed $value, callable $fail) => $cara($get)->sah((float) $value) ? null : $fail('Angka ini di luar batas untuk cara yang dipilih.'))
                        ->helperText(fn (Get $get) => $cara($get) === CaraSampel::Slovin ? 'Makin kecil, makin banyak orang yang perlu mengisi. Umumnya 5%, paling besar 20%.' : null),
                ]),
        ];
    }
}
