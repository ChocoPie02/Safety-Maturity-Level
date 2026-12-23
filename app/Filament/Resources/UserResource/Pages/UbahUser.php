<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\Module;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;

class UbahUser extends EditRecord
{
    use MenyimpanAkses;

    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $akun = $this->akun();
        $punya = $akun->getDirectPermissions()->pluck('name')->all();
        $data['peran'] = $akun->peran()?->value;
        foreach (Module::query()->get() as $modul) {
            $data['izin'][$modul->id] = array_values(array_intersect($punya, array_keys(UserResource::pilihanIzin($modul))));
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->pisahkanAkses($data);
    }

    protected function afterSave(): void
    {
        $this->simpanAkses($this->akun());
    }

    protected function getRedirectUrl(): string
    {
        return UserResource::getUrl();
    }

    private function akun(): User
    {
        /** @var User $akun */
        $akun = $this->getRecord();

        return $akun;
    }
}
