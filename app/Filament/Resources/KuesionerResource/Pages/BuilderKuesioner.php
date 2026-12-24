<?php

namespace App\Filament\Resources\KuesionerResource\Pages;

use App\Builder\DaftarBagian;
use App\Builder\JenisBagian;
use App\Filament\Resources\KuesionerResource;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;

/** Semua pengaturan satu kuesioner di satu tempat. */
class BuilderKuesioner extends HalamanKuesioner
{
    protected static string $izin = 'update';

    protected static ?string $title = 'Builder';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected string $view = 'filament.kuesioner.builder';

    #[Url]
    public string $bagian = 'pertanyaan';

    /** @return array<string, JenisBagian> */
    public function terpasang(): array
    {
        return DaftarBagian::terpasang($this->kuesioner());
    }

    public function kini(): JenisBagian
    {
        return $this->terpasang()[$this->bagian] ?? DaftarBagian::ambil('pertanyaan');
    }

    public function pilih(string $kunci): void
    {
        $this->bagian = $kunci;
    }

    #[On('susunan-berubah')]
    public function segarkan(): void
    {
        $this->kuesioner()->unsetRelations();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pratinjau')->label('Lihat seperti di HP')->icon(Heroicon::OutlinedDevicePhoneMobile)->color('gray')
                ->modalHeading('Pratinjau')->modalDescription('Tidak ada jawaban yang dikirim atau disimpan.')->modalWidth(Width::Medium)
                ->modalContent(fn (): View => view('filament.kuesioner.pratinjau', ['alamat' => route('pratinjau', $this->kuesioner())]))
                ->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
            EditAction::make('ubah')->record($this->kuesioner())->label('Ubah nama')->color('gray')
                ->schema([KuesionerResource::isianNama(), KuesionerResource::isianKeterangan()]),
        ];
    }

    public function tambahBagianAction(): Action
    {
        return Action::make('tambahBagian')->label('Tambah pengaturan')->icon(Heroicon::Plus)->link()
            ->modalHeading('Tambah pengaturan')->modalWidth(Width::Large)
            ->modalDescription('Pengaturan ini hanya berlaku untuk kuesioner ini.')
            ->schema(function (): array {
                $pilihan = DaftarBagian::belumTerpasang($this->kuesioner());

                return [Radio::make('bagian')->hiddenLabel()->required()
                    ->options(array_map(fn (JenisBagian $b) => $b->judul(), $pilihan))
                    ->descriptions(array_map(fn (JenisBagian $b) => $b->keterangan(), $pilihan))];
            })
            ->modalSubmitActionLabel('Tambah')
            ->visible(fn () => DaftarBagian::belumTerpasang($this->kuesioner()) !== [])
            ->action(function (array $data): void {
                $this->kuesioner()->pasang($data['bagian']);
                $masalah = $this->kuesioner()->masalahSusunan();
                $this->segarkan();
                $this->bagian = $data['bagian'];
                Notification::make()->success()->title('Pengaturan ditambahkan')->body($masalah)->send();
            });
    }

    public function lepasBagianAction(): Action
    {
        return Action::make('lepasBagian')->label('Lepas pengaturan ini')->color('gray')->link()->icon(Heroicon::OutlinedMinusCircle)
            ->visible(fn () => $this->kini()->bisaDilepas())
            ->requiresConfirmation()->modalHeading(fn () => 'Lepas pengaturan '.$this->kini()->judul().'?')
            ->modalDescription(fn () => 'Isinya tetap disimpan dan kembali saat dipasang lagi. '.match ($this->kini()->kunci()) {
                'jabatan' => 'Selama dilepas, pertanyaan khusus kelompok tampil untuk semua orang.',
                'responden' => 'Selama dilepas, responden mengisi tanpa identitas dan data umum.',
                'dashboard' => 'Selama dilepas, dashboard kuesioner ini tidak bisa dibuka.',
                'sampling' => 'Selama dilepas, tidak ada target jumlah pengisi.',
                default => '',
            })
            ->modalSubmitActionLabel('Lepas')
            ->action(function (): void {
                $this->kuesioner()->lepas($this->kini()->kunci());
                $this->segarkan();
                $this->bagian = 'pertanyaan';
            });
    }
}
