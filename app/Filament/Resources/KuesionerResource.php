<?php

namespace App\Filament\Resources;

use App\Enums\IzinModul;
use App\Filament\Resources\KuesionerResource\Pages\BuilderKuesioner;
use App\Filament\Resources\KuesionerResource\Pages\DaftarKuesioner;
use App\Filament\Resources\KuesionerResource\Pages\DashboardKuesioner;
use App\Filament\Resources\KuesionerResource\Pages\HalamanKuesioner;
use App\Filament\Resources\KuesionerResource\Pages\JawabanKuesioner;
use App\Filament\Resources\KuesionerResource\Pages\LinkKuesioner;
use App\Filament\Resources\KuesionerResource\Pages\RekapKuesioner;
use App\Filament\Resources\KuesionerResource\Pages\SampelKuesioner;
use App\Models\Kuesioner;
use App\Models\Module;
use App\Models\Respon;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KuesionerResource extends Resource
{
    protected static ?string $model = Kuesioner::class;

    protected static ?string $modelLabel = 'kuesioner';

    protected static ?string $pluralModelLabel = 'kuesioner';

    protected static ?string $slug = 'kuesioner';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isGloballySearchable = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 0;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    /** @return Builder<Kuesioner> */
    public static function getEloquentQuery(): Builder
    {
        return Kuesioner::query()->untuk(self::pengguna());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            self::isianNama(),
            Select::make('module_id')->label('Modul')->required()->native(false)
                ->options(fn () => Module::query()->orderBy('name')->get()->filter(fn (Module $m) => self::pengguna()->bisaModul($m, IzinModul::KelolaKuesioner))->pluck('name', 'id'))
                ->helperText('Modul menentukan siapa yang boleh mengelola dan melihat hasilnya.')->visibleOn('create'),
            self::isianKeterangan(),
        ]);
    }

    public static function isianNama(): Component
    {
        return TextInput::make('name')->label('Nama kuesioner')->required()->maxLength(100)->trim()->placeholder('Misalnya: Evaluasi induksi');
    }

    public static function isianKeterangan(): Component
    {
        return Textarea::make('description')->label('Pengantar untuk responden')->rows(3)->maxLength(600)->trim()->helperText('Boleh dikosongkan. Tampil di layar pertama.');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['module', 'site', 'sections.fields', 'links.kuesioner.module', 'links.site'])
                ->withCount(['responses' => fn (Builder $q) => self::batasiSite($q)]))
            ->defaultSort('name')
            ->groups([Group::make('module.name')->label('Modul')->titlePrefixedWithLabel(false)])
            ->defaultGroup('module.name')
            ->groupingSettingsHidden()
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable()->wrap()
                    ->description(fn (Kuesioner $k) => $k->site ? "Hanya {$k->site->name}" : null),
                TextColumn::make('pertanyaan')->label('Pertanyaan')->state(fn (Kuesioner $k) => $k->pertanyaan()->count()),
                TextColumn::make('responses_count')->label('Jawaban'),
                TextColumn::make('terbuka')->label('Link terbuka')->state(fn (Kuesioner $k) => $k->links
                    ->filter(fn ($l) => (self::pengguna()->adminPusat() || $l->site_id === self::pengguna()->site_id) && $l->keadaan()->value === 'terbuka')->count()),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Arsip')->placeholder('Semua')->trueLabel('Dipakai')->falseLabel('Diarsipkan')->default(true),
            ])
            ->recordUrl(fn (Kuesioner $k) => self::getUrl(self::pengguna()->can('update', $k) ? 'builder' : 'link', ['record' => $k]))
            ->recordActions([ActionGroup::make([
                self::aksiSalin(),
                Action::make('arsip')->label(fn (Kuesioner $k) => $k->is_active ? 'Arsipkan' : 'Pakai lagi')->icon(Heroicon::OutlinedArchiveBox)
                    ->authorize('update')->requiresConfirmation()
                    ->modalDescription(fn (Kuesioner $k) => $k->is_active ? 'Semua linknya berhenti menerima jawaban. Jawaban yang sudah masuk tetap ada.' : 'Link yang masih berlaku kembali menerima jawaban.')
                    ->action(fn (Kuesioner $k) => $k->update(['is_active' => ! $k->is_active])),
                DeleteAction::make()->modalDescription('Pertanyaan dan pengaturannya ikut dihapus.'),
            ])->label('Lainnya')])
            ->emptyStateHeading('Belum ada kuesioner')
            ->emptyStateDescription('Buat yang pertama, lalu susun pertanyaannya di Builder.');
    }

    public static function aksiSalin(): Action
    {
        return Action::make('salin')->label('Salin')->icon(Heroicon::OutlinedDocumentDuplicate)->authorize('view')
            ->visible(fn () => self::pengguna()->can('create', Kuesioner::class))
            ->modalHeading('Salin kuesioner')->modalDescription('Pertanyaan dan semua pengaturan Builder ikut disalin. Link dan jawaban tidak ikut.')
            ->fillForm(fn (Kuesioner $record) => ['name' => mb_substr($record->name, 0, 90).' (salinan)'])
            ->schema([self::isianNama()])->modalSubmitActionLabel('Salin')
            ->action(function (Kuesioner $record, array $data, Action $action): void {
                $baru = $record->salin($data['name'], self::siteBaru());
                Notification::make()->success()->title('Salinan dibuat')->send();
                $action->redirect(self::getUrl('builder', ['record' => $baru]));
            });
    }

    /** Kuesioner buatan admin site hanya berlaku untuk sitenya. */
    public static function siteBaru(): ?int
    {
        return self::pengguna()->adminPusat() ? null : self::pengguna()->site_id;
    }

    /**
     * Admin site hanya menghitung dan melihat jawaban dari sitenya.
     *
     * @param  Builder<Respon>  $q
     * @return Builder<Respon>
     */
    public static function batasiSite(Builder $q): Builder
    {
        return self::pengguna()->adminPusat() ? $q : $q->whereHas('konteks', fn (Builder $q) => $q->where('site_id', self::pengguna()->site_id));
    }

    public static function pengguna(): User
    {
        return auth()->user() ?? abort(403);
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([BuilderKuesioner::class, LinkKuesioner::class, JawabanKuesioner::class, RekapKuesioner::class,
            ...($page instanceof HalamanKuesioner && $page->kuesioner()->isiBagian('dashboard') !== null ? [DashboardKuesioner::class] : []),
            ...($page instanceof HalamanKuesioner && $page->kuesioner()->isiBagian('sampling') !== null && ! $page->kuesioner()->dinilai() ? [SampelKuesioner::class] : [])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => DaftarKuesioner::route('/'),
            'builder' => BuilderKuesioner::route('/{record}/builder'),
            'dashboard' => DashboardKuesioner::route('/{record}/dashboard'),
            'link' => LinkKuesioner::route('/{record}/link'),
            'jawaban' => JawabanKuesioner::route('/{record}/jawaban'),
            'sampel' => SampelKuesioner::route('/{record}/sampel'),
            'rekap' => RekapKuesioner::route('/{record}/rekap'),
        ];
    }
}
