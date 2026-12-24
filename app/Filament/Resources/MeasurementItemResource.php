<?php

namespace App\Filament\Resources;

use App\Enums\Metode;
use App\Filament\Resources\MeasurementItemResource\Pages\DaftarItem;
use App\Filament\Resources\MeasurementItemResource\Pages\LihatItem;
use App\Models\Indicator;
use App\Models\ItemMethod;
use App\Models\ItemRule;
use App\Models\MeasurementItem;
use App\Models\Parameter;
use App\Skor\MaturityLevel;
use BackedEnum;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MeasurementItemResource extends Resource
{
    protected static ?string $model = MeasurementItem::class;

    protected static ?string $modelLabel = 'item SML';

    protected static ?string $pluralModelLabel = 'item SML';

    protected static ?string $slug = 'item-sml';

    protected static ?string $recordTitleAttribute = 'code';

    protected static bool $isGloballySearchable = false;

    protected static string|UnitEnum|null $navigationGroup = 'Safety Maturity Level';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        $rubrik = [];
        foreach (MaturityLevel::cases() as $l) {
            $rubrik[] = Textarea::make("rubrik_{$l->value}")->label("Rubrik {$l->value} ({$l->name})")->required()->maxLength(4000)->trim()->autosize();
        }

        return $schema->columns(1)->components([
            TextInput::make('code')->label('Kode')->disabled()->helperText('Kode dan bobot tidak bisa diubah, karena dipakai rumus skor.'),
            Textarea::make('name')->label('Nama item')->required()->maxLength(1000)->trim()->autosize(),
            ...$rubrik,
            Textarea::make('dokumen')->label('Dokumen yang diperiksa')->maxLength(2000)->trim()->autosize()->helperText('Satu dokumen per baris.')
                ->visible(fn (MeasurementItem $record) => $record->methods->contains('metode', Metode::Dokumen)),
            Repeater::make('methods')->label('Pertanyaan')->addable(false)->deletable(false)->reorderable(false)
                ->relationship('methods', fn (Builder $query) => $query->whereNotNull('pertanyaan'))
                ->visible(fn (MeasurementItem $record) => $record->methods->contains(fn (ItemMethod $b) => $b->metode->berpertanyaan()))
                ->itemLabel(fn (array $state) => ItemMethod::query()->find($state['id'] ?? null)?->judul())
                ->schema([Textarea::make('pertanyaan')->hiddenLabel()->validationAttribute('pertanyaan')->required()->maxLength(4000)->trim()->autosize()]),
            Group::make()->relationship('aturan')->visible(fn (MeasurementItem $record) => $record->aturan !== null)->schema([
                Section::make('Skor otomatis')->compact()->columns(4)->description(fn (?ItemRule $record) => $record ? "{$record->sebutan}. Diperiksa dari skor 5 ke 2, yang pertama terpenuhi dipakai." : null)
                    ->schema(array_merge(...array_map(fn (int $n) => [
                        Hidden::make("batas.$n.tanda"),
                        TextInput::make("batas.$n.nilai")->label("Skor $n")->prefix(fn (Get $get) => $get("batas.$n.tanda"))->required()->numeric()->minValue(0)->dehydrateStateUsing(fn (mixed $state) => (float) $state),
                    ], [5, 4, 3, 2]))),
            ]),
            Toggle::make('is_active')->label('Aktif')->helperText('Item nonaktif tidak ikut dalam periode penilaian yang dibuat setelahnya.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['parameter', 'methods']))
            ->defaultSort('sort')
            ->searchPlaceholder('Cari kode atau nama')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable(query: self::cari(...))->sortable(['sort']),
                TextColumn::make('name')->label('Item')->wrap()->description(fn (MeasurementItem $i) => $i->parameter->judul()),
                TextColumn::make('metode')->label('Dinilai lewat')->wrap()
                    ->state(fn (MeasurementItem $i) => $i->methods->map(fn (ItemMethod $b) => $b->metode->getLabel())->unique()->implode(', ')),
                TextColumn::make('tinjau')->label('Status')->badge()
                    ->state(fn (MeasurementItem $i) => ! $i->is_active ? 'Nonaktif' : ($i->perlu_ditinjau || $i->methods->contains(fn (ItemMethod $b) => $b->perlu_ditinjau !== null) ? 'Perlu ditinjau' : null))
                    ->color(fn (string $state) => $state === 'Nonaktif' ? 'gray' : 'warning'),
            ])
            ->filters([
                SelectFilter::make('indikator')->label('Indikator')->options(fn () => Indicator::query()->orderBy('sort')->get()->mapWithKeys(fn (Indicator $i) => [$i->id => $i->judul()]))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn (Builder $q, string $id) => $q->whereRelation('parameter', 'indicator_id', $id))),
                SelectFilter::make('parameter_id')->label('Parameter')->searchable()->options(fn () => Parameter::query()->orderBy('sort')->get()->mapWithKeys(fn (Parameter $p) => [$p->id => $p->judul()])),
                SelectFilter::make('metode')->label('Dinilai lewat')->options(Metode::class)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn (Builder $q, string $m) => $q->whereRelation('methods', 'metode', $m))),
                Filter::make('tinjau')->label('Perlu ditinjau')->toggle()->query(self::perluDitinjau(...)),
            ])
            ->recordUrl(fn (MeasurementItem $i) => self::getUrl('lihat', ['record' => $i]));
    }

    /**
     * @param  Builder<MeasurementItem>  $query
     * @return Builder<MeasurementItem>
     */
    public static function cari(Builder $query, string $search): Builder
    {
        return $query->cari($search);
    }

    /**
     * @param  Builder<MeasurementItem>  $query
     * @return Builder<MeasurementItem>
     */
    public static function perluDitinjau(Builder $query): Builder
    {
        return $query->perluDitinjau();
    }

    public static function getPages(): array
    {
        return ['index' => DaftarItem::route('/'), 'lihat' => LihatItem::route('/{record}')];
    }
}
