<?php

namespace App\Livewire\Builder;

use App\Dashboard\Papan;
use App\Enums\JenisBlok;
use App\Enums\JenisPertanyaan;
use App\Models\Kuesioner;
use App\Models\Pertanyaan as Butir;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Menyusun dashboard kuesioner ini. Perubahan tersimpan sebagai draf sampai dipublikasikan.
 *
 * @phpstan-import-type Blok from Papan
 * @phpstan-import-type Isi from Papan
 */
class Dashboard extends LayarBagian
{
    public function render(): View
    {
        $draf = $this->draf();

        return view('livewire.builder.dashboard', [
            'draf' => $draf, 'terbit' => Papan::isi($this->kuesioner), 'alamat' => route('dashboard', [$this->kuesioner, 'draf' => 1, 'sisip' => 1, 'v' => substr(md5((string) json_encode($draf)), 0, 8)]),
            'masalah' => array_filter(array_column(array_map(fn (array $b) => ['kunci' => $b['kunci'], 'masalah' => Papan::masalah($this->kuesioner, $b)], $draf['blok']), 'masalah', 'kunci')),
        ]);
    }

    public function awal(): void
    {
        $this->tulis(Papan::awal($this->kuesioner), 'Susunan awal dibuat');
    }

    public function tambahBlokAction(): Action
    {
        return Action::make('tambahBlok')->label('Tambah blok')->icon(Heroicon::Plus)->slideOver()->modalWidth(Width::TwoExtraLarge)->modalHeading('Blok baru')
            ->fillForm(['lebar' => 'setengah'])->schema(fn () => $this->isian())->modalSubmitActionLabel('Simpan blok')
            ->action(function (array $data, Action $action): void {
                $draf = $this->draf();
                $draf['blok'][] = $this->rapikan($data);
                $this->tulis($draf, 'Blok ditambahkan', array_last($draf['blok'])) || $action->halt();
            });
    }

    public function ubahBlokAction(): Action
    {
        return Action::make('ubahBlok')->label('Ubah')->link()->slideOver()->modalWidth(Width::TwoExtraLarge)->modalHeading('Ubah blok')
            ->fillForm(function (array $arguments): array {
                $b = $this->blok($arguments);

                return [...$b, 'soal' => $b['pertanyaan'][0] ?? null];
            })
            ->schema(fn () => $this->isian())->modalSubmitActionLabel('Simpan blok')
            ->action(function (array $data, array $arguments, Action $action): void {
                $lama = $this->blok($arguments);
                $baru = [...$this->rapikan($data), 'kunci' => $lama['kunci']];
                $draf = $this->draf();
                $draf['blok'] = array_map(fn (array $b) => $b['kunci'] === $lama['kunci'] ? $baru : $b, $draf['blok']);
                $this->tulis($draf, 'Blok tersimpan', $baru) || $action->halt();
            });
    }

    public function hapusBlokAction(): Action
    {
        return Action::make('hapusBlok')->label('Hapus')->link()->color('danger')->requiresConfirmation()->modalHeading('Hapus blok ini?')
            ->modalDescription(fn (array $arguments) => $this->blok($arguments)['judul'].'. Dashboard yang sudah terbit tidak berubah sampai Anda mempublikasikan lagi.')->modalSubmitActionLabel('Hapus')
            ->action(function (array $arguments): void {
                $kunci = $this->blok($arguments)['kunci'];
                $draf = $this->draf();
                $draf['blok'] = array_values(array_filter($draf['blok'], fn (array $b) => $b['kunci'] !== $kunci));
                $this->tulis($draf, 'Blok dihapus');
            });
    }

    public function judulAction(): Action
    {
        return Action::make('judul')->label('Ubah judul')->link()->modalHeading('Judul dashboard')->modalWidth(Width::Large)
            ->fillForm(fn () => ['judul' => $this->draf()['judul']])->schema([TextInput::make('judul')->required()->maxLength(100)->trim()])->modalSubmitActionLabel('Simpan')
            ->action(fn (array $data) => $this->tulis([...$this->draf(), 'judul' => $data['judul']], 'Judul tersimpan'));
    }

    public function salinDashboardAction(): Action
    {
        $sumber = Kuesioner::query()->untuk(auth()->user())->whereKeyNot($this->kuesioner->id)->with('bagianBuilder')->orderBy('name')->get()->filter(fn (Kuesioner $k) => (bool) (Papan::isi($k, true)['blok'] ?? []));

        return Action::make('salinDashboard')->label('Salin dari kuesioner lain')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')->visible($sumber->isNotEmpty())
            ->modalDescription('Draf di sini diganti. Pertanyaan dicocokkan menurut teksnya, dan blok yang tidak cocok diberi tanda untuk Anda perbaiki.')->modalWidth(Width::Large)
            ->schema([Select::make('asal')->label('Kuesioner')->options($sumber->pluck('name', 'id'))->required()->native(false)])->modalSubmitActionLabel('Salin')
            ->action(fn (array $data) => $this->tulis(Papan::salinan($sumber->firstOrFail('id', (int) $data['asal']), $this->kuesioner) ?? $this->draf(), 'Dashboard disalin'));
    }

    public function terbitkanAction(): Action
    {
        return Action::make('terbitkan')->label('Publikasikan')->icon(Heroicon::OutlinedCheckBadge)->visible(fn () => $this->draf()['blok'] && $this->draf() != Papan::isi($this->kuesioner))
            ->requiresConfirmation()->modalHeading('Publikasikan dashboard?')->modalDescription("Semua pengguna yang punya izin melihat dashboard modul {$this->kuesioner->module->name} bisa membukanya. Mereka tetap hanya melihat data sitenya.")->modalSubmitActionLabel('Publikasikan')
            ->action(fn () => $this->ubah(fn () => Papan::publikasikan($this->kuesioner), 'Dashboard dipublikasikan'));
    }

    public function buangAction(): Action
    {
        return Action::make('buang')->label('Buang perubahan')->color('gray')->visible(fn () => Papan::isi($this->kuesioner) && $this->draf() != Papan::isi($this->kuesioner))
            ->requiresConfirmation()->modalDescription('Draf kembali sama dengan dashboard yang sudah terbit.')->modalSubmitActionLabel('Buang')
            ->action(fn () => $this->tulis(Papan::isi($this->kuesioner) ?? $this->draf(), 'Perubahan dibuang'));
    }

    public function geser(string $kunci, int $arah): void
    {
        $urutan = array_column($this->draf()['blok'], 'kunci');
        $dari = array_search($kunci, $urutan, true);
        $ke = $dari + ($arah < 0 ? -1 : 1);
        abort_unless($dari !== false && isset($urutan[$ke]), 422);
        [$urutan[$dari], $urutan[$ke]] = [$urutan[$ke], $urutan[$dari]];
        $this->urutkan($urutan);
    }

    /** @param array<int, string> $urutan */
    public function urutkan(array $urutan): void
    {
        $draf = $this->draf();
        $blok = array_column($draf['blok'], null, 'kunci');
        abort_unless(count($urutan) === count($blok) && ! array_diff(array_keys($blok), $urutan), 422);
        $this->tulis([...$draf, 'blok' => array_values(array_map(fn (string $k) => $blok[$k], $urutan))]);
    }

    public function lebar(string $kunci, string $lebar): void
    {
        abort_unless(isset(Papan::LEBAR[$lebar]), 422);
        $draf = $this->draf();
        $this->tulis([...$draf, 'blok' => array_map(fn (array $b) => $b['kunci'] === $kunci ? [...$b, 'lebar' => $lebar] : $b, $draf['blok'])]);
    }

    /** @return Isi */
    private function draf(): array
    {
        return Papan::isi($this->kuesioner, true) ?? ['judul' => $this->kuesioner->name, 'blok' => []];
    }

    /**
     * @param  Isi  $draf
     * @param  Blok|null  $periksa
     */
    private function tulis(array $draf, ?string $berhasil = null, ?array $periksa = null): bool
    {
        return $this->ubah(function () use ($draf, $periksa): ?string {
            if ($periksa && $masalah = Papan::masalah($this->kuesioner, $periksa)) {
                return Str::ucfirst($masalah);
            }
            if (count($draf['blok']) > 40) {
                return 'Satu dashboard paling banyak berisi 40 blok.';
            }
            Papan::simpanDraf($this->kuesioner, $draf);

            return null;
        }, $berhasil);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Blok
     */
    private function rapikan(array $data): array
    {
        $satu = $data['jenis'] === JenisBlok::Sebaran->value || ($data['ukuran'] ?? null) === 'persen';

        return Papan::baru([...$data, 'kunci' => null, 'pertanyaan' => $satu ? [$data['soal'] ?? null] : $data['pertanyaan'] ?? []]);
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return Blok
     */
    private function blok(array $arguments): array
    {
        return array_column($this->draf()['blok'], null, 'kunci')[$arguments['blok'] ?? ''] ?? abort(404);
    }

    /** @return list<Component> */
    private function isian(): array
    {
        $k = $this->kuesioner;
        $soal = Papan::soal($k);
        $cocok = array_filter(JenisBlok::cases(), fn (JenisBlok $j) => $j->cocok($k));
        $pilihan = fn (Collection $x): array => $x->map(fn (Butir $p) => Str::limit($p->name, 110))->all();
        $jenis = fn (Get $get): ?JenisBlok => $get('jenis') instanceof JenisBlok ? $get('jenis') : JenisBlok::tryFrom((string) $get('jenis'));
        $pada = fn (JenisBlok ...$j) => fn (Get $get): bool => in_array($jenis($get), $j, true);
        $satu = fn (Get $get): bool => $jenis($get) === JenisBlok::Sebaran || ($jenis($get) === JenisBlok::Angka && $get('ukuran') === 'persen');
        $rata = fn (Get $get): bool => in_array($jenis($get), [JenisBlok::Tabel, JenisBlok::Terlemah], true) || (in_array($jenis($get), [JenisBlok::Angka, JenisBlok::Batang, JenisBlok::Tren], true) && $get('ukuran') === 'rata');
        $ukuran = fn (Get $get): array => [
            ...($jenis($get) === JenisBlok::Batang ? [] : ['jumlah' => 'Jumlah jawaban']),
            ...(JenisBlok::Batang->cocok($k) ? ['rata' => 'Rata-rata'] : []),
            ...($jenis($get) === JenisBlok::Angka && JenisBlok::Sebaran->cocok($k) ? ['persen' => 'Persen yang memilih jawaban tertentu'] : []),
            ...($k->dinilai() ? ['sml' => 'Skor SML yang sudah dipublikasikan'] : []),
        ];

        return [
            Radio::make('jenis')->label('Jenis blok')->required()->live()
                ->options(collect($cocok)->mapWithKeys(fn (JenisBlok $j) => [$j->value => $j->getLabel()]))->descriptions(collect($cocok)->mapWithKeys(fn (JenisBlok $j) => [$j->value => $j->keterangan()]))
                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('ukuran', in_array($state, ['angka', 'batang', 'tren'], true) ? (JenisBlok::Batang->cocok($k) ? 'rata' : 'jumlah') : null)),
            TextInput::make('judul')->label('Judul blok')->required()->maxLength(120)->trim()->visible(fn (Get $get) => $jenis($get) !== null),
            Textarea::make('isi')->label('Isi')->rows(4)->maxLength(3000)->visible($pada(JenisBlok::Teks)),
            Select::make('ukuran')->label('Yang dihitung')->required()->native(false)->selectablePlaceholder(false)->live()->options($ukuran)->visible($pada(JenisBlok::Angka, JenisBlok::Batang, JenisBlok::Tren)),
            Select::make('soal')->label('Pertanyaan')->required()->native(false)->searchable()->live()->visible($satu)
                ->options($pilihan($soal->filter(fn (Butir $p) => $p->jenis()->berpilihan())))->afterStateUpdated(fn (Set $set) => $set('nilai', [])),
            CheckboxList::make('nilai')->label('Jawaban yang dihitung')->required()->visible(fn (Get $get) => $satu($get) && $jenis($get) === JenisBlok::Angka && $soal->has((string) $get('soal')))
                ->options(fn (Get $get) => $soal->get((string) $get('soal'))?->pilihan() ?? []),
            Select::make('pertanyaan')->label('Pertanyaan')->multiple()->placeholder('Semua pertanyaan berskala')->visible($rata)
                ->options(fn (Get $get) => $pilihan($soal->filter(fn (Butir $p) => $jenis($get) === JenisBlok::Terlemah ? $p->jenis() === JenisPertanyaan::Skala : $p->jenis()->berangka())))
                ->helperText('Kosongkan untuk memakai semua pertanyaan berskala.'),
            Select::make('menurut')->label('Dirinci menurut')->required()->native(false)->selectablePlaceholder(false)->visible(fn (Get $get) => in_array($jenis($get), [JenisBlok::Batang, JenisBlok::Tabel, JenisBlok::Tren], true) && $get('ukuran') !== 'sml')
                ->options(fn (Get $get) => match ($jenis($get)) {
                    JenisBlok::Tren => ['bulan' => 'Bulan', ...($k->dinilai() ? ['periode' => 'Periode'] : [])],
                    JenisBlok::Batang => ['pertanyaan' => 'Pertanyaan', ...Papan::rincian($k)],
                    default => Papan::rincian($k),
                }),
            TextInput::make('target')->label('Target')->numeric()->helperText('Boleh dikosongkan.')->visible($pada(JenisBlok::Angka, JenisBlok::Batang)),
            TextInput::make('banyak')->label('Berapa pertanyaan')->integer()->minValue(1)->maxValue(20)->default(5)->visible($pada(JenisBlok::Terlemah)),
            Radio::make('lebar')->label('Lebar')->options(Papan::LEBAR)->required()->inline()->helperText('Di HP semua blok selebar layar.')->visible(fn (Get $get) => $jenis($get) !== null),
        ];
    }
}
