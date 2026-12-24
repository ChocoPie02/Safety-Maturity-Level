<?php

namespace App\Filament\Resources\KuesionerResource\Pages;

use App\Enums\KeadaanLink;
use App\Enums\StatusPeriode;
use App\Filament\Resources\KuesionerResource;
use App\Models\AssessmentPeriod;
use App\Models\Department;
use App\Models\ShareLink;
use App\Models\Site;
use App\Support\Qr;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

/** Link pengisian. Hanya terlihat di sini, setelah login dan dengan izin. */
class LinkKuesioner extends HalamanKuesioner implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Link';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected string $view = 'filament.kuesioner.link';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => ShareLink::query()->where('form_id', $this->kuesioner()->id)->with(['kuesioner.module', 'site', 'department', 'periode'])
                ->when(! KuesionerResource::pengguna()->adminPusat(), fn (Builder $q) => $q->where('site_id', KuesionerResource::pengguna()->site_id)))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('tempat')->label('Untuk')->state(fn (ShareLink $l) => $l->tempat())->weight('semibold')->wrap()
                    ->description(fn (ShareLink $l) => $l->periode ? 'Periode '.$l->periode->nama : ($l->department_id ? null : ($this->kuesioner()->punyaIdentitas() ? null : 'Departemen dipilih responden'))),
                TextColumn::make('keadaan')->label('Keadaan')->badge()->state(fn (ShareLink $l) => $l->keadaan())
                    ->description(fn (ShareLink $l) => match ($l->keadaan()) {
                        KeadaanLink::BelumDibuka => 'Dibuka '.$l->buka_pada?->translatedFormat('j M Y, H.i'),
                        KeadaanLink::Terbuka => $l->tutup_pada ? 'Sampai '.$l->tutup_pada->translatedFormat('j M Y, H.i') : null,
                        default => null,
                    }),
                TextColumn::make('terpakai')->label('Jawaban')->formatStateUsing(fn (ShareLink $l) => $l->terpakai.($l->batas ? " dari {$l->batas}" : '')),
                TextColumn::make('token')->label('Link')->formatStateUsing(fn (ShareLink $l) => $l->alamat())->copyable()
                    ->copyableState(fn (ShareLink $l) => $l->alamat())->copyMessage('Link tersalin')->tooltip('Klik untuk menyalin')->icon(Heroicon::OutlinedClipboardDocument)->wrap(),
            ])
            ->recordActions([
                $this->aksiQr(),
                Action::make('saklar')->label(fn (ShareLink $l) => $l->is_active ? 'Tutup sekarang' : 'Buka lagi')->link()
                    ->action(function (ShareLink $l): void {
                        $l->update(['is_active' => ! $l->is_active]);
                        Notification::make()->success()->title($l->is_active ? 'Link dibuka lagi' : 'Link ditutup')->send();
                    }),
                ActionGroup::make([
                    Action::make('coba')->label('Buka sebagai responden')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->url(fn (ShareLink $l) => $l->alamat(), shouldOpenInNewTab: true),
                    Action::make('atur')->label('Ubah batas dan tanggal')->icon(Heroicon::OutlinedPencilSquare)->modalWidth(Width::Large)
                        ->fillForm(fn (ShareLink $l) => $l->only(['batas', 'buka_pada', 'tutup_pada']))->schema($this->isianBatas())->modalSubmitActionLabel('Simpan')
                        ->action(fn (ShareLink $l, array $data) => $l->update($data)),
                    DeleteAction::make()->authorize(true)->visible(fn (ShareLink $l) => $l->terpakai === 0),
                ])->label('Lainnya'),
            ])
            ->emptyStateHeading('Belum ada link')->emptyStateDescription('Buat satu link untuk tiap site, lalu bagikan ke responden yang dituju.');
    }

    protected function getHeaderActions(): array
    {
        $siap = $this->kuesioner()->pertanyaan()->contains(fn ($p) => $p->opsi('is_active', true));

        return [
            Action::make('buatLink')->label('Buat link')->icon(Heroicon::Plus)->modalWidth(Width::Large)
                ->disabled(! $siap)->tooltip($siap ? null : 'Tambahkan pertanyaan dahulu di Builder.')
                ->schema($this->kuesioner()->dinilai() ? [
                    Select::make('period_id')->label('Periode penilaian')->required()->native(false)->options(fn () => $this->periode()->pluck('nama', 'id'))
                        ->in(fn () => $this->periode()->pluck('id')->all())->helperText('Link menerima jawaban selama periodenya dibuka. Belum ada periode? Buat dahulu di menu Periode penilaian.'),
                    Select::make('kelompok')->label('Hanya untuk kelompok')->multiple()->options($this->kuesioner()->kelompok())->placeholder('Semua kelompok')
                        ->visible(! $this->kuesioner()->punyaIdentitas()),
                    ...$this->isianBatas(),
                ] : [
                    Select::make('site')->label('Site')->multiple()->required()->options(fn () => $this->site())
                        ->default(fn () => count($this->site()) === 1 ? array_keys($this->site()) : [])->in(fn () => array_keys($this->site()))
                        ->helperText('Tiap site mendapat link sendiri, sehingga jawabannya langsung tercatat untuk site itu.'),
                    Select::make('department_id')->label('Departemen')->native(false)
                        ->placeholder($this->kuesioner()->punyaIdentitas() ? 'Menurut daftar karyawan' : 'Dipilih responden')
                        ->options(fn () => Department::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')),
                    ...$this->isianBatas(),
                ])
                ->modalSubmitActionLabel('Buat link')
                ->action(function (array $data): void {
                    if (isset($data['period_id'])) {
                        $this->kuesioner()->links()->create([...$data, 'kelompok' => ($data['kelompok'] ?? []) ?: null, 'site_id' => $this->periode()->findOrFail($data['period_id'])->site_id]);
                        Notification::make()->success()->title('Link dibuat')->send();

                        return;
                    }
                    foreach ($data['site'] as $site) {
                        $this->kuesioner()->links()->create(['site_id' => $site, ...array_diff_key($data, ['site' => 0])]);
                    }
                    Notification::make()->success()->title(count($data['site']).' link dibuat')->send();
                }),
        ];
    }

    private function aksiQr(): Action
    {
        return Action::make('qr')->label('QR')->icon(Heroicon::OutlinedQrCode)->link()->modalWidth(Width::Medium)
            ->modalHeading(fn (ShareLink $l) => 'QR untuk '.$l->tempat())
            ->modalContent(fn (ShareLink $l): View => view('filament.kuesioner.qr', [
                'qr' => Qr::svg($l->alamat()), 'alamat' => $l->alamat(), 'judul' => $this->kuesioner()->name, 'tempat' => $l->tempat(),
            ]))
            ->modalSubmitAction(false)->modalCancelActionLabel('Tutup');
    }

    /** @return list<Component> */
    private function isianBatas(): array
    {
        return [
            TextInput::make('batas')->label('Batas jawaban')->integer()->minValue(1)->maxValue(100000)->placeholder('Tanpa batas')
                ->helperText('Link berhenti menerima jawaban setelah jumlah ini. Batas ini terpisah dari target sampel.'),
            Grid::make(2)->schema([
                DateTimePicker::make('buka_pada')->label('Dibuka')->seconds(false)->placeholder('Sekarang'),
                DateTimePicker::make('tutup_pada')->label('Ditutup')->seconds(false)->placeholder('Tanpa tanggal')->after('buka_pada'),
            ]),
        ];
    }

    /** @return Builder<AssessmentPeriod> */
    private function periode(): Builder
    {
        return AssessmentPeriod::query()->untuk(KuesionerResource::pengguna())->where('form_id', $this->kuesioner()->id)->whereIn('status', [StatusPeriode::Draf, StatusPeriode::Dibuka])->orderByDesc('mulai');
    }

    /** @return array<int, string> */
    private function site(): array
    {
        $milik = $this->kuesioner()->site_id ?? (KuesionerResource::pengguna()->adminPusat() ? null : KuesionerResource::pengguna()->site_id);

        return Site::query()->where('is_active', true)
            ->when($milik || ! KuesionerResource::pengguna()->adminPusat(), fn (Builder $q) => $q->whereKey($milik))
            ->orderBy('name')->pluck('name', 'id')->all();
    }
}
