<?php

namespace App\Filament\Resources\PeriodeResource\Pages;

use App\Enums\Metode;
use App\Enums\StatusPeriode;
use App\Filament\Resources\KuesionerResource;
use App\Filament\Resources\PeriodeResource;
use App\Models\ItemMethod;
use App\Models\PeriodTeamMember;
use App\Models\User;
use App\Penilaian\AlurPeriode;
use App\Penilaian\HasilPeriode;
use App\Penilaian\Publikasi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Status, syarat, cakupan, tim, dan riwayat satu periode. */
class RingkasanPeriode extends HalamanPeriode
{
    protected static ?string $title = 'Ringkasan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInformationCircle;

    protected string $view = 'filament.periode.ringkasan';

    /** @return list<array{syarat: string, terpenuhi: bool}> */
    public function syarat(): array
    {
        return AlurPeriode::syaratBuka($this->periode());
    }

    /** @return array<string, array{total: int, terisi: int}> digabung per metode */
    public function kemajuan(): array
    {
        $hasil = [];
        foreach (HasilPeriode::kemajuan($this->periode()) as $kunci => $k) {
            $nama = Metode::from(strtok($kunci, '/') ?: '')->getLabel();
            $hasil[$nama] = ['total' => ($hasil[$nama]['total'] ?? 0) + $k['total'], 'terisi' => ($hasil[$nama]['terisi'] ?? 0) + $k['terisi']];
        }

        return $hasil;
    }

    protected function getHeaderActions(): array
    {
        $status = fn (StatusPeriode $s) => fn (): bool => $this->periode()->status === $s;

        return [
            Action::make('buka')->label('Buka periode')->icon(Heroicon::OutlinedLockOpen)->visible($status(StatusPeriode::Draf))
                ->requiresConfirmation()->modalDescription('Setelah dibuka, responden dan assessor bisa mengisi. Link kuesioner dibuat otomatis.')
                ->action(fn () => $this->jalankan(fn () => AlurPeriode::buka($this->periode()), 'Periode dibuka')),
            Action::make('tutup')->label('Tutup periode')->icon(Heroicon::OutlinedLockClosed)->visible($status(StatusPeriode::Dibuka))
                ->requiresConfirmation()->modalDescription(fn () => 'Setelah ditutup, tidak ada isian yang diterima. '.AlurPeriode::kurangTarget($this->periode()))
                ->action(fn () => $this->jalankan(fn () => AlurPeriode::tutup($this->periode()), 'Periode ditutup')),
            Action::make('hasil')->label('Lihat hasil')->color('gray')->icon(Heroicon::OutlinedChartBar)->visible(fn () => $this->periode()->status !== StatusPeriode::Draf)
                ->url(fn () => route('hasil.periode', $this->periode())),
            Action::make('terbitkan')->label('Publikasikan')->icon(Heroicon::OutlinedCheckBadge)->visible($status(StatusPeriode::Ditutup))->modalWidth(Width::Large)
                ->modalHeading('Publikasikan hasil')
                ->modalDescription(function (): string {
                    $h = HasilPeriode::hitung($this->periode());

                    return 'Skor '.angka($h['persen']).'%. '.($h['sementara'] ? "Masih ada {$h['butir']['kosong']} dari {$h['butir']['total']} butir yang kosong. " : 'Semua butir sudah lengkap. ').'Hasilnya dibekukan dan bisa dibaca semua pembaca dashboard SML di site ini.';
                })
                ->schema(fn () => HasilPeriode::hitung($this->periode())['sementara'] ? [Textarea::make('alasan')->label('Alasan mempublikasikan sebelum lengkap')->required()->maxLength(1000)->trim()] : [])
                ->modalSubmitActionLabel('Publikasikan')
                ->action(fn (array $data) => $this->jalankan(fn () => Publikasi::terbitkan($this->periode(), KuesionerResource::pengguna(), $data['alasan'] ?? null), 'Hasil dipublikasikan')),
            Action::make('tarik')->label('Batalkan publikasi')->color('gray')->visible(fn () => $status(StatusPeriode::Terbit)() && auth()->user()?->can('tarik', $this->periode()))
                ->modalDescription('Pembaca dashboard tidak bisa melihat hasil ini lagi. Versi yang dibatalkan tetap tersimpan.')->modalWidth(Width::Large)
                ->schema([Textarea::make('alasan')->label('Alasan')->required()->maxLength(1000)->trim()])
                ->action(fn (array $data) => $this->jalankan(fn () => Publikasi::tarik($this->periode(), KuesionerResource::pengguna(), $data['alasan']), 'Publikasi dibatalkan')),
            Action::make('bukaLagi')->label('Buka lagi')->color('gray')->visible(fn () => $status(StatusPeriode::Ditutup)() && auth()->user()?->can('bukaLagi', $this->periode()))
                ->schema([Textarea::make('alasan')->label('Alasan')->required()->maxLength(1000)->trim()])->modalWidth(Width::Large)
                ->action(fn (array $data) => $this->jalankan(fn () => AlurPeriode::bukaLagi($this->periode(), $data['alasan']), 'Periode dibuka lagi')),
            Action::make('ubah')->label('Ubah data')->color('gray')->visible($status(StatusPeriode::Draf))->modalWidth(Width::TwoExtraLarge)
                ->fillForm(fn () => $this->periode()->only(['nama', 'mulai', 'selesai']))
                ->schema(PeriodeResource::isianUmum())->modalSubmitActionLabel('Simpan perubahan')
                ->action(fn (array $data) => $this->periode()->update(array_intersect_key($data, array_flip(['nama', 'mulai', 'selesai'])))),
        ];
    }

    public function buatLatihanAction(): Action
    {
        return Action::make('buatLatihan')->label('Buat latihan')->link()->slideOver()->modalWidth(Width::TwoExtraLarge)
            ->visible(fn () => $this->periode()->terbuka())
            ->modalDescription('Dua assessor menilai butir yang sama secara terpisah, lalu selisihnya dibahas. Hasilnya tidak ikut dihitung.')
            ->schema([
                TextInput::make('nama')->label('Nama latihan')->required()->maxLength(120)->trim()->placeholder('Misalnya: Latihan sebelum turun lapangan'),
                Select::make('butir')->label('Butir yang dinilai')->multiple()->required()->maxItems(20)->searchable()->native(false)->optionsLimit(50)
                    ->options(fn () => $this->periode()->butir()->where('metode', '!=', Metode::Kuesioner)->with('item')->get()->sortBy('item.sort')
                        ->mapWithKeys(fn (ItemMethod $b) => [$b->id => "{$b->item->code} {$b->judul()}: ".Str::limit($b->item->name, 70)])),
                ...array_map(fn (string $kolom, string $label) => Select::make($kolom)->label($label)->required()->searchable()->native(false)->options(fn () => $this->assessor()), ['assessor_a', 'assessor_b'], ['Assessor pertama', 'Assessor kedua']),
            ])
            ->modalSubmitActionLabel('Buat latihan')
            ->action(function (array $data, Action $action): void {
                if ($data['assessor_a'] === $data['assessor_b']) {
                    Notification::make()->danger()->title('Pilih dua assessor yang berbeda')->send();
                    $action->halt();
                }
                $this->periode()->latihan()->create([...$data, 'butir' => array_map(intval(...), $data['butir']), 'user_id' => auth()->id()]);
                Notification::make()->success()->title('Latihan dibuat')->body('Kedua assessor menemukannya di halaman Penilaian.')->send();
            });
    }

    /** @return array<int, string> orang yang bisa mengisi periode ini */
    private function assessor(): array
    {
        return User::query()->where('is_active', true)->orderBy('name')->get()->filter(fn (User $u) => Gate::forUser($u)->allows('isi', $this->periode()))->pluck('name', 'id')->all();
    }

    public function ubahTimAction(): Action
    {
        return Action::make('ubahTim')->label('Ubah tim')->link()->slideOver()->modalWidth(Width::ThreeExtraLarge)
            ->visible(fn () => in_array($this->periode()->status, [StatusPeriode::Draf, StatusPeriode::Dibuka], true))
            ->fillForm(fn () => ['tim' => $this->periode()->tim->map(fn (PeriodTeamMember $t) => [...$t->only(['nama', 'no_registrasi']), 'peran' => $t->peran->value])->all()])
            ->schema(PeriodeResource::isianTim())->modalSubmitActionLabel('Simpan tim')
            ->action(function (array $data): void {
                $p = $this->periode();
                $tulis = fn (): string => $p->tim()->get()->map(fn (PeriodTeamMember $t) => "{$t->nama} ({$t->peran->getLabel()})")->implode(', ');
                $lama = $tulis();
                $p->tim()->delete();
                $p->tim()->createMany($data['tim'] ?? []);
                $p->unsetRelation('tim');
                if ($lama !== $tulis()) {
                    $p->catat('Tim diubah', "Sebelumnya: $lama\nSekarang: {$tulis()}");
                }
            });
    }
}
