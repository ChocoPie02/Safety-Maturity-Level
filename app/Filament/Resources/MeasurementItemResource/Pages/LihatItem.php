<?php

namespace App\Filament\Resources\MeasurementItemResource\Pages;

use App\Filament\Resources\MeasurementItemResource;
use App\Models\ItemMethod;
use App\Models\MasterChange;
use App\Models\MeasurementItem;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;

class LihatItem extends ViewRecord
{
    protected static string $resource = MeasurementItemResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([View::make('filament.standar.item')]);
    }

    public function item(): MeasurementItem
    {
        $i = $this->getRecord();
        assert($i instanceof MeasurementItem);

        return $i->loadMissing(['parameter.indicator', 'methods']);
    }

    public function getTitle(): string
    {
        return $this->item()->code.' '.$this->item()->name;
    }

    /** @return Collection<int, MasterChange> perubahan item dan pertanyaannya, yang terbaru dahulu */
    public function riwayat(): Collection
    {
        return MasterChange::query()->with('user')->latest('id')
            ->where(fn ($q) => $q->where(['data_type' => $this->item()->getMorphClass(), 'data_id' => $this->item()->id])
                ->orWhere(fn ($q) => $q->where('data_type', (new ItemMethod)->getMorphClass())->whereIn('data_id', $this->item()->methods->modelKeys())))
            ->get();
    }

    protected function getHeaderActions(): array
    {
        return [EditAction::make()->slideOver()->after(fn () => $this->item()->unsetRelation('methods'))];
    }

    public function pakaiUsulanAction(): Action
    {
        return Action::make('pakaiUsulan')->label('Pakai usulan')->authorize('update')
            ->action(function (array $arguments): void {
                $b = $this->butir($arguments);
                $b->update(['pertanyaan' => $b->usulan ?? $b->pertanyaan]);
            });
    }

    public function biarkanAction(): Action
    {
        return Action::make('biarkan')->label('Pertahankan yang sekarang')->color('gray')->authorize('update')
            ->action(fn (array $arguments) => $this->butir($arguments)->update(['perlu_ditinjau' => null, 'usulan' => null]));
    }

    public function sudahDitinjauAction(): Action
    {
        return Action::make('sudahDitinjau')->label('Sudah ditinjau')->color('gray')->authorize('update')
            ->action(fn () => $this->item()->update(['perlu_ditinjau' => null]));
    }

    /** @param array<string, mixed> $arguments */
    private function butir(array $arguments): ItemMethod
    {
        return $this->item()->methods->findOrFail($arguments['butir'] ?? null);
    }
}
