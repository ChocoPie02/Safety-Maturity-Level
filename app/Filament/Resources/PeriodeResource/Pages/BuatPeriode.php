<?php

namespace App\Filament\Resources\PeriodeResource\Pages;

use App\Enums\JenisPeriode;
use App\Filament\Resources\PeriodeResource;
use App\Models\AssessmentPeriod;
use App\Models\Indicator;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\HasWizard;
use Filament\Schemas\Components\Wizard\Step;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Langkah 1 sampai 3. Setelah disimpan, admin langsung masuk ke halaman sampel. */
class BuatPeriode extends CreateRecord
{
    use HasWizard;

    protected static string $resource = PeriodeResource::class;

    protected static ?string $title = 'Buat periode penilaian';

    protected static bool $canCreateAnother = false;

    /** @return list<Step> */
    public function getSteps(): array
    {
        return [
            Step::make('Data umum')->schema(PeriodeResource::isianUmum()),
            Step::make('Cakupan')->schema(PeriodeResource::isianCakupan()),
            Step::make('Tim')->schema(PeriodeResource::isianTim()),
        ];
    }

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): AssessmentPeriod {
            $sebagian = $data['jenis'] === JenisPeriode::Sebagian;
            $p = AssessmentPeriod::query()->create([
                ...array_intersect_key($data, array_flip(['site_id', 'form_id', 'nama', 'mulai', 'selesai', 'jenis'])),
                'dasar_id' => $sebagian ? AssessmentPeriod::penuhTerakhir((int) $data['site_id'])?->id : null, 'user_id' => auth()->id(),
            ]);
            $p->indikator()->sync($sebagian ? $data['indikator'] : Indicator::query()->pluck('id'));
            $p->tim()->createMany($data['tim'] ?? []);
            $p->siapkanSampel();
            $p->catat('Periode dibuat');

            return $p;
        });
    }

    protected function getRedirectUrl(): string
    {
        return PeriodeResource::getUrl('sampel', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()->success()->title('Periode dibuat')->body('Periksa jumlah karyawan dan target sampelnya.');
    }
}
