<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ModuleResource\Pages\KelolaModule;
use App\Models\Module;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ModuleResource extends Resource
{
    protected static ?string $model = Module::class;

    protected static ?string $modelLabel = 'modul';

    protected static ?string $pluralModelLabel = 'modul';

    protected static ?string $slug = 'modul';

    protected static string|UnitEnum|null $navigationGroup = 'Akses';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Nama modul')->required()->maxLength(255)->trim()->unique(ignoreRecord: true),
            TextInput::make('slug')->label('Nama di alamat')->required()->maxLength(40)->unique(ignoreRecord: true)
                ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')->disabledOn('edit')
                ->helperText('Huruf kecil, angka, dan tanda hubung, misalnya evaluasi-training. Tidak bisa diubah setelah dibuat.'),
            Toggle::make('is_active')->label('Aktif')->default(true)->helperText('Dashboard modul yang nonaktif tidak bisa dibuka siapa pun.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('slug')->label('Nama di alamat'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => KelolaModule::route('/')];
    }
}
