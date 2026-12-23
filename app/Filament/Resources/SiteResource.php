<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SiteResource\Pages\KelolaSite;
use App\Models\Site;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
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
            ->recordActions([EditAction::make(), DeleteAction::make()]);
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
