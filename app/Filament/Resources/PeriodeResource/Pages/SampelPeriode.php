<?php

namespace App\Filament\Resources\PeriodeResource\Pages;

use App\Enums\CaraSampel;
use App\Enums\StatusPeriode;
use App\Models\AssessmentPeriod;
use App\Models\SamplingGroup;
use App\Penilaian\AlurPeriode;
use App\Penilaian\Pemenuhan;
use App\Sampling\Sampel;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Karyawan per jabatan, target, dan yang sudah mengisi.
 *
 * @phpstan-import-type Kelompok from Sampel
 * @phpstan-import-type Kelompok from Pemenuhan as Terisi
 */
class SampelPeriode extends HalamanPeriode
{
    protected static ?string $title = 'Sampel';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected string $view = 'filament.periode.sampel';

    /** @var array<string, array{cara: string, nilai: string, karyawan: array<string, string>}> isian yang belum disimpan */
    public array $isian = [];

    public string $alasan = '';

    public bool $ubah = false;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->ubah = $this->periode()->status === StatusPeriode::Draf;
        $this->muat();
    }

    private function muat(): void
    {
        $this->isian = [];
        foreach (Pemenuhan::periode($this->periode()) as $g) {
            $this->isian[$g['kunci']] = [
                'cara' => $g['cara']->value, 'nilai' => self::tulis($g['nilai']),
                'karyawan' => array_map(strval(...), array_column($g['jabatan'], 'karyawan', 'kunci')),
            ];
        }
    }

    private static function tulis(?float $nilai): string
    {
        return $nilai === null ? '' : str_replace('.', ',', (string) $nilai);
    }

    public function updatedIsian(mixed $nilai, string $kunci): void
    {
        [$kelompok, $kolom] = [...explode('.', $kunci), ''];
        if ($kolom === 'cara' && isset($this->isian[$kelompok])) {
            $this->isian[$kelompok]['nilai'] = self::tulis(CaraSampel::tryFrom((string) $nilai)?->nilaiBawaan());
        }
    }

    /** @return list<Terisi> dengan isian yang belum disimpan, supaya targetnya terlihat sebelum disimpan */
    public function kelompok(): array
    {
        $tersimpan = Pemenuhan::periode($this->periode());

        return $this->ubah ? Pemenuhan::gabung(array_map($this->susun(...), $tersimpan), Pemenuhan::masuk($this->periode()->kuesioner, $this->periode()->site_id, $this->periode()->id)) : $tersimpan;
    }

    /**
     * @param  Terisi  $g
     * @return Kelompok
     */
    private function susun(array $g): array
    {
        $isi = $this->isian[$g['kunci']] ?? ['cara' => 'slovin', 'nilai' => '5', 'karyawan' => []];
        $cara = CaraSampel::tryFrom($isi['cara']) ?? CaraSampel::Slovin;
        $nilai = str_replace(',', '.', $isi['nilai']);

        return Sampel::lengkapi([
            'kunci' => $g['kunci'], 'nama' => $g['nama'], 'cara' => $cara, 'nilai' => $cara->isian() && is_numeric($nilai) ? (float) $nilai : null,
            'jabatan' => array_map(fn (array $j) => ['kunci' => $j['kunci'], 'nama' => $j['nama'], 'karyawan' => max(0, min(100000, (int) ($isi['karyawan'][$j['kunci']] ?? 0)))], $g['jabatan']),
        ]);
    }

    public function simpan(): void
    {
        $kelompok = array_map($this->susun(...), Pemenuhan::periode($this->periode()));
        foreach ($kelompok as $g) {
            if (! $g['cara']->sah($g['nilai'])) {
                Notification::make()->danger()->title('Belum disimpan')->body("Periksa angka untuk kelompok {$g['nama']}.")->send();

                return;
            }
        }
        if ($this->jalankan(fn () => AlurPeriode::ubahSampel($this->periode(), $kelompok, $this->alasan), 'Target sampel tersimpan')) {
            $this->alasan = '';
            $this->ubah = $this->periode()->status === StatusPeriode::Draf;
            $this->muat();
        }
    }

    public function belumBerpasangan(): int
    {
        return Sampel::belumBerpasangan($this->periode()->kuesioner, $this->periode()->site_id);
    }

    public function mulaiUbah(): void
    {
        abort_unless($this->periode()->terbuka(), 403);
        $this->ubah = true;
    }

    public function batal(): void
    {
        $this->ubah = false;
        $this->alasan = '';
        $this->muat();
    }

    /** @return Builder<AssessmentPeriod> */
    private function periodeLain(): Builder
    {
        return AssessmentPeriod::query()->whereKeyNot($this->periode()->id)->where('site_id', $this->periode()->site_id)->orderByDesc('mulai');
    }

    protected function getHeaderActions(): array
    {
        $draf = fn (): bool => $this->periode()->status === StatusPeriode::Draf;

        return [
            Action::make('ambil')->label('Hitung dari daftar karyawan')->icon(Heroicon::OutlinedUsers)->color('gray')->visible($draf)
                ->requiresConfirmation()->modalDescription('Angka di halaman ini diganti dengan jumlah karyawan aktif saat ini. Kelompok, jabatan, dan caranya mengikuti Builder.')
                ->action(function (): void {
                    $this->periode()->siapkanSampel();
                    $this->muat();
                    Notification::make()->success()->title('Target dihitung ulang')->send();
                }),
            Action::make('salin')->label('Salin dari periode lain')->icon(Heroicon::OutlinedDocumentDuplicate)->color('gray')
                ->visible(fn () => $draf() && $this->periodeLain()->exists())
                ->schema([Select::make('asal')->label('Periode')->options(fn () => $this->periodeLain()->pluck('nama', 'id'))->required()->native(false)])
                ->modalDescription('Jumlah karyawan dan cara menghitung disalin untuk jabatan yang sama. Simpan setelah diperiksa.')->modalSubmitActionLabel('Salin')
                ->action(function (array $data): void {
                    foreach (Pemenuhan::periode($this->periodeLain()->findOrFail($data['asal'])) as $g) {
                        if (! isset($this->isian[$g['kunci']])) {
                            continue;
                        }
                        $isi = $this->isian[$g['kunci']];
                        $lama = array_map(strval(...), array_column($g['jabatan'], 'karyawan', 'kunci'));
                        $this->isian[$g['kunci']] = ['cara' => $g['cara']->value, 'nilai' => self::tulis($g['nilai']), 'karyawan' => [...$isi['karyawan'], ...array_intersect_key($lama, $isi['karyawan'])]];
                    }
                }),
            Action::make('templat')->label('Pakai untuk periode berikutnya')->color('gray')->icon(Heroicon::OutlinedBookmark)
                ->visible(fn () => auth()->user()?->can('update', $this->periode()->kuesioner))
                ->requiresConfirmation()->modalDescription('Cara menghitung yang tersimpan di periode ini disalin ke bagian Sampling di Builder, dan menjadi bawaan periode baru.')
                ->action(function (): void {
                    $this->periode()->kuesioner->tulisBagian('sampling', ['kelompok' => $this->periode()->sampel()->get()->map(fn (SamplingGroup $g) => ['kelompok' => $g->kunci, 'cara' => $g->cara->value, 'nilai' => $g->nilai])->all()]);
                    Notification::make()->success()->title('Tersimpan di Builder')->send();
                }),
        ];
    }
}
