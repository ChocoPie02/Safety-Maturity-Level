<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MasterChangeResource\Pages\DaftarPerubahan;
use App\Models\Department;
use App\Models\ItemMethod;
use App\Models\MasterChange;
use App\Models\MeasurementItem;
use App\Models\Position;
use App\Models\Site;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MasterChangeResource extends Resource
{
    protected static ?string $model = MasterChange::class;

    protected static ?string $modelLabel = 'riwayat perubahan';

    protected static ?string $pluralModelLabel = 'riwayat perubahan';

    protected static ?string $slug = 'riwayat-perubahan';

    protected static string|UnitEnum|null $navigationGroup = 'Data master';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 9;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y, H.i'),
                TextColumn::make('oleh')->label('Oleh')->state(fn (MasterChange $r) => $r->oleh())->wrap(),
                TextColumn::make('judul')->label('Data')->searchable()->wrap()->description(fn (MasterChange $r) => $r->namaKolom()),
                TextColumn::make('lama')->label('Sebelumnya')->wrap()->placeholder('(kosong)')->lineClamp(4)->tooltip(fn (MasterChange $r) => $r->lama),
                TextColumn::make('baru')->label('Menjadi')->wrap()->placeholder('(kosong)')->lineClamp(4)->tooltip(fn (MasterChange $r) => $r->baru),
            ])
            ->filters([
                SelectFilter::make('data_type')->label('Jenis data')->options([
                    Site::class => 'Site', Department::class => 'Departemen', Position::class => 'Jabatan', MeasurementItem::class => 'Item SML', ItemMethod::class => 'Pertanyaan SML',
                ]),
            ])
            ->emptyStateHeading('Belum ada perubahan');
    }

    public static function getPages(): array
    {
        return ['index' => DaftarPerubahan::route('/')];
    }
}
