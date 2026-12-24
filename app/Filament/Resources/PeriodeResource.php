<?php

namespace App\Filament\Resources;

use App\Enums\JenisPeriode;
use App\Enums\PeranTim;
use App\Enums\StatusPeriode;
use App\Filament\Resources\PeriodeResource\Pages\BuatPeriode;
use App\Filament\Resources\PeriodeResource\Pages\DaftarPeriode;
use App\Filament\Resources\PeriodeResource\Pages\RingkasanPeriode;
use App\Filament\Resources\PeriodeResource\Pages\SampelPeriode;
use App\Models\AssessmentPeriod;
use App\Models\Indicator;
use App\Models\Kuesioner;
use App\Models\Site;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PeriodeResource extends Resource
{
    protected static ?string $model = AssessmentPeriod::class;

    protected static ?string $modelLabel = 'periode penilaian';

    protected static ?string $pluralModelLabel = 'periode penilaian';

    protected static ?string $slug = 'periode';

    protected static ?string $recordTitleAttribute = 'nama';

    protected static bool $isGloballySearchable = false;

    protected static string|UnitEnum|null $navigationGroup = 'Safety Maturity Level';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 0;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    /** @return Builder<AssessmentPeriod> */
    public static function getEloquentQuery(): Builder
    {
        return AssessmentPeriod::query()->untuk(KuesionerResource::pengguna());
    }

    /** @return array<int, string> */
    public static function site(): array
    {
        $user = KuesionerResource::pengguna();

        return Site::query()->where('is_active', true)->when(! $user->adminPusat(), fn (Builder $q) => $q->whereKey($user->site_id))->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int, string> kuesioner yang pertanyaannya dihitung ke skor SML */
    private static function kuesioner(): array
    {
        return Kuesioner::query()->untuk(KuesionerResource::pengguna())->where('is_active', true)->whereRelation('module', 'slug', 'sml')->with('sections.fields')->orderBy('name')->get()
            ->filter(fn (Kuesioner $k) => $k->dinilai())->pluck('name', 'id')->all();
    }

    /** @return list<Component> */
    public static function isianUmum(): array
    {
        return [
            Select::make('site_id')->label('Site')->options(fn () => self::site())->required()->native(false)->live()->in(fn () => array_keys(self::site()))
                ->default(fn () => count(self::site()) === 1 ? array_key_first(self::site()) : null)
                ->afterStateUpdated(fn (Set $set) => $set('jenis', JenisPeriode::Penuh->value))->visibleOn('create'),
            TextInput::make('nama')->label('Nama periode')->required()->maxLength(120)->trim()->placeholder('Misalnya: SML 2026'),
            Grid::make(2)->schema([
                DatePicker::make('mulai')->label('Mulai')->required()->default(today()),
                DatePicker::make('selesai')->label('Selesai')->required()->afterOrEqual('mulai')->default(today()->addMonth()),
            ]),
            Select::make('form_id')->label('Kuesioner persepsi')->options(fn () => self::kuesioner())->required()->native(false)->selectablePlaceholder(false)
                ->in(fn () => array_keys(self::kuesioner()))->default(fn () => array_key_first(self::kuesioner()))->visibleOn('create')
                ->helperText('Jabatan, sampling, dan cara mengenali responden diatur di Builder kuesioner ini.'),
        ];
    }

    /** @return list<Component> */
    public static function isianCakupan(): array
    {
        $penuh = fn (Get $get): ?AssessmentPeriod => $get('site_id') ? AssessmentPeriod::penuhTerakhir((int) $get('site_id')) : null;
        $sebagian = fn (Get $get): bool => ($get('jenis') instanceof JenisPeriode ? $get('jenis') : JenisPeriode::tryFrom((string) $get('jenis'))) === JenisPeriode::Sebagian;

        return [
            Radio::make('jenis')->label('Jenis penilaian')->options(JenisPeriode::class)->default(JenisPeriode::Penuh)->required()->live()
                ->rule(fn (Get $get): Closure => fn (string $a, mixed $v, Closure $gagal) => $sebagian($get) && ! $penuh($get)
                    ? $gagal('Site ini belum punya penilaian penuh yang dipublikasikan, jadi penilaian sebagian belum bisa dibuat.') : null),
            Text::make(fn (Get $get) => 'Indikator lain memakai hasil '.$penuh($get)?->nama.' ('.$penuh($get)?->selesai->translatedFormat('j F Y').').')->visible(fn (Get $get) => $sebagian($get) && $penuh($get)),
            CheckboxList::make('indikator')->label('Indikator yang dinilai')->visible($sebagian)->required()->maxItems(3)
                ->options(fn () => Indicator::query()->withCount('items')->orderBy('sort')->get()->mapWithKeys(fn (Indicator $i) => [$i->id => $i->judul().' ('.$i->getAttribute('items_count').' item)'])),
        ];
    }

    /** @return list<Component> */
    public static function isianTim(): array
    {
        $auditor = fn (Get $get): bool => ($get('peran') instanceof PeranTim ? $get('peran') : PeranTim::tryFrom((string) $get('peran'))) === PeranTim::Auditor;

        return [
            Repeater::make('tim')->label('Tim penilai')->columns(['md' => 3])->maxItems(40)->addActionLabel('Tambah anggota')->reorderable(false)
                ->helperText('Sebelum periode dibuka, tim harus memuat auditor internal SMKP dengan nomor registrasi dan perwakilan pekerja.')
                ->itemLabel(fn (array $state): string => ($state['nama'] ?? '') ?: 'Anggota baru')
                ->default([['peran' => PeranTim::Auditor->value], ['peran' => PeranTim::PerwakilanPekerja->value]])
                ->schema([
                    TextInput::make('nama')->label('Nama')->required()->maxLength(255)->trim(),
                    Select::make('peran')->label('Peran')->options(PeranTim::class)->required()->native(false)->live(),
                    TextInput::make('no_registrasi')->label('Nomor registrasi auditor')->maxLength(60)->trim()->required($auditor)
                        ->helperText(fn (Get $get) => $auditor($get) ? null : 'Isi jika orang ini juga auditor internal SMKP.'),
                ]),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('site'))
            ->defaultSort('mulai', 'desc')
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable()->wrap()->weight('semibold')->description(fn (AssessmentPeriod $p) => $p->jenis === JenisPeriode::Sebagian ? 'Penilaian sebagian' : null),
                TextColumn::make('site.name')->label('Site')->sortable(),
                TextColumn::make('mulai')->label('Waktu')->sortable()->formatStateUsing(fn (AssessmentPeriod $p) => $p->mulai->translatedFormat('j M Y').' sampai '.$p->selesai->translatedFormat('j M Y')),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status')->options(StatusPeriode::class),
                SelectFilter::make('site_id')->label('Site')->options(fn () => self::site())->visible(fn () => KuesionerResource::pengguna()->adminPusat()),
            ])
            ->recordUrl(fn (AssessmentPeriod $p) => self::getUrl('ringkasan', ['record' => $p]))
            ->recordActions([DeleteAction::make()])
            ->emptyStateHeading('Belum ada periode penilaian')
            ->emptyStateDescription('Buat periode untuk satu site, lalu buka saat tim dan target sampelnya siap.');
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([RingkasanPeriode::class, SampelPeriode::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => DaftarPeriode::route('/'),
            'create' => BuatPeriode::route('/buat'),
            'ringkasan' => RingkasanPeriode::route('/{record}'),
            'sampel' => SampelPeriode::route('/{record}/sampel'),
        ];
    }
}
