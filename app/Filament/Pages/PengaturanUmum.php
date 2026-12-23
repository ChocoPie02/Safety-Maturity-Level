<?php

namespace App\Filament\Pages;

use App\Support\Pengaturan;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
class PengaturanUmum extends Page
{
    protected static ?string $title = 'Pengaturan';

    protected static ?string $slug = 'pengaturan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 99;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->adminPusat() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(array_combine(array_keys(Pengaturan::BAWAAN), array_map(Pengaturan::ambil(...), array_keys(Pengaturan::BAWAAN))));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            TextInput::make('nama_aplikasi')->label('Nama aplikasi')->required()->maxLength(24)->trim(),
            ColorPicker::make('warna')->label('Warna utama')->required()
                ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                    if (! Pengaturan::cukupGelap((string) $value)) {
                        $fail('Pilih warna yang lebih gelap. Tulisan putih di atas warna ini sulit dibaca.');
                    }
                }),
            FileUpload::make('logo')->label('Logo')->disk('public')->directory('logo')->visibility('public')->maxSize(1024)
                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                ->helperText('PNG, JPG, atau WebP, paling besar 1 MB. Kosongkan untuk memakai logo bawaan.'),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('simpan')
                ->footer([Actions::make([Action::make('simpan')->label('Simpan perubahan')->submit('simpan')])]),
        ]);
    }

    public function simpan(): void
    {
        abort_unless(static::canAccess(), 403);
        Pengaturan::simpan($this->form->getState());
        Notification::make()->success()->title('Pengaturan tersimpan')->send();
    }
}
