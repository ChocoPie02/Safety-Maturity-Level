<?php

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('membuat akun super admin dan mengganti kata sandinya', function () {
    $tanya = ['Kata sandi baru, paling sedikit 12 karakter', 'Ulangi kata sandinya'];
    $this->artisan('akun:pusat', ['email' => 'Pusat@uji.test', 'nama' => 'Pusat'])->expectsQuestion($tanya[0], 'SandiPanjang123')->expectsQuestion($tanya[1], 'SandiPanjang123')->assertSuccessful();
    $u = User::query()->where('email', 'pusat@uji.test')->sole();
    expect($u->adminPusat())->toBeTrue()->and(Hash::check('SandiPanjang123', $u->password))->toBeTrue();
    $this->artisan('akun:pusat', ['email' => 'pusat@uji.test', 'nama' => 'Pusat'])->expectsQuestion($tanya[0], 'SandiPanjang456')->expectsQuestion($tanya[1], 'beda')->assertFailed();
    $this->artisan('akun:pusat', ['email' => 'pusat@uji.test', 'nama' => 'Pusat'])->expectsQuestion($tanya[0], 'pendek')->expectsQuestion($tanya[1], 'pendek')->assertFailed();
    expect(Hash::check('SandiPanjang123', $u->fresh()->password))->toBeTrue();
});

it('tidak menaikkan akun biasa menjadi super admin', function () {
    $u = akun(Peran::Viewer);
    $this->artisan('akun:pusat', ['email' => $u->email, 'nama' => 'X'])->expectsQuestion('Kata sandi baru, paling sedikit 12 karakter', 'SandiPanjang123')->expectsQuestion('Ulangi kata sandinya', 'SandiPanjang123')->assertFailed();
    expect($u->fresh()->adminPusat())->toBeFalse();
});

it('menandai pengaturan yang belum aman untuk server', function () {
    config(['app.debug' => true]);
    $this->artisan('aplikasi:periksa')->expectsOutputToContain('APP_DEBUG mati: masih menyala')->assertFailed();
});
