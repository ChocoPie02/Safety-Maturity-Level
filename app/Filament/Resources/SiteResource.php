<?php

namespace App\Filament\Resources;

use App\Enums\PemicuPenilaian;
use App\Filament\Resources\SiteResource\Pages\KelolaSite;
use App\Models\AssessmentPeriod;
use App\Models\Site;
use App\Models\SiteTrigger;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class SiteResource extends Resource
{
    protected static ?string $model = Site::class;

    protected static ?string $modelLabel = 'site';

    protected static ?string $pluralModelLabel = 'site';

    protected static ?string $slug = 'site';

    protected static string|UnitEnum|null $navigationGroup = 'Data master';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Nama site')->required()->maxLength(255)->trim()->unique(ignoreRecord: true),
            Toggle::make('is_active')->label('Aktif')->default(true)->helperText('Yang nonaktif tidak bisa dipilih lagi, tetapi data lamanya tetap ada.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('employees_count')->label('Karyawan')->counts('employees')->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Aktif')])
            ->recordActions([
                Action::make('pemicu')->label('Catat pemicu')->icon(Heroicon::OutlinedBellAlert)
                    ->visible(fn (Site $s) => $s->is_active && auth()->user()?->can('create', AssessmentPeriod::class))->modalWidth(Width::Large)
                    ->modalHeading('Catat pemicu penilaian ulang')->modalDescription('Site ini lalu muncul di halaman Ringkasan sampai ada periode penilaian baru.')
                    ->schema([
                        Select::make('jenis')->label('Peristiwa')->options(PemicuPenilaian::class)->required()->native(false),
                        DatePicker::make('tanggal')->label('Tanggal')->required()->default(today())->maxDate(today()),
                        Textarea::make('catatan')->label('Catatan')->maxLength(1000)->trim(),
                    ])->modalSubmitActionLabel('Catat')
                    ->action(fn (Site $s, array $data) => SiteTrigger::query()->create([...$data, 'site_id' => $s->id, 'user_id' => auth()->id()]))
                    ->successNotificationTitle('Pemicu dicatat'),
                EditAction::make(), DeleteAction::make(),
            ]);
    }

    /** Admin site hanya melihat site-nya sendiri. */
    public static function getEloquentQuery(): Builder
    {
        $pengguna = auth()->user();

        return parent::getEloquentQuery()->when(! $pengguna->adminPusat(), fn (Builder $q) => $q->whereKey($pengguna->site_id));
    }

    public static function getPages(): array
    {
        return ['index' => KelolaSite::route('/')];
    }
}
