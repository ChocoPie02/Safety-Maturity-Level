<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Enums\Peran;
use App\Filament\Resources\UserResource;
use App\Models\Module;
use App\Models\User;
use Illuminate\Support\Arr;

/** Peran dan izin modul disimpan terpisah dari kolom tabel users. */
trait MenyimpanAkses
{
    private ?string $peranBaru = null;

    /** @var list<string> */
    private array $izinBaru = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function pisahkanAkses(array $data): array
    {
        $this->peranBaru = $data['peran'] ?? null;
        $this->izinBaru = array_values(Arr::flatten($data['izin'] ?? []));
        unset($data['peran'], $data['izin']);

        if (! auth()->user()->adminPusat()) {
            $data['site_id'] = auth()->user()->site_id;
        } elseif ($this->peranBaru === Peran::SuperAdmin->value) {
            $data['site_id'] = null;
        }

        return $data;
    }

    private function simpanAkses(User $akun): void
    {
        if ($this->peranBaru !== null) {
            abort_unless(array_key_exists($this->peranBaru, UserResource::pilihanPeran()), 403);
            $akun->syncRoles([$this->peranBaru]);
        }

        // Izin yang tidak boleh diatur oleh pengguna ini dibiarkan seperti semula.
        $boleh = Module::query()->where('is_active', true)->get()->flatMap(fn (Module $m) => array_keys(UserResource::pilihanIzin($m)));
        $tetap = $akun->getDirectPermissions()->pluck('name')->diff($boleh);
        $akun->syncPermissions($tetap->merge($boleh->intersect($this->izinBaru))->all());
    }
}
