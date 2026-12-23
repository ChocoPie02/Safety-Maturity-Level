<?php

namespace App\Models;

use App\Enums\IzinModul;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;

#[Fillable(['slug', 'name', 'is_active'])]
class Module extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    protected static function booted(): void
    {
        static::created(function (Module $modul): void {
            foreach (IzinModul::cases() as $izin) {
                Permission::findOrCreate($izin->untuk($modul));
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
