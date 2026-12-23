<?php

use App\Enums\Peran;
use App\Models\User;

it('hanya menampilkan login kepada pengunjung', function (string $alamat) {
    $this->get($alamat)->assertRedirect(route('login'));
})->with(['/', '/admin', '/admin/karyawan', '/admin/pengaturan', '/hasil', '/hasil/sml', '/kerja']);

it('tidak menyebut kuesioner atau modul di halaman login', function () {
    $this->artisan('contoh:pasang')->assertSuccessful();
    $this->get('/masuk')->assertOk()->assertSee('Kata sandi')->assertDontSee('Safety Maturity Level')->assertDontSee('Evaluasi training')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('mengarahkan tiap peran ke halamannya', function (Peran $peran, string $tujuan) {
    $akun = akun($peran);
    $this->post('/masuk', ['email' => $akun->email, 'password' => 'password'])->assertRedirect($tujuan);
    $this->assertAuthenticatedAs($akun);
    $this->get($tujuan)->assertOk();
    $this->get('/masuk')->assertRedirect(route('beranda'));
})->with([[Peran::SuperAdmin, '/admin'], [Peran::SiteAdmin, '/admin'], [Peran::Assessor, '/kerja'], [Peran::Viewer, '/hasil']]);

it('menolak kata sandi salah dan akun nonaktif', function () {
    $akun = akun(Peran::Viewer);
    $this->post('/masuk', ['email' => $akun->email, 'password' => 'salah'])->assertSessionHasErrors('email');
    $akun->update(['is_active' => false]);
    $this->post('/masuk', ['email' => $akun->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('membatasi percobaan login', function () {
    $akun = akun(Peran::Viewer);
    foreach (range(1, 5) as $i) {
        $this->post('/masuk', ['email' => $akun->email, 'password' => 'salah']);
    }
    $this->post('/masuk', ['email' => $akun->email, 'password' => 'password'])->assertSessionHasErrors(['email']);
    $this->assertGuest();
    $this->travel(61)->seconds();
    $this->post('/masuk', ['email' => $akun->email, 'password' => 'password'])->assertRedirect('/hasil');
});

it('mengeluarkan akun yang dinonaktifkan saat sedang login', function (string $alamat) {
    $akun = akun(Peran::SuperAdmin);
    $this->actingAs($akun)->get($alamat)->assertOk();
    User::query()->whereKey($akun->id)->update(['is_active' => false]);
    $this->actingAs($akun->fresh())->get($alamat)->assertRedirect(route('login'));
    $this->assertGuest();
})->with(['/admin', '/hasil']);

it('menolak assessor dan pembaca di panel admin', function (Peran $peran) {
    $this->actingAs(akun($peran))->get('/admin')->assertForbidden();
})->with([[Peran::Assessor], [Peran::Viewer]]);

it('tidak mengirim assessor ke halaman admin setelah login', function () {
    $akun = akun(Peran::Assessor);
    $this->get('/admin');
    $this->post('/masuk', ['email' => $akun->email, 'password' => 'password'])->assertRedirect('/kerja');
});

it('menolak pembaca dashboard di halaman penilaian', function () {
    $this->actingAs(akun(Peran::Viewer))->get('/kerja')->assertForbidden();
});

it('bisa keluar', function () {
    $this->actingAs(akun(Peran::Viewer))->post('/keluar')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('tidak memasang data contoh di produksi', function () {
    app()->detectEnvironment(fn () => 'production');
    $this->artisan('contoh:pasang')->assertFailed();
    expect(User::query()->count())->toBe(0);
});
