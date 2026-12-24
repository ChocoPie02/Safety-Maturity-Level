<?php

namespace App\Models;

use App\Models\Concerns\MencatatPerubahan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property bool $is_active
 */
#[Fillable(['name', 'is_active'])]
class Department extends Model
{
    use MencatatPerubahan;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /** @return BelongsToMany<Site, $this> */
    public function sites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class);
    }

    /** @return HasMany<Employee, $this> */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public static function kolomTercatat(): array
    {
        return ['name' => 'Nama', 'is_active' => 'Aktif'];
    }

    public function judulPerubahan(): string
    {
        return "Departemen {$this->name}";
    }

    /** Data yang sudah dipakai hanya boleh dinonaktifkan. */
    public function dipakai(): bool
    {
        return $this->employees()->exists();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
