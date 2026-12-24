<?php

use App\Enums\IzinModul;
use App\Enums\Metode;
use App\Enums\Peran;
use App\Enums\StatusPeriode;
use App\Exceptions\PeriodeDitolak;
use App\Models\AssessmentPeriod;
use App\Models\ItemMethod;
use App\Models\Parameter;
use App\Models\PeriodResult;
use App\Models\Site;
use App\Models\User;
use App\Penilaian\AlurPeriode;
use App\Penilaian\Banding;
use App\Penilaian\HasilPeriode;
use App\Penilaian\Program;
use App\Penilaian\Publikasi;
use App\Services\LaporanPdf;
use App\Skor\MaturityLevel;
use App\Skor\ScoreCalculator;
use App\Skor\Standar;
use OpenSpout\Reader\XLSX\Reader;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->site = Site::query()->create(['name' => 'Site A']);
    karyawan($this->site, 'Operator', 6, 'A');
    $this->admin = akun(Peran::SuperAdmin);
    $this->actingAs($this->admin);
});

/** Semua butir assessor diisi. Skor dari $skor(butir), atau 3. */
function terisi(AssessmentPeriod $p, ?Closure $skor = null, ?string $catatan = null): AssessmentPeriod
{
    foreach ($p->butir()->with('item')->where('metode', '!=', Metode::Kuesioner)->get()->groupBy(fn (ItemMethod $b) => "{$b->metode->value}/{$b->kelompok->value}") as $butir) {
        $b = $butir->firstOrFail();
        $s = $p->isian()->create(['metode' => $b->metode, 'kelompok' => $b->kelompok, 'user_id' => auth()->id(), 'tanggal' => today(), 'kunci_bersama' => in_array($b->metode, [Metode::Dokumen, Metode::Analisa], true) ? "{$p->id}-{$b->metode->value}" : null, 'dikirim_pada' => now()]);
        $s->skor()->insert($butir->map(fn (ItemMethod $b) => ['session_id' => $s->id, 'item_method_id' => $b->id, 'skor' => $skor ? $skor($b) : 3, 'na' => false, 'sah' => true, 'versi' => 1, 'catatan' => $catatan, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()])->all());
    }

    return $p;
}

function terbit(AssessmentPeriod $p, ?string $alasan = 'Kuesioner belum ada'): AssessmentPeriod
{
    AlurPeriode::tutup($p);
    Publikasi::terbitkan($p->refresh(), auth()->user(), $alasan);

    return $p->refresh();
}

/** @return array<string, list<list<mixed>>> isi setiap lembar */
function bacaRekap(AssessmentPeriod $p): array
{
    $berkas = test()->get(route('hasil.rekap', $p))->assertOk()->baseResponse->getFile()->getPathname();
    // Rumus di Excel selalu tersimpan sebagai <f>.
    $zip = new ZipArchive;
    $zip->open($berkas);
    for ($n = 1; ($xml = $zip->getFromName("xl/worksheets/sheet$n.xml")) !== false; $n++) {
        expect($xml)->not->toContain('<f>');
    }
    expect($n)->toBe(7);
    $r = new Reader;
    $r->open($berkas);
    $hasil = [];
    foreach ($r->getSheetIterator() as $s) {
        foreach ($s->getRowIterator() as $b) {
            $hasil[$s->getName()][] = $b->toArray();
        }
    }
    $r->close();
    unlink($berkas);

    return $hasil;
}

it('menampilkan angka yang sama dengan mesin skor, di dashboard, Excel, dan PDF', function () {
    $p = terisi(periodeSml($this->site), fn (ItemMethod $b) => $b->id % 5 + 1);
    $mesin = (new ScoreCalculator)->hitung(Standar::susunan(), HasilPeriode::skor($p));
    terbit($p);
    $this->get(route('hasil.periode', $p))->assertOk()->assertSee(angka($mesin['persen']))->assertSee(MaturityLevel::from($mesin['level'])->name);

    $rekap = bacaRekap($p);
    expect(collect($rekap['Ringkasan'])->firstWhere(0, 'Skor (%)')[1])->toEqual($mesin['persen']);
    $lembar = collect($rekap['Parameter'])->skip(1)->mapWithKeys(fn ($b) => [$b[1] => $b[4]]);
    foreach ($mesin['indikator'] as $i) {
        foreach ($i['parameter'] as $x) {
            expect($lembar[$x['kode']])->toEqual($x['persen']);
            $this->get(route('hasil.parameter', [$p, $x['kode']]))->assertOk()->assertSee(angka($x['persen']));
        }
    }
    $pdf = view('laporan.sml', ['p' => $p, 'h' => HasilPeriode::tampil($p), 'banding' => Banding::ringkas($mesin), 'program' => $p->program, 'nama' => 'Uji', 'warna' => '#123456', 'logo' => null])->render();
    expect($pdf)->toContain(angka($mesin['persen']).'%');
    foreach ($mesin['indikator'] as $i) {
        expect($pdf)->toContain(angka($i['persen']));
    }
    $r = $this->get(route('hasil.pdf', $p))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($r->getContent())->toStartWith('%PDF')->and(LaporanPdf::nama($p, 'pdf'))->toBe('sml-site-a-sml-uji.pdf');
});

it('membekukan hasil yang sudah terbit walaupun bobot dan rubrik diubah', function () {
    $p = terbit(terisi(periodeSml($this->site), fn (ItemMethod $b) => $b->id % 5 + 1));
    $lama = $p->hasilBerlaku->persen;
    Parameter::query()->where('code', '1.1')->update(['weight' => 0.9]);
    expect(HasilPeriode::hitung($p->fresh())['persen'])->not->toBe($lama)->and(HasilPeriode::tampil($p->fresh())['persen'])->toBe($lama);
    $this->get(route('hasil.periode', $p))->assertSee(angka($lama));
});

it('hanya terbit sesudah ditutup, dan memerlukan alasan jika belum lengkap', function () {
    $p = terisi(periodeSml($this->site));
    expect(fn () => Publikasi::terbitkan($p, $this->admin, 'x'))->toThrow(PeriodeDitolak::class);
    AlurPeriode::tutup($p);
    expect(fn () => Publikasi::terbitkan($p->refresh(), $this->admin, ' '))->toThrow(PeriodeDitolak::class, 'butir yang kosong')->and(PeriodResult::query()->count())->toBe(0);
    Publikasi::terbitkan($p->refresh(), $this->admin, 'Kuesioner menyusul');
    expect($p->refresh()->status)->toBe(StatusPeriode::Terbit)->and($p->hasilBerlaku->alasan)->toBe('Kuesioner menyusul');
    $this->get(route('hasil.periode', $p))->assertSee('Kuesioner menyusul');
});

it('menolak menerbitkan periode yang belum punya skor', function () {
    $p = periodeSml($this->site);
    AlurPeriode::tutup($p);
    expect(fn () => Publikasi::terbitkan($p->refresh(), $this->admin, 'x'))->toThrow(PeriodeDitolak::class, 'Belum ada skor');
});

it('menyimpan setiap versi saat publikasi dibatalkan', function () {
    $p = terbit(terisi(periodeSml($this->site)));
    expect(fn () => Publikasi::tarik($p, $this->admin, ' '))->toThrow(PeriodeDitolak::class);
    Publikasi::tarik($p, $this->admin, 'Salah bukti');
    expect($p->refresh()->status)->toBe(StatusPeriode::Ditutup)->and($p->hasilBerlaku)->toBeNull();
    Publikasi::terbitkan($p, $this->admin, 'Sudah benar');
    expect($p->hasil()->orderBy('versi')->pluck('versi')->all())->toBe([1, 2])->and($p->hasil()->berlaku()->count())->toBe(1)->and($p->hasil()->firstWhere('versi', 1)->alasan_ditarik)->toBe('Salah bukti');
});

it('hanya super admin yang bisa membatalkan publikasi', function () {
    $p = terbit(terisi(periodeSml($this->site)));
    $kelola = Permission::findOrCreate(IzinModul::KelolaKuesioner->untuk($p->kuesioner->module));
    $admin = akun(Peran::SiteAdmin, $this->site)->givePermissionTo($kelola);
    expect($admin->can('terbitkan', $p))->toBeTrue()->and($admin->can('tarik', $p))->toBeFalse()->and($this->admin->can('tarik', $p))->toBeTrue();
});

it('membatasi hasil menurut peran dan site', function () {
    $p = terisi(periodeSml($this->site));
    $lain = Site::query()->create(['name' => 'Site B']);
    [$pembaca, $luar, $assessor] = [akun(Peran::Viewer, $this->site), akun(Peran::Viewer, $lain), akun(Peran::Assessor, $this->site)];
    collect([$pembaca, $luar, $assessor])->each(fn (User $u) => $u->givePermissionTo(izinSml()));
    $tanpa = akun(Peran::Viewer, $this->site);
    $semua = [route('hasil.periode', $p), route('hasil.parameter', [$p, '1.1']), route('hasil.pdf', $p)];
    foreach ($semua as $a) {
        $this->actingAs($pembaca)->get($a)->assertForbidden();
        $this->actingAs($assessor)->get($a)->assertOk();
    }
    $this->get($semua[0])->assertSee('belum dipublikasikan');
    $this->actingAs($this->admin);
    terbit($p);
    foreach ($semua as $a) {
        $this->actingAs($pembaca)->get($a)->assertOk();
        $this->actingAs($luar)->get($a)->assertForbidden();
        $this->actingAs($tanpa)->get($a)->assertForbidden();
    }
    $this->actingAs($pembaca)->get(route('hasil.rekap', $p))->assertForbidden();
    $this->get(route('hasil.modul', 'sml'))->assertOk()->assertSee('SML uji');
    $this->actingAs($luar)->get(route('hasil.modul', 'sml'))->assertOk()->assertDontSee('SML uji');
    auth()->logout();
    $this->get($semua[0])->assertRedirect(route('masuk'));
});

it('tidak menampilkan catatan assessor kepada pembaca dashboard', function () {
    $p = terbit(terisi(periodeSml($this->site), catatan: 'Ucapan peserta FGD'));
    $this->get(route('hasil.parameter', [$p, '1.1']))->assertSee('Ucapan peserta FGD');
    $this->actingAs(akun(Peran::Viewer, $this->site)->givePermissionTo(izinSml()))->get(route('hasil.parameter', [$p, '1.1']))->assertOk()->assertDontSee('Ucapan peserta FGD');
});

it('mengurutkan program dari yang paling menaikkan skor', function () {
    $p = terbit(terisi(periodeSml($this->site), fn (ItemMethod $b) => str_starts_with($b->item->code, '4.') ? 4 : 2));
    $program = $p->program()->with('parameter')->get();
    expect($program)->not->toBeEmpty()->and($program->pluck('dampak')->all())->toBe($program->pluck('dampak')->sortDesc()->values()->all())
        ->and($program->contains(fn ($x) => str_starts_with($x->parameter->code, '4.')))->toBeFalse()->and($program->every(fn ($x) => $x->persen < Program::TARGET))->toBeTrue()
        ->and(Program::dampak(0.1, 60))->toBe(1.0);
});

it('mempertahankan program yang sudah disunting saat diterbitkan ulang', function () {
    $p = terbit(terisi(periodeSml($this->site), fn () => 2));
    [$a, $b] = $p->program()->limit(2)->get()->all();
    $isi = ['tindakan' => 'Tindakan kami', 'penanggung_jawab' => 'Kepala Teknik', 'tenggat' => today()->subDay()->toDateString(), 'status' => 'berjalan'];
    $this->put(route('hasil.program', [$p, $a]), $isi)->assertRedirect();
    $this->get(route('hasil.periode', $p))->assertSee('Tindakan kami')->assertSee('Terlambat');
    Publikasi::tarik($p, $this->admin, 'Ulang');
    $p->isian()->each(fn ($s) => $s->skor()->update(['skor' => 5]));
    Publikasi::terbitkan($p->refresh(), $this->admin, 'Ulang');
    expect($a->fresh()->tindakan)->toBe('Tindakan kami')->and($b->fresh())->toBeNull();

    $lain = periodeSml(tap(Site::query()->create(['name' => 'Site B']), fn ($s) => karyawan($s, 'Operator', 2, 'B')));
    $this->put(route('hasil.program', [$lain, $a]), $isi)->assertNotFound();
    $this->actingAs(akun(Peran::Assessor, $this->site)->givePermissionTo(izinSml()))->put(route('hasil.program', [$p, $a]), $isi)->assertForbidden();
});

it('memberi peringatan pada beda 1,0 tetapi tidak pada 0,99', function (float $lain, int $n, int $jumlah) {
    $x = ['kode' => '1.1.1', 'nama' => 'Item', 'metode' => ['KS' => ['rata' => 4.1, 'n' => $n, 'na' => false, 'kelompok' => []], 'WWC' => ['rata' => $lain, 'n' => 1, 'na' => false]]];
    expect(Banding::item($x))->toHaveCount($jumlah);
})->with([[3.1, 5, 1], [3.11, 5, 0], [5.1, 5, 1], [3.1, 4, 0]]);

it('meminjam indikator dari penilaian penuh pada penilaian sebagian', function () {
    $dasar = terbit(terisi(periodeSml($this->site), fn () => 2));
    $p = periodeSml($this->site, ['3'], false);
    $p->update(['dasar_id' => $dasar->id, 'nama' => 'SML susulan']);
    AlurPeriode::buka($p->refresh());
    terbit(terisi($p, fn () => 4));
    $h = HasilPeriode::tampil($p);
    $per = collect($h['indikator'])->keyBy('kode');
    expect($per['3']['asal'])->toBeNull()->and($per['1']['asal']['periode'])->toBe('SML uji')->and($h['persen'])->toBeGreaterThan($dasar->hasilBerlaku->persen)
        ->and($p->program()->count())->toBe(0);
    $this->get(route('hasil.periode', $p))->assertOk()->assertSee('Dari SML uji');
});

it('menyimpan tulisan pada rekap sebagai teks, bukan rumus', function () {
    $p = terisi(periodeSml($this->site), catatan: '=HYPERLINK("https://contoh.test")');
    expect(collect(bacaRekap($p)['Isian assessor'])->skip(1)->pluck(6)->unique()->all())->toBe(['=HYPERLINK("https://contoh.test")']);
});

it('memasang contoh lengkap yang bisa dibuka dari awal sampai laporan', function () {
    $this->artisan('contoh:pasang', ['--sandi' => 'CobaCoba12345'])->assertSuccessful();
    $p = AssessmentPeriod::query()->where('status', StatusPeriode::Terbit)->whereRelation('site', 'name', 'Site Contoh B')->latest('selesai')->firstOrFail();
    $h = HasilPeriode::tampil($p);
    expect($h['butir']['kosong'])->toBe(0);
    $this->get(route('hasil.periode', $p))->assertOk()->assertSee('Tren Site Contoh B')->assertSee('Kuesioner dibanding cara lain');
    // Tidak ada nama responden, dan kelompok kecil disamarkan.
    $teks = json_encode(bacaRekap($p), JSON_THROW_ON_ERROR);
    $orang = $p->site->employees()->pluck('name');
    expect($orang)->not->toBeEmpty();
    $orang->each(fn (string $n) => expect($teks)->not->toContain($n));
    $a = AssessmentPeriod::query()->where('status', StatusPeriode::Dibuka)->firstOrFail();
    $item = collect(bacaRekap($a)['Item'])->skip(1);
    expect($item->contains(fn ($b) => $b[3] === 'Disamarkan' && $b[10] === 'Kurang dari 5'))->toBeTrue()->and($item->contains(fn ($b) => is_numeric($b[10]) && $b[10] < 5))->toBeFalse();
});
