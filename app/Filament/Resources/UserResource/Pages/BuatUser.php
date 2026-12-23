<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;

class BuatUser extends CreateRecord
{
    use MenyimpanAkses;

    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->pisahkanAkses($data);
    }

    protected function afterCreate(): void
    {
        /** @var User $akun */
        $akun = $this->getRecord();
        $this->simpanAkses($akun);
    }

    protected function getRedirectUrl(): string
    {
        return UserResource::getUrl();
    }
}
