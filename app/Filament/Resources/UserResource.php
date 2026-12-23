<?php

namespace App\Filament\Resources;

use App\Enums\IzinModul;
use App\Enums\Peran;
use App\Filament\Resources\UserResource\Pages\BuatUser;
use App\Filament\Resources\UserResource\Pages\DaftarUser;
use App\Filament\Resources\UserResource\Pages\UbahUser;
use App\Models\Module;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'pengguna';

    protected static ?string $slug = 'pengguna';

    protected static string|UnitEnum|null $navigationGroup = 'Akses';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 1;

    /** @return array<string, string> peran yang boleh diberikan oleh pengguna yang sedang login */
    public static function pilihanPeran(): array
    {
        return collect(Peran::cases())
            ->reject(fn (Peran $p) => $p === Peran::SuperAdmin && ! auth()->user()->adminPusat())
            ->mapWithKeys(fn (Peran $p) => [$p->value => $p->getLabel()])->all();
    }

    /** @return array<string, string> izin modul yang boleh diberikan: hanya yang juga dimiliki pemberi */
    public static function pilihanIzin(Module $modul): array
    {
        return collect(IzinModul::cases())
            ->filter(fn (IzinModul $i) => auth()->user()->bisaModul($modul, $i))
            ->mapWithKeys(fn (IzinModul $i) => [$i->untuk($modul) => $i->getLabel()])->all();
    }

    public static function form(Schema $schema): Schema
    {
        $sendiri = fn (?User $record): bool => $record?->is(auth()->user()) ?? false;
        $modul = Module::query()->where('is_active', true)->orderBy('name')->get()->filter(fn (Module $m) => self::pilihanIzin($m) !== []);

        return $schema->components([
            Section::make('Akun')->columnSpanFull()->columns(2)->schema([
                TextInput::make('name')->label('Nama')->required()->maxLength(255)->trim(),
                TextInput::make('email')->label('Email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('password')->label('Kata sandi')->password()->revealable()->autocomplete('new-password')
                    ->rule(Password::min(10)->letters()->numbers())->maxLength(72)
                    ->required(fn (string $operation) => $operation === 'create')->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Kosongkan jika tidak diganti.' : 'Minimal 10 karakter, dengan huruf dan angka.'),
                Select::make('peran')->label('Peran')->options(fn () => self::pilihanPeran())->required()->live()->disabled($sendiri),
                Select::make('site_id')->label('Site')->relationship('site', 'name', fn (Builder $query) => $query->orderBy('name'))->preload()
                    ->required(fn (Get $get) => $get('peran') === Peran::SiteAdmin->value)
                    ->hidden(fn (Get $get) => ! auth()->user()->adminPusat() || $get('peran') === Peran::SuperAdmin->value)
                    ->helperText('Kosongkan jika akun ini untuk semua site.'),
                Toggle::make('is_active')->label('Aktif')->default(true)->inline(false)->disabled($sendiri)->helperText('Akun nonaktif tidak bisa login.'),
            ]),
            Section::make('Akses modul')->columnSpanFull()->columns(3)
                ->description('Admin pusat bisa membuka semua modul.')
                ->hidden(fn (Get $get) => $modul->isEmpty() || $get('peran') === Peran::SuperAdmin->value)
                ->schema($modul->map(fn (Module $m) => CheckboxList::make('izin.'.$m->id)->label($m->name)->options(self::pilihanIzin($m)))->values()->all()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('roles.name')->label('Peran')->formatStateUsing(fn (string $state) => Peran::tryFrom($state)?->getLabel() ?? $state),
                TextColumn::make('site.name')->label('Site')->placeholder('Semua site'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Aktif')])
            ->recordActions([EditAction::make()]);
    }

    /** Admin site hanya melihat akun di site-nya. */
    public static function getEloquentQuery(): Builder
    {
        $pengguna = auth()->user();

        return parent::getEloquentQuery()->with('roles')->when(! $pengguna->adminPusat(), fn (Builder $q) => $q->where('site_id', $pengguna->site_id));
    }

    public static function getPages(): array
    {
        return ['index' => DaftarUser::route('/'), 'create' => BuatUser::route('/buat'), 'edit' => UbahUser::route('/{record}/ubah')];
    }
}
