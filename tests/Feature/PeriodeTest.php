<?php

use App\Enums\CaraSampel;
use App\Enums\IzinModul;
use App\Enums\KeadaanLink;
use App\Enums\Peran;
use App\Enums\StatusPeriode;
use App\Exceptions\PeriodeDitolak;
use App\Filament\Resources\PeriodeResource\Pages\BuatPeriode;
use App\Filament\Resources\PeriodeResource\Pages\DaftarPeriode;
use App\Filament\Resources\PeriodeResource\Pages\RingkasanPeriode;
use App\Filament\Resources\PeriodeResource\Pages\SampelPeriode;
use App\Livewire\Builder\Sampling;
use App\Models\AssessmentPeriod;
use App\Models\Module;
use App\Models\Site;
use App\Models\SiteTrigger;
use App\Penilaian\AlurPeriode;
use App\Penilaian\JadwalUlang;
use App\Penilaian\Pemenuhan;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

beforeEach(function () {
    [$this->a, $this->b] = [Site::query()->create(['name' => 'Site A']), Site::query()->create(['name' => 'Site B'])];
    karyawan($this->a, 'Operator', 20, 'O');
    karyawan($this->a, 'Foreman', 4, 'F');
    $this->pusat = akun(Peran::SuperAdmin);
    $sml = Module::query()->where('slug', 'sml')->firstOrFail();
    $this->adminA = akun(Peran::SiteAdmin, $this->a);
    $this->adminA->givePermissionTo(IzinModul::KelolaKuesioner->untuk($sml));
});

it('membuat periode lewat langkah-langkahnya dan langsung menghitung sampel', function () {
    $k = kuesionerSml();
    actingAs($this->pusat);
    livewire(BuatPeriode::class)->fillForm([
        'site_id' => $this->a->id, 'nama' => 'SML 2026', 'mulai' => '2026-12-01', 'selesai' => '2026-12-31', 'form_id' => $k->id, 'jenis' => 'penuh',
        'tim' => [['nama' => 'Auditor', 'peran' => 'auditor', 'no_registrasi' => 'R-9'], ['nama' => 'Wakil', 'peran' => 'perwakilan_pekerja']],
    ])->call('create')->assertHasNoFormErrors();

    $p = AssessmentPeriod::query()->firstOrFail();
    expect($p->indikator)->toHaveCount(4)->and($p->butir()->count())->toBe(305)->and($p->tim)->toHaveCount(2)->and($p->status)->toBe(StatusPeriode::Draf)
        ->and($p->sampel->pluck('nama')->all())->toBe(['Pekerja', 'Pengawas', 'Management'])
        ->and($p->sampel[0]->jabatan->pluck('karyawan', 'nama')->all())->toBe(['Operator' => 20, 'Mekanik' => 0])
        ->and($p->sampel[0]->jabatan[0]->target)->toBe(20)->and($p->sampel[1]->jabatan[0]->target)->toBe(4);
});

it('menolak periode tanpa auditor teregistrasi atau perwakilan pekerja', function () {
    $p = periodeSml($this->a, buka: false);
    $p->tim()->where('peran', 'auditor')->delete();
    expect(fn () => AlurPeriode::buka($p))->toThrow(PeriodeDitolak::class, 'auditor');
    $p->tim()->create(['nama' => 'Ketua', 'peran' => 'ketua', 'no_registrasi' => 'R-1']);
    $p->tim()->where('peran', 'perwakilan_pekerja')->delete();
    expect(fn () => AlurPeriode::buka($p))->toThrow(PeriodeDitolak::class, 'perwakilan pekerja');
    $p->tim()->create(['nama' => 'Wakil', 'peran' => 'perwakilan_pekerja']);
    AlurPeriode::buka($p);
    expect($p->status)->toBe(StatusPeriode::Dibuka)->and($p->links)->toHaveCount(1);
});

it('menolak periode yang belum punya karyawan', function () {
    $p = periodeSml($this->b, buka: false);
    AlurPeriode::buka($p);
})->throws(PeriodeDitolak::class, 'Target sampel');

it('menjalankan alur status dan mencatat alasannya', function () {
    $p = periodeSml($this->a);
    $link = $p->links()->firstOrFail();
    expect($link->keadaan())->toBe(KeadaanLink::Terbuka);

    AlurPeriode::tutup($p);
    expect($link->fresh()->keadaan())->toBe(KeadaanLink::Ditutup)->and($p->catatan()->first()->rincian)->toContain('Operator 0 dari 20');
    expect(fn () => AlurPeriode::bukaLagi($p, ' '))->toThrow(PeriodeDitolak::class);
    AlurPeriode::bukaLagi($p, 'Ada wawancara yang tertinggal');
    expect($p->status)->toBe(StatusPeriode::Dibuka)->and($p->catatan()->first()->alasan)->toBe('Ada wawancara yang tertinggal');
    expect(fn () => AlurPeriode::buka($p))->toThrow(PeriodeDitolak::class, 'sudah berubah');
});

it('hanya mengizinkan admin pusat membuka lagi periode', function () {
    $p = periodeSml($this->a);
    AlurPeriode::tutup($p);
    actingAs($this->adminA);
    livewire(RingkasanPeriode::class, ['record' => $p->id])->assertActionHidden('bukaLagi');
    actingAs($this->pusat);
    livewire(RingkasanPeriode::class, ['record' => $p->id])->callAction('bukaLagi', ['alasan' => 'Perlu dilengkapi'])->assertHasNoActionErrors();
    expect($p->fresh()->status)->toBe(StatusPeriode::Dibuka);
});

it('membatasi admin site ke sitenya sendiri', function () {
    $p = periodeSml($this->a);
    karyawan($this->b, 'Operator', 3, 'B');
    $lain = periodeSml($this->b);
    actingAs($this->adminA);
    livewire(DaftarPeriode::class)->assertCanSeeTableRecords([$p])->assertCanNotSeeTableRecords([$lain]);
    $this->get("/admin/periode/{$lain->id}")->assertNotFound();
    livewire(BuatPeriode::class)->fillForm(['site_id' => $this->b->id, 'nama' => 'X', 'form_id' => $p->form_id, 'jenis' => 'penuh', 'tim' => []])->call('create')->assertHasFormErrors(['site_id']);

    actingAs(akun(Peran::SiteAdmin, $this->a))->get('/admin/periode')->assertForbidden();
});

it('meminta alasan saat target diubah setelah periode dibuka', function () {
    $p = periodeSml($this->a);
    actingAs($this->adminA);
    $layar = livewire(SampelPeriode::class, ['record' => $p->id])->call('mulaiUbah')->set('isian.pekerja.karyawan.operator', '10')->call('simpan');
    expect($p->sampel()->firstOrFail()->jabatan()->firstOrFail()->karyawan)->toBe(20);
    $layar->set('alasan', 'Sepuluh operator pindah site')->call('simpan');
    expect($p->sampel()->firstOrFail()->jabatan()->firstOrFail()->karyawan)->toBe(10)->and($p->catatan()->first()->alasan)->toBe('Sepuluh operator pindah site');
});

it('menghitung ulang target saat cara diganti', function () {
    $p = periodeSml($this->a, buka: false);
    actingAs($this->pusat);
    livewire(SampelPeriode::class, ['record' => $p->id])->set('isian.pekerja.cara', 'persen')->assertSet('isian.pekerja.nilai', '50')->set('isian.pekerja.nilai', '25,5')
        ->call('simpan')->set('isian.pengawas.nilai', '90')->call('simpan');
    $g = $p->sampel()->with('jabatan')->get();
    expect($g[0]->cara)->toBe(CaraSampel::Persen)->and($g[0]->nilai)->toBe(25.5)->and($g[0]->jabatan[0]->target)->toBe(6)->and($g[1]->nilai)->toBe(5.0);
});

it('menyimpan aturan sampling di Builder dan memakainya untuk periode baru', function () {
    $k = kuesionerSml();
    actingAs($this->pusat);
    livewire(Sampling::class, ['kuesioner' => $k])->fillForm(['kelompok' => [
        ['kelompok' => 'pekerja', 'cara' => 'tetap', 'nilai' => 7], ['kelompok' => 'pengawas', 'cara' => 'semua'], ['kelompok' => 'management', 'cara' => 'tanpa'],
    ]])->call('simpan')->assertHasNoFormErrors();
    $p = periodeSml($this->a, buka: false);
    expect($p->sampel[0]->jabatan[0]->target)->toBe(7)->and($p->sampel[1]->jabatan[0]->target)->toBe(4)->and($p->sampel[2]->jabatan[0]->target)->toBeNull();
});

it('hanya menerima penilaian sebagian jika sudah ada penilaian penuh yang terbit', function () {
    $isi = ['site_id' => $this->a->id, 'nama' => 'Sebagian', 'form_id' => kuesionerSml()->id, 'jenis' => 'sebagian', 'tim' => []];
    actingAs($this->pusat);
    livewire(BuatPeriode::class)->fillForm($isi)->call('create')->assertHasFormErrors(['jenis']);

    $penuh = periodeSml($this->a);
    $penuh->update(['status' => StatusPeriode::Terbit]);
    $satu = $penuh->indikator[0]->id;
    livewire(BuatPeriode::class)->fillForm([...$isi, 'indikator' => [$satu]])->call('create')->assertHasNoFormErrors();
    $p = AssessmentPeriod::query()->latest('id')->firstOrFail();
    expect($p->dasar_id)->toBe($penuh->id)->and($p->kodeIndikator())->toBe(['1'])->and($p->butir()->distinct()->count('measurement_item_id'))->toBe(29);
});

it('mengingatkan site yang hampir tiga tahun atau punya pemicu baru', function () {
    expect(JadwalUlang::untuk($this->pusat))->toBe([]);
    $p = periodeSml($this->a);
    $p->update(['status' => StatusPeriode::Terbit, 'mulai' => today()->subMonths(36), 'selesai' => today()->subMonths(35)]);
    SiteTrigger::query()->create(['site_id' => $this->b->id, 'jenis' => 'fatal', 'tanggal' => today()]);
    expect(array_column(JadwalUlang::untuk($this->pusat), 'site'))->toBe(['Site A', 'Site B'])->and(array_column(JadwalUlang::untuk($this->adminA), 'site'))->toBe(['Site A']);
    actingAs($this->pusat)->get('/admin')->assertOk()->assertSee('Perlu dinilai lagi')->assertSee('Kecelakaan berakibat mati');
    periodeSml($this->a, buka: false);
    expect(Pemenuhan::semuaTerpenuhi(Pemenuhan::periode($p)))->toBeFalse();
});
