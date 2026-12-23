<?php

namespace App\Livewire\Builder;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Str;

class Responden extends LayarIsian
{
    protected function jenis(): string
    {
        return 'responden';
    }

    protected function isian(): array
    {
        return [
            Radio::make('kenal')->label('Cara mengenali responden')->required()
                ->options(['id' => 'ID dan nama', 'tanpa' => 'Tanpa identitas'])
                ->descriptions([
                    'id' => 'Dicocokkan dengan daftar karyawan. Satu orang hanya bisa mengisi sekali, dan jabatannya terisi otomatis. ID dan nama tidak disimpan bersama jawaban.',
                    'tanpa' => 'Siapa pun yang punya link bisa mengisi. Pengisian ganda tidak bisa dicegah sepenuhnya.',
                ]),
            Repeater::make('umum')->label('Data umum yang ditanyakan')
                ->helperText('Hanya yang dinyalakan yang ditanyakan. Semakin banyak data umum, semakin mudah seseorang dikenali dari jawabannya.')
                ->schema([
                    Hidden::make('kunci')->default(fn () => Str::lower(Str::random(8))),
                    Toggle::make('aktif')->label('Tanyakan')->default(true),
                    TextInput::make('label')->label('Nama data')->required()->maxLength(60)->trim()->distinct(),
                    TagsInput::make('pilihan')->label('Pilihan')->required()->placeholder('Ketik pilihan, lalu Enter')->reorderable()
                        ->nestedRecursiveRules(['string', 'max:80'])->rules(['array', 'min:2'])->validationMessages(['min' => 'Isi sedikitnya dua pilihan.']),
                ])
                ->itemLabel(fn (array $state): string => ($state['label'] ?? '') ?: 'Data baru')
                ->columns(['md' => 3])->defaultItems(0)->maxItems(20)->addActionLabel('Tambah data umum')->collapsible(),
        ];
    }
}
