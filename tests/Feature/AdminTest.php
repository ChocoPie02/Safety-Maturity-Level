<?php

use App\Enums\IzinModul;
use App\Enums\Peran;
use App\Filament\Pages\PengaturanUmum;
use App\Filament\Resources\DepartmentResource\Pages\KelolaDepartment;
use App\Filament\Resources\EmployeeResource\Pages\KelolaEmployee;
use App\Filament\Resources\ModuleResource\Pages\KelolaModule;
use App\Filament\Resources\SiteResource\Pages\KelolaSite;
use App\Filament\Resources\UserResource\Pages\BuatUser;
use App\Filament\Resources\UserResource\Pages\DaftarUser;
use App\Filament\Resources\UserResource\Pages\UbahUser;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Module;
use App\Models\Position;
use App\Models\Site;
use App\Models\User;
use App\Support\Pengaturan;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;

use function Pest\Livewire\livewire;

beforeEach(function () {
    [$this->a, $this->b] = [Site::query()->create(['name' => 'Site A']), Site::query()->create(['name' => 'Site B'])];
    $this->dep = Department::query()->create(['name' => 'Plant']);
    $this->jab = Position::query()->create(['name' => 'Operator']);
    $buat = fn (string $no, Site $s) => Employee::query()->create(['employee_no' => $no, 'name' => "Orang $no", 'position_id' => $this->jab->id, 'department_id' => $this->dep->id, 'site_id' => $s->id]);
    [$this->karyawanA, $this->karyawanB] = [$buat('1', $this->a), $buat('2', $this->b)];
    $this->pusat = akun(Peran::SuperAdmin);
    $this->adminA = akun(Peran::SiteAdmin, $this->a);
});

it('membuka semua halaman admin pusat', function (string $alamat) {
    $this->actingAs($this->pusat)->get("/admin/$alamat")->assertOk();
})->with(['', 'site', 'departemen', 'jabatan', 'karyawan', 'pengguna', 'pengguna/buat', 'modul', 'pengaturan']);

it('menutup modul dan pengaturan untuk admin site', function (string $alamat) {
    $this->actingAs($this->adminA)->get("/admin/$alamat")->assertForbidden();
})->with(['modul', 'pengaturan']);

it('menambah dan mengubah nama departemen', function () {
    $this->actingAs($this->pusat);
    livewire(KelolaDepartment::class)->callAction(CreateAction::class, ['name' => 'Logistik', 'sites' => [$this->a->id]])->assertHasNoFormErrors();
    expect(Department::query()->where('name', 'Logistik')->first()->sites->modelKeys())->toBe([$this->a->id]);
    livewire(KelolaDepartment::class)->callAction(CreateAction::class, ['name' => 'Plant'])->assertHasFormErrors(['name' => 'unique']);
    livewire(KelolaDepartment::class)->callAction(TestAction::make(EditAction::class)->table($this->dep), ['name' => 'Bengkel'])->assertHasNoFormErrors();
    expect($this->dep->fresh()->name)->toBe('Bengkel');
});

it('tidak menghapus data master yang sudah dipakai', function () {
    $this->actingAs($this->pusat);
    $kosong = Site::query()->create(['name' => 'Site C']);
    livewire(KelolaSite::class)
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($this->a))
        ->callAction(TestAction::make(DeleteAction::class)->table($kosong));
    expect(Site::query()->pluck('name')->all())->toBe(['Site A', 'Site B']);
});

it('hanya memperlihatkan site sendiri kepada admin site', function () {
    $lain = akun(Peran::Viewer, $this->b);
    $this->actingAs($this->adminA);
    livewire(KelolaEmployee::class)->assertCanSeeTableRecords([$this->karyawanA])->assertCanNotSeeTableRecords([$this->karyawanB]);
    livewire(DaftarUser::class)->assertCanSeeTableRecords([$this->adminA])->assertCanNotSeeTableRecords([$lain, $this->pusat]);
    livewire(KelolaSite::class)->assertCanNotSeeTableRecords([$this->b])->assertActionHidden(CreateAction::class);
    $this->get("/admin/pengguna/{$lain->id}/ubah")->assertNotFound();
    $this->get("/admin/pengguna/{$this->pusat->id}/ubah")->assertNotFound();
});

it('memasukkan karyawan baru ke site admin yang membuatnya', function () {
    $this->actingAs($this->adminA);
    livewire(KelolaEmployee::class)->callAction(CreateAction::class, ['employee_no' => '9', 'name' => 'Baru', 'position_id' => $this->jab->id, 'department_id' => $this->dep->id, 'site_id' => $this->b->id])->assertHasNoFormErrors();
    expect(Employee::query()->where('employee_no', '9')->value('site_id'))->toBe($this->a->id);
});

it('membuat akun dengan peran dan izin modul', function () {
    $modul = Module::query()->create(['slug' => 'sml', 'name' => 'SML']);
    $this->actingAs($this->pusat);
    $isi = ['name' => 'Tamu', 'email' => 'tamu@contoh.test', 'password' => 'rahasia12345', 'peran' => 'viewer', 'site_id' => $this->b->id];
    livewire(BuatUser::class)->fillForm([...$isi, 'password' => 'pendek'])->call('create')->assertHasFormErrors(['password']);
    livewire(BuatUser::class)->fillForm([...$isi, 'izin' => [$modul->id => [IzinModul::LihatDashboard->untuk($modul)]]])->call('create')->assertHasNoFormErrors();
    $akun = User::query()->where('email', 'tamu@contoh.test')->firstOrFail();
    expect($akun->peran())->toBe(Peran::Viewer)->and($akun->site_id)->toBe($this->b->id)
        ->and($akun->bisaModul($modul, IzinModul::LihatDashboard))->toBeTrue()->and($akun->bisaModul($modul, IzinModul::EksporData))->toBeFalse();
});

it('mewajibkan site untuk admin site', function () {
    $this->actingAs($this->pusat);
    livewire(BuatUser::class)->fillForm(['name' => 'X', 'email' => 'x@contoh.test', 'password' => 'rahasia12345', 'peran' => 'site_admin'])->call('create')->assertHasFormErrors(['site_id' => 'required']);
});

it('mencegah admin site menaikkan peran, memindah site, atau memberi izin yang tidak dimilikinya', function () {
    $modul = Module::query()->create(['slug' => 'sml', 'name' => 'SML']);
    $lihat = IzinModul::LihatDashboard->untuk($modul);
    $ekspor = IzinModul::EksporData->untuk($modul);
    $this->adminA->givePermissionTo($lihat);
    $akun = akun(Peran::Viewer, $this->a)->givePermissionTo($ekspor);
    $this->actingAs($this->adminA);

    livewire(UbahUser::class, ['record' => $akun->id])->fillForm(['peran' => 'super_admin'])->call('save')->assertHasFormErrors(['peran']);
    livewire(UbahUser::class, ['record' => $akun->id])->fillForm(['izin' => [$modul->id => [$ekspor]]])->call('save')->assertHasFormErrors();
    livewire(UbahUser::class, ['record' => $akun->id])->set('data.site_id', $this->b->id)->fillForm(['izin' => [$modul->id => [$lihat]]])->call('save')->assertHasNoFormErrors();

    $akun = User::query()->findOrFail($akun->id);
    expect($akun->site_id)->toBe($this->a->id)->and($akun->peran())->toBe(Peran::Viewer)
        ->and($akun->getDirectPermissions()->pluck('name')->sort()->values()->all())->toBe([$ekspor, $lihat]);
});

it('mencegah admin menonaktifkan atau mengganti peran dirinya sendiri', function () {
    $this->actingAs($this->pusat);
    livewire(UbahUser::class, ['record' => $this->pusat->id])->set('data.is_active', false)->set('data.peran', 'viewer')->call('save')->assertHasNoFormErrors();
    expect($this->pusat->fresh()->is_active)->toBeTrue()->and($this->pusat->fresh()->peran())->toBe(Peran::SuperAdmin);
});

it('membuat modul baru beserta izinnya', function () {
    $this->actingAs($this->pusat);
    livewire(KelolaModule::class)->callAction(CreateAction::class, ['name' => 'Induksi', 'slug' => 'Induksi Baru'])->assertHasFormErrors(['slug']);
    livewire(KelolaModule::class)->callAction(CreateAction::class, ['name' => 'Induksi', 'slug' => 'induksi'])->assertHasNoFormErrors();
    $this->get('/hasil/induksi')->assertOk();
    $this->assertDatabaseHas('permissions', ['name' => 'modul.induksi.ekspor_data']);
});

it('mengganti nama dan warna aplikasi di semua halaman', function () {
    $this->actingAs($this->pusat);
    livewire(PengaturanUmum::class)->fillForm(['nama_aplikasi' => 'Nama Uji', 'warna' => '#ffff00'])->call('simpan')->assertHasFormErrors(['warna']);
    livewire(PengaturanUmum::class)->fillForm(['nama_aplikasi' => 'Nama Uji', 'warna' => '#7c2d12'])->call('simpan')->assertHasNoFormErrors();
    $this->get('/hasil')->assertSee('Nama Uji')->assertSee('#7c2d12');
    $this->get('/admin')->assertSee('Nama Uji');
    expect(Pengaturan::cukupGelap('#0d3f49'))->toBeTrue()->and(Pengaturan::cukupGelap('merah'))->toBeFalse();
});
