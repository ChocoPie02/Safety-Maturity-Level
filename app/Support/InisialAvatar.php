<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Gambar inisial dibuat di sini. Bawaan Filament mengirim nama pengguna ke situs lain. */
class InisialAvatar implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $inisial = Str::of(Filament::getNameForDefaultAvatar($record))->squish()->explode(' ')->take(2)
            ->map(fn (string $kata) => Str::upper(Str::substr($kata, 0, 1)))->implode('');
        $warna = Pengaturan::ambil('warna');

        return 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" fill="'.e($warna).'"/>'
            .'<text x="20" y="26" fill="#fff" font-family="sans-serif" font-size="16" text-anchor="middle">'.e($inisial).'</text></svg>'
        );
    }
}
