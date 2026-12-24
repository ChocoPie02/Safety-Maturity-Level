<?php

namespace App\Filament\Resources\PeriodeResource\Pages;

use App\Enums\StatusPeriode;
use App\Filament\Resources\PeriodeResource;
use App\Models\PeriodTeamMember;
use App\Penilaian\AlurPeriode;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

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
            Action::make('bukaLagi')->label('Buka lagi')->color('gray')->visible(fn () => $status(StatusPeriode::Ditutup)() && auth()->user()?->can('bukaLagi', $this->periode()))
                ->schema([Textarea::make('alasan')->label('Alasan')->required()->maxLength(1000)->trim()])->modalWidth(Width::Large)
                ->action(fn (array $data) => $this->jalankan(fn () => AlurPeriode::bukaLagi($this->periode(), $data['alasan']), 'Periode dibuka lagi')),
            Action::make('ubah')->label('Ubah data')->color('gray')->visible($status(StatusPeriode::Draf))->modalWidth(Width::TwoExtraLarge)
                ->fillForm(fn () => $this->periode()->only(['nama', 'mulai', 'selesai']))
                ->schema(PeriodeResource::isianUmum())->modalSubmitActionLabel('Simpan perubahan')
                ->action(fn (array $data) => $this->periode()->update(array_intersect_key($data, array_flip(['nama', 'mulai', 'selesai'])))),
        ];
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
