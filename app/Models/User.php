<?php

namespace App\Models;

use App\Enums\IzinModul;
use App\Enums\Peran;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'site_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = ['is_active' => true];

    /** @return BelongsTo<Site, $this> */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function peran(): ?Peran
    {
        return Peran::tryFrom((string) $this->getRoleNames()->first());
    }

    public function adminPusat(): bool
    {
        return $this->peran() === Peran::SuperAdmin;
    }

    /** Akun pusat. Assessor dan pembaca dashboard tanpa site juga membaca semua site. */
    public function semuaSite(): bool
    {
        return $this->adminPusat() || ($this->site_id === null && $this->peran() !== Peran::SiteAdmin);
    }

    public function admin(): bool
    {
        return in_array($this->peran(), [Peran::SuperAdmin, Peran::SiteAdmin], true);
    }

    public function beranda(): string
    {
        return $this->peran()?->beranda() ?? '/hasil';
    }

    public function bisaModul(Module $modul, IzinModul $izin): bool
    {
        return $modul->is_active && ($this->adminPusat() || $this->checkPermissionTo($izin->untuk($modul)));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->admin();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
