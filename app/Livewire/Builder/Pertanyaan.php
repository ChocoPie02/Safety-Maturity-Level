<?php

namespace App\Livewire\Builder;

use App\Enums\JenisPertanyaan;
use App\Models\Bagian;
use App\Models\Pertanyaan as Butir;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/** Menyusun bagian dan pertanyaan. Setiap perubahan langsung tersimpan. */
class Pertanyaan extends LayarBagian
{
    public function render(): View
    {
        $bagian = $this->kuesioner->sections()->with(['fields' => fn ($q) => $q->withCount(['fieldResponses', 'perubahan'])])->get();

        return view('livewire.builder.pertanyaan', ['bagian' => $bagian, 'kelompok' => $this->kuesioner->kelompok()]);
    }

    public function tambahPertanyaanAction(): Action
    {
        return Action::make('tambahPertanyaan')->label('Tambah pertanyaan')->icon(Heroicon::Plus)
            ->modalHeading('Pertanyaan baru')->modalWidth(Width::TwoExtraLarge)->slideOver()
            ->fillForm(fn (array $arguments) => ['section_id' => $arguments['bagian'], 'type' => JenisPertanyaan::Skala->value, 'is_required' => true, 'pilihan' => $this->pilihanKosong()])
            ->schema(fn () => $this->isian())
            ->modalSubmitActionLabel('Simpan pertanyaan')
            ->action(function (array $data, Action $action): void {
                $bagian = $this->bagian((int) $data['section_id']);
                $this->ubah(function () use ($data, $bagian): null {
                    $bagian->fields()->create([...$this->kolom($data), 'ordering' => (int) $bagian->fields()->max('ordering') + 1]);

                    return null;
                }, 'Pertanyaan ditambahkan') || $action->halt();
            });
    }

    public function ubahPertanyaanAction(): Action
    {
        return Action::make('ubahPertanyaan')->label('Ubah')->link()
            ->modalHeading('Ubah pertanyaan')->modalWidth(Width::TwoExtraLarge)->slideOver()
            ->fillForm(function (array $arguments): array {
                $p = $this->butir($arguments);

                return [
                    'section_id' => $p->section_id, 'name' => $p->name, 'description' => $p->description, 'type' => $p->type,
                    ...Arr::only($p->options ?? [], ['is_required', 'min', 'maks', 'kelompok']),
                    'pilihan' => $p->opsi('pilihan') ?? $this->pilihanKosong(), 'label_skala' => $p->opsi('label_skala', []),
                    'syarat_kunci' => $p->opsi('syarat')['kunci'] ?? null, 'syarat_nilai' => $p->opsi('syarat')['nilai'] ?? [],
                ];
            })
            ->schema(fn (array $arguments) => $this->isian($this->butir($arguments)))
            ->modalSubmitActionLabel('Simpan pertanyaan')
            ->action(function (array $data, array $arguments, Action $action): void {
                $p = $this->butir($arguments);
                $bagian = $this->bagian((int) $data['section_id']);
                $this->ubah(function () use ($p, $data, $bagian): null {
                    $kolom = $this->kolom($data, $p);
                    if ($p->section_id !== $bagian->id) {
                        $kolom += ['section_id' => $bagian->id, 'ordering' => (int) $bagian->fields()->max('ordering') + 1];
                    }
                    $p->update($kolom);

                    return null;
                }, 'Pertanyaan tersimpan') || $action->halt();
            });
    }

    public function hapusPertanyaanAction(): Action
    {
        return Action::make('hapusPertanyaan')->label('Hapus')->link()->color('danger')
            ->requiresConfirmation()->modalHeading('Hapus pertanyaan ini?')
            ->modalDescription(fn (array $arguments) => $this->butir($arguments)->name)
            ->action(function (array $arguments): void {
                $p = $this->butir($arguments);
                $this->ubah(fn () => $p->delete() ? null : 'Pertanyaan ini sudah punya jawaban, jadi hanya bisa disembunyikan.', 'Pertanyaan dihapus');
            });
    }

    public function riwayatAction(): Action
    {
        return Action::make('riwayat')->label('Riwayat')->link()->color('gray')
            ->modalHeading('Perubahan teks')->modalDescription('Perubahan yang dibuat setelah pertanyaan ini punya jawaban.')
            ->modalContent(fn (array $arguments): View => view('livewire.builder.riwayat', ['perubahan' => $this->butir($arguments)->perubahan()->with('user')->latest('id')->get()]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Tutup');
    }

    public function sembunyikan(int $id): void
    {
        $p = $this->butir(['pertanyaan' => $id]);
        $this->ubah(function () use ($p): null {
            $p->update(['options' => [...$p->options ?? [], 'is_active' => ! $p->opsi('is_active', true)]]);

            return null;
        });
    }

    public function geserPertanyaan(int $id, int $arah): void
    {
        $p = $this->butir(['pertanyaan' => $id]);
        $urutan = $p->section->fields()->pluck('id')->all();
        $this->urutkan($p->section_id, $this->pindah($urutan, $id, $arah));
    }

    /** @param array<int, int|string> $urutan */
    public function urutkan(int $bagian, array $urutan): void
    {
        $fields = $this->bagian($bagian)->fields()->get()->keyBy('id');
        $urutan = array_values(array_unique(array_map(intval(...), $urutan)));
        abort_unless(count($urutan) === $fields->count() && ! array_diff($urutan, $fields->modelKeys()), 422);
        $this->ubah(function () use ($fields, $urutan): null {
            foreach ($urutan as $i => $id) {
                $fields[$id]->update(['ordering' => $i + 1]);
            }

            return null;
        });
    }

    public function geserBagian(int $id, int $arah): void
    {
        $semua = $this->kuesioner->sections()->get()->keyBy('id');
        $urutan = $this->pindah($semua->modelKeys(), $this->bagian($id)->id, $arah);
        $this->ubah(function () use ($semua, $urutan): null {
            foreach ($urutan as $i => $x) {
                $semua[$x]->update(['ordering' => $i + 1]);
            }

            return null;
        });
    }

    public function tambahKelompokAction(): Action
    {
        return Action::make('tambahKelompok')->label('Tambah bagian pertanyaan')->color('gray')
            ->schema(fn () => $this->isianBagian())->modalHeading('Bagian baru')->modalWidth(Width::Large)->modalSubmitActionLabel('Simpan bagian')
            ->action(fn (array $data) => $this->ubah(function () use ($data): null {
                $this->kuesioner->sections()->create(['name' => $data['name'], 'options' => ['kelompok' => $data['kelompok'] ?? []], 'ordering' => (int) $this->kuesioner->sections()->max('ordering') + 1]);

                return null;
            }, 'Bagian ditambahkan'));
    }

    public function ubahKelompokAction(): Action
    {
        return Action::make('ubahKelompok')->label('Ubah bagian')->link()
            ->fillForm(fn (array $arguments) => ['name' => ($b = $this->bagian((int) $arguments['bagian']))->name, 'kelompok' => $b->options['kelompok'] ?? []])
            ->schema(fn () => $this->isianBagian())->modalWidth(Width::Large)->modalSubmitActionLabel('Simpan bagian')
            ->action(function (array $data, array $arguments): void {
                $b = $this->bagian((int) $arguments['bagian']);
                $this->ubah(function () use ($b, $data): null {
                    $b->update(['name' => $data['name'], 'options' => [...$b->options ?? [], ...Arr::only($data, 'kelompok')]]);

                    return null;
                }, 'Bagian tersimpan');
            });
    }

    public function hapusKelompokAction(): Action
    {
        return Action::make('hapusKelompok')->label('Hapus bagian')->link()->color('danger')->requiresConfirmation()
            ->modalHeading('Hapus bagian ini?')->modalDescription('Semua pertanyaan di dalamnya ikut dihapus.')
            ->action(function (array $arguments): void {
                $b = $this->bagian((int) $arguments['bagian']);
                $this->ubah(fn () => $b->delete() ? null : 'Ada pertanyaan yang sudah punya jawaban di bagian ini.', 'Bagian dihapus');
            });
    }

    /** @return list<Component> */
    private function isianBagian(): array
    {
        return [
            TextInput::make('name')->label('Nama bagian')->required()->maxLength(80)->trim(),
            $this->isianKelompok('Pilih jika seluruh bagian ini hanya untuk kelompok tertentu.'),
        ];
    }

    private function isianKelompok(string $bantuan): Component
    {
        $kelompok = $this->kuesioner->kelompok();

        return CheckboxList::make('kelompok')->label('Hanya untuk kelompok')->options($kelompok)->visible($kelompok !== [])->columns(3)
            ->helperText($bantuan.' Kosongkan supaya tampil untuk semua.');
    }

    /** @return list<Component> */
    private function isian(?Butir $p = null): array
    {
        $terkunci = $p?->punyaJawaban() ?? false;
        $jenis = fn (Get $get): ?JenisPertanyaan => $get('type') instanceof JenisPertanyaan ? $get('type') : JenisPertanyaan::tryFrom((string) $get('type'));
        $sebelum = $this->kuesioner->unsetRelation('sections')->pertanyaan()->takeUntil(fn (Butir $x) => $x->id === $p?->id)
            ->filter(fn (Butir $x) => $x->jenis()->berpilihan())->keyBy(fn (Butir $x) => $x->kunci());

        return [
            Text::make('Pertanyaan ini sudah punya jawaban. Teksnya boleh dirapikan dan perubahannya dicatat, tetapi jenis dan pilihannya terkunci. Untuk mengubah maksudnya, sembunyikan lalu buat pertanyaan baru.')->visible($terkunci),
            Textarea::make('name')->label('Pertanyaan')->required()->rows(2)->maxLength(500)->trim()->autofocus(),
            Textarea::make('description')->label('Penjelasan')->rows(2)->maxLength(500)->trim()->helperText('Boleh dikosongkan.'),
            Grid::make(2)->schema([
                Select::make('type')->label('Jenis jawaban')->options(JenisPertanyaan::class)->required()->native(false)->selectablePlaceholder(false)->live()->disabled($terkunci),
                Select::make('section_id')->label('Bagian')->options($this->kuesioner->sections()->pluck('name', 'id'))->required()->native(false)->selectablePlaceholder(false),
            ]),
            Repeater::make('pilihan')->label('Pilihan jawaban')->visible(fn (Get $get) => in_array($jenis($get), [JenisPertanyaan::Tunggal, JenisPertanyaan::Ganda], true))
                ->table([Repeater\TableColumn::make('Tulisan yang dilihat responden')])->compact()
                ->schema([Hidden::make('kunci')->default(fn () => Str::lower(Str::random(6))), TextInput::make('label')->required()->maxLength(150)->trim()->distinct()])
                ->minItems(2)->maxItems(30)->defaultItems(2)->addActionLabel('Tambah pilihan')->reorderable(! $terkunci)->disabled($terkunci),
            Fieldset::make('Tulisan tiap skala')->visible(fn (Get $get) => $jenis($get) === JenisPertanyaan::Skala)->columns(1)
                ->schema(array_map(fn (string $x, int $i) => TextInput::make("label_skala.$i")->label((string) ($i + 1))->inlineLabel()->placeholder($x)->maxLength(150)->trim()->disabled($terkunci), JenisPertanyaan::LABEL_SKALA, array_keys(JenisPertanyaan::LABEL_SKALA))),
            Grid::make(2)->visible(fn (Get $get) => $jenis($get) === JenisPertanyaan::Angka)->schema([
                TextInput::make('min')->label('Angka paling kecil')->numeric(),
                TextInput::make('maks')->label('Angka paling besar')->numeric()->gte('min'),
            ]),
            Toggle::make('is_required')->label('Wajib dijawab'),
            $this->isianKelompok('Pilih jika pertanyaan ini hanya untuk kelompok tertentu.'),
            Fieldset::make('Tampilkan menurut jawaban sebelumnya')->visible($sebelum->isNotEmpty())->columns(1)->schema([
                Select::make('syarat_kunci')->label('Pertanyaan')->placeholder('Selalu tampil')->native(false)->live()
                    ->options($sebelum->map(fn (Butir $x) => Str::limit($x->name, 90))->all())
                    ->afterStateUpdated(fn (Set $set) => $set('syarat_nilai', [])),
                CheckboxList::make('syarat_nilai')->label('Tampil jika jawabannya')->required()
                    ->visible(fn (Get $get) => $sebelum->has((string) $get('syarat_kunci')))
                    ->options(fn (Get $get) => $sebelum->get((string) $get('syarat_kunci'))?->pilihan() ?? []),
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function kolom(array $data, ?Butir $p = null): array
    {
        $jenis = $p?->punyaJawaban() ? $p->jenis() : ($data['type'] instanceof JenisPertanyaan ? $data['type'] : JenisPertanyaan::from($data['type']));
        $opsi = $p->options ?? [];

        if (! $p?->punyaJawaban()) {
            unset($opsi['pilihan'], $opsi['label_skala']);
            if (in_array($jenis, [JenisPertanyaan::Tunggal, JenisPertanyaan::Ganda], true)) {
                $opsi['pilihan'] = array_values(array_map(fn (array $x) => Arr::only($x, ['kunci', 'label']), $data['pilihan']));
            }
            if ($jenis === JenisPertanyaan::Skala && array_filter($data['label_skala'] ?? [], filled(...))) {
                $opsi['label_skala'] = array_values($data['label_skala']);
            }
        }
        unset($opsi['min'], $opsi['maks'], $opsi['syarat']);
        if ($jenis === JenisPertanyaan::Angka) {
            $opsi += array_filter(Arr::only($data, ['min', 'maks']), filled(...));
        }
        if (filled($data['syarat_kunci'] ?? null)) {
            $opsi['syarat'] = ['kunci' => $data['syarat_kunci'], 'nilai' => array_map(strval(...), array_values($data['syarat_nilai']))];
        }
        $opsi['is_required'] = (bool) $data['is_required'];
        // Tanpa bagian Jabatan, isian ini tidak tampil dan pilihan lamanya dipertahankan.
        if (array_key_exists('kelompok', $data)) {
            $opsi['kelompok'] = array_values($data['kelompok']);
        }

        return ['name' => $data['name'], 'description' => $data['description'] ?? null, 'type' => $jenis->value, 'options' => $opsi];
    }

    /** @return list<array{kunci: string, label: string}> */
    private function pilihanKosong(): array
    {
        return array_map(fn () => ['kunci' => Str::lower(Str::random(6)), 'label' => ''], [1, 2]);
    }

    private function bagian(int $id): Bagian
    {
        return $this->kuesioner->sections()->findOrFail($id);
    }

    /** @param array<string, mixed> $arguments */
    private function butir(array $arguments): Butir
    {
        return Butir::query()->whereIn('section_id', $this->kuesioner->sections()->select('id'))->findOrFail($arguments['pertanyaan'] ?? 0);
    }

    /**
     * @param  array<int, int>  $urutan
     * @return array<int, int>
     */
    private function pindah(array $urutan, int $id, int $arah): array
    {
        $dari = (int) array_search($id, $urutan, true);
        $ke = $dari + ($arah < 0 ? -1 : 1);
        if (isset($urutan[$ke])) {
            [$urutan[$dari], $urutan[$ke]] = [$urutan[$ke], $urutan[$dari]];
        }

        return $urutan;
    }
}
