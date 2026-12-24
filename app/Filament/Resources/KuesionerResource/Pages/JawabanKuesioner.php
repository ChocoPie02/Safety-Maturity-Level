<?php

namespace App\Filament\Resources\KuesionerResource\Pages;

use App\Enums\StatusPeriode;
use App\Filament\Resources\KuesionerResource;
use App\Kuesioner\TandaJawaban;
use App\Models\Participation;
use App\Models\Pertanyaan;
use App\Models\Respon;
use App\Services\EksporJawaban;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Jawaban yang masuk, tanpa nama pengisi. */
class JawabanKuesioner extends HalamanKuesioner implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Jawaban';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected string $view = 'filament.kuesioner.jawaban';

    /** @return Builder<Respon> */
    public function jawaban(): Builder
    {
        return EksporJawaban::yangBolehDilihat($this->kuesioner(), KuesionerResource::pengguna());
    }

    /** Semua jawaban di jangkauan pengguna, termasuk yang belum ditampilkan karena kurang dari batas. */
    public function jumlah(): int
    {
        return KuesionerResource::batasiSite(Respon::query()->where('form_id', $this->kuesioner()->id))->count();
    }

    public function table(Table $table): Table
    {
        $kenal = $this->kuesioner()->punyaIdentitas();
        $pertanyaan = $this->kuesioner()->pertanyaan();
        $jabatan = $this->kuesioner()->isiBagian('jabatan') !== null;
        $kelompok = EksporJawaban::namaKelompok($this->kuesioner());

        return $table
            ->query(fn () => $this->jawaban()->with(['konteks.periode', 'fieldsResponses']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Dikirim')->date($kenal ? 'F Y' : 'j M Y, H.i'),
                TextColumn::make('konteks.site_name')->label('Site'),
                TextColumn::make('keadaan')->label('Keadaan')->badge()->placeholder('Sah')->wrap()
                    ->color(fn (Respon $r) => $r->konteks->sah ? 'warning' : 'danger')
                    ->state(fn (Respon $r) => $r->konteks->sah ? array_map(fn (string $t) => TandaJawaban::LABEL[$t], $r->konteks->tanda ?? []) : 'Tidak sah')
                    ->tooltip(fn (Respon $r) => $r->konteks->alasan_tidak_sah),
                ...($kenal ? [] : [TextColumn::make('konteks.department_name')->label('Departemen')]),
                ...($jabatan ? [TextColumn::make('konteks.kelompok_nama')->label('Kelompok')->state(fn (Respon $r) => $kelompok($r->konteks))] : []),
                ...($jabatan && ! $kenal ? [TextColumn::make('konteks.jabatan_nama')->label('Jabatan')] : []),
                ...$pertanyaan->map(fn (Pertanyaan $p) => TextColumn::make("p{$p->id}")->label(Str::limit($p->name, 40))->tooltip($p->name)->placeholder('-')->wrap()->toggleable()
                    ->state(function (Respon $r) use ($p): ?string {
                        $j = $r->fieldsResponses->firstWhere('field_id', $p->id);

                        return $j ? $p->jenis()->tampilkan($j->response, $p->options ?? []) : null;
                    }))->all(),
            ])
            ->filters([
                SelectFilter::make('tanda')->label('Keadaan')->options(['tanda' => 'Perlu dilihat lagi', 'tidak' => 'Tidak sah'])->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                    'tanda' => $query->whereHas('konteks', fn (Builder $q) => $q->where('sah', true)->whereNotNull('tanda')),
                    'tidak' => $query->whereRelation('konteks', 'sah', false),
                    default => $query,
                }),
            ])
            ->recordActions([
                Action::make('tidakSah')->label('Nyatakan tidak sah')->link()->color('danger')->visible(fn (Respon $r) => $r->konteks->sah && $this->bisaUbahSah($r))
                    ->modalHeading('Nyatakan jawaban ini tidak sah')->modalDescription('Jawabannya tetap tersimpan, tetapi tidak dihitung lagi.')->modalWidth(Width::Large)
                    ->schema([Textarea::make('alasan')->label('Alasan')->required()->maxLength(1000)->trim()])
                    ->action(fn (Respon $r, array $data) => $this->ubahSah($r, false, $data['alasan'])),
                Action::make('sah')->label('Hitung lagi')->link()->visible(fn (Respon $r) => ! $r->konteks->sah && $this->bisaUbahSah($r))->requiresConfirmation()
                    ->action(fn (Respon $r) => $this->ubahSah($r, true, null)),
            ])
            ->emptyStateHeading(fn () => $this->jumlah() ? 'Belum bisa ditampilkan' : 'Belum ada jawaban')
            ->emptyStateDescription(fn () => $this->jumlah()
                ? 'Kuesioner ini memakai ID dan nama. Jawaban satu site baru tampil setelah ada '.EksporJawaban::MINIMAL.' jawaban, supaya pengisinya tidak bisa ditebak.'
                : 'Bagikan link untuk mulai mengumpulkan jawaban.');
    }

    private function bisaUbahSah(Respon $r): bool
    {
        return $r->konteks->periode?->status !== StatusPeriode::Terbit;
    }

    private function ubahSah(Respon $r, bool $sah, ?string $alasan): void
    {
        abort_unless($this->bisaUbahSah($r), 403);
        $r->konteks->update(['sah' => $sah, 'alasan_tidak_sah' => $alasan]);
        $r->konteks->periode?->catat($sah ? 'Satu jawaban kuesioner dihitung lagi' : 'Satu jawaban kuesioner dinyatakan tidak sah', alasan: $alasan);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('hadir')->label('Siapa yang sudah mengisi')->color('gray')->icon(Heroicon::OutlinedUserGroup)
                ->visible(fn () => $this->kuesioner()->punyaIdentitas())
                ->modalDescription('Daftar ini tidak terhubung ke jawaban.')
                ->modalContent(fn (): View => view('filament.kuesioner.hadir', ['hadir' => $this->hadir()]))
                ->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
            Action::make('ekspor')->label('Unduh Excel')->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn () => KuesionerResource::pengguna()->can('ekspor', $this->kuesioner()) && $this->jawaban()->exists())
                ->action(fn (): BinaryFileResponse => EksporJawaban::unduh($this->kuesioner(), KuesionerResource::pengguna())),
        ];
    }

    /** @return Collection<int, Participation> */
    private function hadir(): Collection
    {
        return Participation::query()->where('form_id', $this->kuesioner()->id)
            ->with(['employee.site', 'employee.department'])
            ->when(! KuesionerResource::pengguna()->adminPusat(), fn (Builder $q) => $q->whereHas('employee', fn (Builder $q) => $q->where('site_id', KuesionerResource::pengguna()->site_id)))
            ->get()->sortBy('employee.name')->values();
    }
}
