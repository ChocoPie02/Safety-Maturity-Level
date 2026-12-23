<?php

namespace App\Filament\Resources\KuesionerResource\Pages;

use App\Filament\Resources\KuesionerResource;
use App\Models\Participation;
use App\Models\Pertanyaan;
use App\Models\Respon;
use App\Services\EksporJawaban;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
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

        return $table
            ->query(fn () => $this->jawaban()->with(['konteks', 'fieldsResponses']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Dikirim')->date($kenal ? 'F Y' : 'j M Y, H.i'),
                TextColumn::make('konteks.site_name')->label('Site'),
                ...($kenal ? [] : [TextColumn::make('konteks.department_name')->label('Departemen')]),
                ...($jabatan ? [TextColumn::make('konteks.kelompok_nama')->label('Kelompok')] : []),
                ...($jabatan && ! $kenal ? [TextColumn::make('konteks.jabatan_nama')->label('Jabatan')] : []),
                ...$pertanyaan->map(fn (Pertanyaan $p) => TextColumn::make("p{$p->id}")->label(Str::limit($p->name, 40))->tooltip($p->name)->placeholder('-')->wrap()->toggleable()
                    ->state(function (Respon $r) use ($p): ?string {
                        $j = $r->fieldsResponses->firstWhere('field_id', $p->id);

                        return $j ? $p->jenis()->tampilkan($j->response, $p->options ?? []) : null;
                    }))->all(),
            ])
            ->emptyStateHeading(fn () => $this->jumlah() ? 'Belum bisa ditampilkan' : 'Belum ada jawaban')
            ->emptyStateDescription(fn () => $this->jumlah()
                ? 'Kuesioner ini memakai ID dan nama. Jawaban satu site baru tampil setelah ada '.EksporJawaban::MINIMAL.' jawaban, supaya pengisinya tidak bisa ditebak.'
                : 'Bagikan link untuk mulai mengumpulkan jawaban.');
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
