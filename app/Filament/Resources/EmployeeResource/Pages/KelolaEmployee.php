<?php

namespace App\Filament\Resources\EmployeeResource\Pages;

use App\Filament\Resources\EmployeeResource;
use App\Services\ImporKaryawan;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KelolaEmployee extends ManageRecords
{
    protected static string $resource = EmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('contoh')->label('Unduh contoh berkas')->color('gray')->action(fn () => $this->unduhContoh()),
            Action::make('impor')->label('Unggah dari Excel')->color('gray')
                ->authorize('create', EmployeeResource::getModel())
                ->modalDescription('Baris pertama berisi: ID, Nama, Jabatan, Departemen, Site. ID yang sudah ada akan diperbarui. Jika ada baris yang salah, tidak ada yang disimpan.')
                ->modalSubmitActionLabel('Unggah')
                ->schema([
                    FileUpload::make('berkas')->label('Berkas .xlsx atau .csv')->required()->storeFiles(false)->maxSize(5120)
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'text/plain', 'application/csv']),
                    Toggle::make('buat')->label('Tambahkan jabatan dan departemen yang belum ada')
                        ->helperText('Periksa ejaannya dahulu, supaya tidak muncul nama ganda.')
                        ->visible(fn () => auth()->user()->adminPusat()),
                ])
                ->action(function (array $data, Action $action): void {
                    /** @var TemporaryUploadedFile $berkas */
                    $berkas = $data['berkas'];
                    $impor = new ImporKaryawan(auth()->user(), (bool) ($data['buat'] ?? false));

                    try {
                        $berhasil = $impor->jalankan($berkas->getRealPath(), Str::lower($berkas->getClientOriginalExtension()));
                    } finally {
                        $berkas->delete(); // berisi data pribadi, jadi tidak disimpan
                    }

                    if (! $berhasil) {
                        $sisa = count($impor->galat) - 10;
                        Notification::make()->danger()->persistent()->title('Tidak ada yang disimpan')
                            ->body(implode('<br>', array_map(e(...), array_slice($impor->galat, 0, 10))).($sisa > 0 ? "<br>Dan $sisa baris lain." : ''))->send();
                        $action->halt();
                    }
                    Notification::make()->success()->title("{$impor->baru} karyawan ditambahkan, {$impor->diperbarui} diperbarui")->send();
                }),
            CreateAction::make()->mutateDataUsing(fn (array $data): array => auth()->user()->adminPusat() ? $data : [...$data, 'site_id' => auth()->user()->site_id]),
        ];
    }

    private function unduhContoh(): BinaryFileResponse
    {
        $berkas = (string) tempnam(sys_get_temp_dir(), 'contoh');
        $penulis = new Writer;
        $penulis->openToFile($berkas);
        $penulis->addRow(Row::fromValues(['ID', 'Nama', 'Jabatan', 'Departemen', 'Site']));
        $penulis->addRow(Row::fromValues(['1001', 'Budi Contoh', 'Operator', 'Produksi', auth()->user()->site->name ?? 'Site Contoh A']));
        $penulis->close();

        return response()->download($berkas, 'contoh-karyawan.xlsx')->deleteFileAfterSend();
    }
}
