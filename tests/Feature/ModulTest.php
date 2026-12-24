<?php

use App\Enums\IzinModul;
use App\Enums\Peran;
use App\Models\Module;

beforeEach(function () {
    $this->sml = Module::query()->updateOrCreate(['slug' => 'sml'], ['name' => 'Modul Satu']);
    $this->training = Module::query()->create(['slug' => 'training', 'name' => 'Modul Dua']);
});

it('hanya membuka dashboard modul yang diizinkan, juga lewat alamat langsung', function (Peran $peran) {
    $akun = akun($peran)->givePermissionTo(IzinModul::LihatDashboard->untuk($this->sml));
    $this->actingAs($akun)->get('/hasil')->assertOk()->assertSee('Modul Satu')->assertDontSee('Modul Dua');
    $this->get('/hasil/sml')->assertOk();
    $this->get('/hasil/training')->assertNotFound()->assertDontSee('Modul Dua');
})->with([[Peran::Viewer], [Peran::Assessor], [Peran::SiteAdmin]]);

it('tidak menganggap izin lain sebagai izin melihat dashboard', function () {
    $akun = akun(Peran::Viewer)->givePermissionTo(IzinModul::EksporData->untuk($this->sml));
    $this->actingAs($akun)->get('/hasil/sml')->assertNotFound();
});

it('membuka semua modul untuk admin pusat, kecuali yang nonaktif', function () {
    $this->training->update(['is_active' => false]);
    $this->actingAs(akun(Peran::SuperAdmin))->get('/hasil/sml')->assertOk();
    $this->get('/hasil/training')->assertNotFound();
});
