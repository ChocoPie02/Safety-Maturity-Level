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
class Site extends Model
{
    use MencatatPerubahan;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /** @return BelongsToMany<Department, $this> */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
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
        return "Site {$this->name}";
    }

    /** Data yang sudah dipakai hanya boleh dinonaktifkan. */
    public function dipakai(): bool
    {
        return $this->employees()->exists() || $this->users()->exists() || AssessmentPeriod::query()->where('site_id', $this->id)->exists();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
