<?php

namespace App\Filament\Resources\KuesionerResource\Pages;

use App\Enums\IzinModul;
use App\Filament\Resources\KuesionerResource;
use App\Models\Kuesioner;
use App\Models\Module;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class DaftarKuesioner extends ListRecords
{
    protected static string $resource = KuesionerResource::class;

    protected ?string $subheading = 'Tiap kuesioner punya Builder, link, dan jawaban sendiri.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false)
                ->using(function (array $data): Kuesioner {
                    abort_unless(KuesionerResource::pengguna()->bisaModul(Module::query()->findOrFail($data['module_id']), IzinModul::KelolaKuesioner), 403);

                    return Kuesioner::buat([...$data, 'site_id' => KuesionerResource::siteBaru()]);
                })
                ->successRedirectUrl(fn (Kuesioner $record) => KuesionerResource::getUrl('builder', ['record' => $record])),
        ];
    }
}
