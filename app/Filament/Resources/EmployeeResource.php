<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EmployeeResource\Pages\KelolaEmployee;
use App\Models\Employee;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static ?string $modelLabel = 'karyawan';

    protected static ?string $pluralModelLabel = 'karyawan';

    protected static ?string $slug = 'karyawan';

    protected static string|UnitEnum|null $navigationGroup = 'Data master';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        // Pilihan nonaktif hanya tampil jika sudah terpasang di data ini.
        $aktif = fn (string $kolom) => fn (Builder $query, ?Model $record) => $query
            ->where(fn (Builder $q) => $q->where('is_active', true)->when($record, fn (Builder $q) => $q->orWhere('id', $record->getAttribute($kolom))))
            ->orderBy('name');

        return $schema->columns(1)->components([
            TextInput::make('employee_no')->label('ID karyawan')->required()->maxLength(30)->trim()->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama')->required()->maxLength(255)->trim(),
            Select::make('position_id')->label('Jabatan')->relationship('position', 'name', $aktif('position_id'))->searchable()->preload()->required(),
            Select::make('department_id')->label('Departemen')->relationship('department', 'name', $aktif('department_id'))->searchable()->preload()->required(),
            Select::make('site_id')->label('Site')->relationship('site', 'name', $aktif('site_id'))->preload()->required()
                ->visible(fn () => auth()->user()->adminPusat()),
            Toggle::make('is_active')->label('Aktif')->default(true)->helperText('Karyawan nonaktif tidak bisa mengisi kuesioner.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('employee_no')->label('ID')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('position.name')->label('Jabatan')->sortable(),
                TextColumn::make('department.name')->label('Departemen')->sortable(),
                TextColumn::make('site.name')->label('Site')->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('position_id')->label('Jabatan')->relationship('position', 'name')->preload()->searchable(),
                SelectFilter::make('department_id')->label('Departemen')->relationship('department', 'name')->preload(),
                SelectFilter::make('site_id')->label('Site')->relationship('site', 'name')->preload()->visible(fn () => auth()->user()->adminPusat()),
                TernaryFilter::make('is_active')->label('Aktif'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getEloquentQuery(): Builder
    {
        $pengguna = auth()->user();

        return parent::getEloquentQuery()->when(! $pengguna->adminPusat(), fn (Builder $q) => $q->where('site_id', $pengguna->site_id));
    }

    public static function getPages(): array
    {
        return ['index' => KelolaEmployee::route('/')];
    }
}
