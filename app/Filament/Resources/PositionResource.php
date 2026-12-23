<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PositionResource\Pages\KelolaPosition;
use App\Models\Position;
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
use UnitEnum;

class PositionResource extends Resource
{
    protected static ?string $model = Position::class;

    protected static ?string $modelLabel = 'jabatan';

    protected static ?string $pluralModelLabel = 'jabatan';

    protected static ?string $slug = 'jabatan';

    protected static string|UnitEnum|null $navigationGroup = 'Data master';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Nama jabatan')->required()->maxLength(255)->trim()->unique(ignoreRecord: true),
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

    public static function getPages(): array
    {
        return ['index' => KelolaPosition::route('/')];
    }
}
