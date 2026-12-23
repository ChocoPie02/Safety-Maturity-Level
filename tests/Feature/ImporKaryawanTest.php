<?php

use App\Enums\Peran;
use App\Filament\Resources\EmployeeResource\Pages\KelolaEmployee;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Site;
use App\Services\ImporKaryawan;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

use function Pest\Livewire\livewire;

/** @param list<list<mixed>> $baris */
function berkasExcel(array $baris, array $kepala = ['ID', 'Nama', 'Jabatan', 'Departemen', 'Site']): string
{
    $berkas = tempnam(sys_get_temp_dir(), 'uji');
    $w = new Writer;
    $w->openToFile($berkas);
    foreach ([$kepala, ...$baris] as $b) {
        $w->addRow(Row::fromValues($b));
    }
    $w->close();

    return $berkas;
}

beforeEach(function () {
    [$this->a, $this->b] = [Site::query()->create(['name' => 'Site A']), Site::query()->create(['name' => 'Site B'])];
    Department::query()->create(['name' => 'Plant']);
    Position::query()->create(['name' => 'Operator']);
    $this->pusat = akun(Peran::SuperAdmin);
    $this->adminA = akun(Peran::SiteAdmin, $this->a);
});

it('menambah dan memperbarui karyawan dari Excel', function () {
    $impor = new ImporKaryawan($this->pusat);
    expect($impor->jalankan(berkasExcel([[1001, ' budi  contoh ', 'operator', 'PLANT', 'site a'], ['', '', '', '', ''], ['A-2', 'Sari', 'Operator', 'Plant', 'Site B']]), 'xlsx'))->toBeTrue()
        ->and([$impor->baru, $impor->diperbarui])->toBe([2, 0]);
    $this->assertDatabaseHas('employees', ['employee_no' => '1001', 'name' => 'budi contoh', 'site_id' => $this->a->id]);

    $lagi = new ImporKaryawan($this->pusat);
    expect($lagi->jalankan(berkasExcel([['Site B', 'Budi', 'Operator', 'Plant', 1001]], ['Site', 'Nama', 'Jabatan', 'Departemen', 'ID']), 'xlsx'))->toBeTrue()
        ->and([$lagi->baru, $lagi->diperbarui])->toBe([0, 1]);
    expect(Employee::query()->where('employee_no', '1001')->value('site_id'))->toBe($this->b->id);
});

it('membaca CSV', function () {
    $berkas = tempnam(sys_get_temp_dir(), 'uji');
    file_put_contents($berkas, "ID,Nama,Jabatan,Departemen,Site\n0007,Budi,Operator,Plant,Site A\n");
    expect((new ImporKaryawan($this->pusat))->jalankan($berkas, 'csv'))->toBeTrue();
    $this->assertDatabaseHas('employees', ['employee_no' => '0007']);
});

it('tidak menyimpan apa pun jika ada baris yang salah', function (array $salah, string $pesan) {
    $impor = new ImporKaryawan($this->pusat);
    expect($impor->jalankan(berkasExcel([['1', 'Benar', 'Operator', 'Plant', 'Site A'], $salah]), 'xlsx'))->toBeFalse()
        ->and(implode(' ', $impor->galat))->toContain($pesan)->and(Employee::query()->count())->toBe(0);
})->with([
    [['', 'X', 'Operator', 'Plant', 'Site A'], 'Baris 3: Id kosong'],
    [['1', 'X', 'Operator', 'Plant', 'Site A'], 'sudah ada di baris 2'],
    [['2', 'X', 'Pilot', 'Plant', 'Site A'], 'jabatan "Pilot"'],
    [['2', 'X', 'Operator', 'Plant', 'Site Z'], 'site "Site Z"'],
]);

it('menambahkan jabatan baru hanya jika diminta, dan batal jika ada galat', function () {
    expect((new ImporKaryawan($this->pusat, true))->jalankan(berkasExcel([['1', 'X', 'Pilot', 'Udara', 'Site A'], ['2', 'Y', 'Pilot', 'Udara', 'Site Z']]), 'xlsx'))->toBeFalse()
        ->and(Position::query()->count())->toBe(1);
    expect((new ImporKaryawan($this->pusat, true))->jalankan(berkasExcel([['1', 'X', 'Pilot', 'Udara', 'Site A'], ['2', 'Y', 'pilot', 'Udara', 'Site B']]), 'xlsx'))->toBeTrue()
        ->and(Position::query()->count())->toBe(2);
});

it('menolak berkas rusak dan kolom yang kurang', function () {
    $rusak = tempnam(sys_get_temp_dir(), 'uji');
    file_put_contents($rusak, 'bukan excel');
    $satu = new ImporKaryawan($this->pusat);
    expect($satu->jalankan($rusak, 'xlsx'))->toBeFalse()->and($satu->galat[0])->toContain('tidak bisa dibaca');
    $dua = new ImporKaryawan($this->pusat);
    expect($dua->jalankan(berkasExcel([['1', 'X']], ['ID', 'Nama']), 'xlsx'))->toBeFalse()->and($dua->galat[0])->toContain('Jabatan, Departemen, Site');
});

it('membatasi admin site pada site-nya', function () {
    (new ImporKaryawan($this->pusat))->jalankan(berkasExcel([['5', 'Milik B', 'Operator', 'Plant', 'Site B']]), 'xlsx');
    expect((new ImporKaryawan($this->adminA))->jalankan(berkasExcel([['6', 'X', 'Operator', 'Plant', 'Site B']]), 'xlsx'))->toBeFalse()
        ->and((new ImporKaryawan($this->adminA))->jalankan(berkasExcel([['5', 'Rebut', 'Operator', 'Plant', 'Site A']]), 'xlsx'))->toBeFalse()
        ->and((new ImporKaryawan($this->adminA, true))->jalankan(berkasExcel([['7', 'X', 'Baru', 'Plant', 'Site A']]), 'xlsx'))->toBeFalse()
        ->and((new ImporKaryawan($this->adminA))->jalankan(berkasExcel([['7', 'X', 'Operator', 'Plant', 'Site A']]), 'xlsx'))->toBeTrue();
    expect(Employee::query()->where('employee_no', '5')->value('name'))->toBe('Milik B');
});

it('mengunggah lewat layar admin', function () {
    $this->actingAs($this->pusat);
    $berkas = UploadedFile::fake()->createWithContent('k.xlsx', file_get_contents(berkasExcel([['1', 'Budi', 'Operator', 'Plant', 'Site A']])));
    livewire(KelolaEmployee::class)->callAction('impor', ['berkas' => $berkas])->assertHasNoFormErrors()->assertNotified('1 karyawan ditambahkan, 0 diperbarui');
    expect(Employee::query()->count())->toBe(1);
});
