<?php

namespace App\Livewire\Builder;

use App\Models\Kuesioner;
use App\Models\Participation;
use App\Models\Position;
use App\Models\ResponseContext;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class Jabatan extends LayarIsian
{
    protected function jenis(): string
    {
        return 'jabatan';
    }

    protected function isian(): array
    {
        $master = Position::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id');

        return [
            Text::make('Daftar ini hanya berlaku untuk kuesioner ini. Kelompok bisa menentukan pertanyaan yang muncul.'),
            Repeater::make('kelompok')->label('Kelompok')->table([TableColumn::make('Nama kelompok')])->compact()
                ->schema([
                    Hidden::make('kunci')->default(fn () => Str::lower(Str::random(8))),
                    TextInput::make('nama')->required()->maxLength(40)->trim()->distinct()->live(onBlur: true),
                ])
                ->minItems(1)->maxItems(20)->addActionLabel('Tambah kelompok'),
            Actions::make([
                $this->aksiSalin(),
                Action::make('ambil')->label('Ambil dari daftar karyawan')->icon(Heroicon::OutlinedUsers)->color('gray')
                    ->action(function (Get $get) use ($master): void {
                        $ada = array_map(intval(...), array_merge(...array_values(array_map(fn (array $j) => $j['position_ids'] ?? [], $this->data['jabatan'] ?? []))));
                        $kelompok = array_first($this->data['kelompok'] ?? [])['kunci'] ?? null;
                        $baru = $master->except($ada);
                        foreach ($baru as $id => $nama) {
                            $this->data['jabatan'][(string) Str::uuid()] = ['kunci' => Str::lower(Str::random(8)), 'nama' => $nama, 'kelompok' => $kelompok, 'position_ids' => [(string) $id]];
                        }
                        Notification::make()->success()->title($baru->isEmpty() ? 'Semua jabatan karyawan sudah ada di sini' : $baru->count().' jabatan ditambahkan')
                            ->body($baru->isEmpty() ? null : 'Periksa kelompoknya, lalu simpan perubahan.')->send();
                    }),
            ]),
            Repeater::make('jabatan')->label('Jabatan')
                ->table([TableColumn::make('Nama jabatan'), TableColumn::make('Kelompok'), TableColumn::make('Nama di daftar karyawan')])->compact()
                ->schema([
                    Hidden::make('kunci')->default(fn () => Str::lower(Str::random(8))),
                    TextInput::make('nama')->required()->maxLength(60)->trim()->distinct(),
                    Select::make('kelompok')->required()->native(false)->selectablePlaceholder(false)
                        ->options(fn (Get $get) => array_filter(array_column($get('../../kelompok') ?? [], 'nama', 'kunci')))
                        ->in(fn (Get $get) => array_column($get('../../kelompok') ?? [], 'kunci')),
                    Select::make('position_ids')->multiple()->options($master)->placeholder('Belum dipasangkan')->live()
                        ->belowContent(fn (?array $state) => $state ? null : 'Belum berpasangan dengan daftar karyawan.'),
                ])
                ->defaultItems(0)->maxItems(200)->addActionLabel('Tambah jabatan'),
        ];
    }

    private function aksiSalin(): Action
    {
        $sumber = Kuesioner::query()->untuk(auth()->user())->whereKeyNot($this->kuesioner->id)->with('bagianBuilder')->orderBy('name')->get()
            ->filter(fn (Kuesioner $k) => (bool) ($k->isiBagian('jabatan')['jabatan'] ?? []));

        return Action::make('salinJabatan')->label('Salin dari kuesioner lain')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
            ->visible($sumber->isNotEmpty())
            ->modalDescription('Kelompok dan jabatan di formulir ini diganti. Kuesioner asalnya tidak berubah.')
            ->schema([Select::make('asal')->label('Kuesioner')->options($sumber->pluck('name', 'id'))->required()->native(false)])
            ->modalSubmitActionLabel('Salin')
            ->action(function (array $data) use ($sumber): void {
                $this->form->fill($sumber->firstOrFail('id', (int) $data['asal'])->isiBagian('jabatan') ?? []);
                Notification::make()->success()->title('Jabatan disalin')->body('Periksa isinya, lalu simpan perubahan.')->send();
            });
    }

    protected function periksa(array $isi): ?string
    {
        $semua = array_map(intval(...), array_merge(...array_column($isi['jabatan'], 'position_ids')));
        $dobel = array_diff_key($semua, array_unique($semua));
        if ($dobel) {
            return 'Jabatan karyawan "'.Position::query()->whereKey(array_first($dobel))->value('name').'" dipasangkan dua kali. Satu nama hanya boleh masuk ke satu jabatan.';
        }

        $konteks = ResponseContext::query()->whereIn('response_id', $this->kuesioner->responses()->select('id'));
        $hadir = Participation::query()->where('form_id', $this->kuesioner->id)->whereNotNull('jabatan')->whereNotIn('jabatan', array_column($isi['jabatan'], 'kunci'))->first();
        if ($hadir) {
            return "Jabatan \"{$hadir->jabatan_nama}\" sudah punya jawaban, jadi tidak bisa dihapus.";
        }
        foreach (['jabatan', 'kelompok'] as $x) {
            $hilang = (clone $konteks)->whereNotNull($x)->whereNotIn($x, array_column($isi[$x], 'kunci'))->first();
            if ($hilang) {
                return ucfirst($x)." \"{$hilang->{$x.'_nama'}}\" sudah punya jawaban, jadi tidak bisa dihapus.";
            }
        }

        return null;
    }
}
