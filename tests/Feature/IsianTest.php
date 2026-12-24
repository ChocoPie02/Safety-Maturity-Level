<?php

use App\Enums\KelompokSasaran;
use App\Enums\Metode;
use App\Enums\Peran;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentPhoto;
use App\Models\AssessmentSession;
use App\Models\Document;
use App\Models\ItemMethod;
use App\Models\ItemRule;
use App\Models\Parameter;
use App\Models\ScoreChange;
use App\Models\Site;
use App\Penilaian\AlurPeriode;
use App\Penilaian\HasilPeriode;
use App\Penilaian\Isian;
use App\Penilaian\LayarIsian;
use App\Penilaian\PeriksaLapangan;
use App\Penilaian\TinjauanBersama;
use App\Skor\SkorOtomatis;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    Storage::fake('local');
    $this->site = Site::query()->create(['name' => 'Site A']);
    karyawan($this->site, 'Operator', 6, 'A');
    $this->periode = periodeSml($this->site);
    $this->assessor = akun(Peran::Assessor, $this->site)->givePermissionTo(izinSml());
    $this->actingAs($this->assessor);
});

function isian(AssessmentPeriod $p, Metode $m, KelompokSasaran $k = KelompokSasaran::Umum): AssessmentSession
{
    return Isian::mulai($p, auth()->user(), $m, $k);
}

function butir(string $kode, Metode $m, KelompokSasaran $k = KelompokSasaran::Umum): ItemMethod
{
    return ItemMethod::query()->with('item.aturan')->whereRelation('item', 'code', $kode)->where(['metode' => $m, 'kelompok' => $k])->firstOrFail();
}

/** @param array<string, mixed> $isi */
function isi(AssessmentSession $s, ItemMethod $b, array $isi): TestResponse
{
    return test()->putJson(route('kerja.butir', [$s, $b]), $isi);
}

function dokumen(Site $site, array $isi = []): Document
{
    return Document::query()->create(['site_id' => $site->id, 'judul' => 'Laporan', 'url' => 'https://contoh.test/a', ...$isi]);
}

it('memuat jumlah butir yang benar di setiap form', function (Metode $m, KelompokSasaran $k, int $jumlah) {
    $s = isian($this->periode, $m, $k);
    expect($s->butir()->count())->toBe($jumlah);
    $this->get(route('kerja.isian', $s))->assertOk()->assertSee($s->judul());
})->with([
    [Metode::Fgd, KelompokSasaran::Management, 25], [Metode::Fgd, KelompokSasaran::Pengawas, 21], [Metode::Fgd, KelompokSasaran::Pekerja, 13],
    [Metode::Wawancara, KelompokSasaran::Management, 14], [Metode::Wawancara, KelompokSasaran::Pengawas, 23], [Metode::Wawancara, KelompokSasaran::Pekerja, 12],
    [Metode::Observasi, KelompokSasaran::Umum, 9], [Metode::Pengujian, KelompokSasaran::Umum, 1], [Metode::Dokumen, KelompokSasaran::Umum, 150], [Metode::Analisa, KelompokSasaran::Umum, 7],
]);

it('hanya memuat butir indikator yang dipilih pada penilaian sebagian', function () {
    $lain = Site::query()->create(['name' => 'Site B']);
    karyawan($lain, 'Operator', 2, 'B');
    $s = Isian::mulai(periodeSml($lain, ['3']), $this->assessor, Metode::Analisa, KelompokSasaran::Umum);
    expect($s->butir()->with('item')->get()->every(fn ($b) => str_starts_with($b->item->code, '3.')))->toBeTrue()->and($s->butir()->count())->toBe(4);
});

it('memerlukan justifikasi untuk skor tinggi di FGD dan wawancara', function () {
    $s = isian($this->periode, Metode::Fgd, KelompokSasaran::Pekerja);
    $b = $s->butir()->firstOrFail();
    isi($s, $b, ['skor' => 4])->assertOk()->assertJsonPath('isi.sah', false);
    $this->postJson(route('kerja.isian', $s).'/kirim')->assertStatus(422);
    isi($s, $b, ['skor' => 4, 'catatan' => 'Peserta menyebut rapat Senin'])->assertJsonPath('isi.sah', true);
    isi($s, $b, ['skor' => 3])->assertJsonPath('isi.sah', true);
    isi($s, $b, ['na' => true])->assertJsonPath('isi.sah', false)->assertJsonPath('isi.skor', null);
    isi($s, $b, ['skor' => 6])->assertStatus(422);
});

it('menghitung isian hanya setelah dikirim', function () {
    $s = isian($this->periode, Metode::Observasi);
    $b = $s->butir()->firstOrFail();
    isi($s, $b, ['skor' => 3])->assertOk();
    expect(HasilPeriode::skor($this->periode))->toBe([]);

    $this->postJson(route('kerja.isian', $s).'/kirim')->assertStatus(422)->assertJsonPath('message', 'Isi lokasinya dahulu.');
    $this->putJson(route('kerja.isian', $s), ['tanggal' => today()->toDateString(), 'lokasi' => 'Workshop'])->assertOk();
    $this->postJson(route('kerja.isian', $s).'/kirim')->assertOk();
    expect(HasilPeriode::skor($this->periode))->toBe([['butir' => $b->id, 'skor' => 3, 'na' => false]])->and(HasilPeriode::hitung($this->periode)['persen'])->toBe(60.0);

    // Perubahan setelah terkirim langsung dihitung dan tercatat satu kali.
    isi($s, $b, ['skor' => 2])->assertOk();
    isi($s, $b, ['skor' => 1])->assertOk();
    expect(HasilPeriode::skor($this->periode)[0]['skor'])->toBe(1)->and(ScoreChange::query()->count())->toBe(1)
        ->and(ScoreChange::query()->first()->lama['skor'])->toBe(3)->and(ScoreChange::query()->first()->baru['skor'])->toBe(1);
    $this->putJson(route('kerja.isian', $s), ['tanggal' => today()->toDateString(), 'lokasi' => ''])->assertStatus(422);
});

it('memerlukan lokasi dan deskripsi pekerjaan untuk pengujian', function () {
    $s = isian($this->periode, Metode::Pengujian);
    isi($s, $s->butir()->firstOrFail(), ['skor' => 2]);
    $s->update(['lokasi' => 'Pit']);
    $this->postJson(route('kerja.isian', $s).'/kirim')->assertStatus(422)->assertJsonPath('message', 'Isi deskripsi pekerjaan yang diuji dahulu.');
    $s->update(['pekerjaan' => 'Ganti ban']);
    $this->postJson(route('kerja.isian', $s).'/kirim')->assertOk();
});

it('menerima foto sebagai bukti, membuang data kameranya, dan menjaganya tetap privat', function () {
    $s = isian($this->periode, Metode::Observasi);
    $b = $s->butir()->firstOrFail();
    isi($s, $b, ['skor' => 5])->assertJsonPath('isi.sah', false);

    // JPG dengan penanda EXIF di depan isinya.
    $asli = UploadedFile::fake()->image('a.jpg', 2400, 1200)->getContent();
    $exif = "Exif\0\0RAHASIA-GPS";
    $berkas = UploadedFile::fake()->createWithContent('a.jpg', substr($asli, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($asli, 2));
    $this->post(route('kerja.butir.foto', [$s, $b]), ['foto' => $berkas], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('isi.sah', true);

    $foto = AssessmentPhoto::query()->sole();
    $isi = Storage::disk('local')->get($foto->path);
    expect($isi)->not->toContain('RAHASIA-GPS')->and(getimagesizefromstring($isi)[0])->toBe(1600);
    $this->get(route('kerja.foto', $foto))->assertOk()->assertHeader('Content-Type', 'image/jpeg');

    $this->post(route('kerja.butir.foto', [$s, $b]), ['foto' => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;')], ['Accept' => 'application/json'])->assertStatus(422);
    $this->post(route('kerja.butir.foto', [$s, $b]), ['foto' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])->assertStatus(422);

    $lain = Site::query()->create(['name' => 'Site B']);
    $this->actingAs(akun(Peran::Assessor, $lain)->givePermissionTo(izinSml()))->get(route('kerja.foto', $foto))->assertForbidden();
    auth()->logout();
    $this->get(route('kerja.foto', $foto))->assertRedirect(route('login'));

    $this->actingAs($this->assessor)->deleteJson(route('kerja.isian', $s)."/foto/{$foto->id}")->assertOk()->assertJsonPath('isi.sah', false);
    Storage::disk('local')->assertMissing($foto->path);
});

it('menolak pengisian oleh yang tidak berhak', function () {
    $s = isian($this->periode, Metode::Observasi);
    $b = $s->butir()->firstOrFail();
    $this->actingAs(akun(Peran::Viewer, $this->site)->givePermissionTo(izinSml()));
    $this->get('/kerja')->assertForbidden();
    isi($s, $b, ['skor' => 1])->assertForbidden();

    $lain = Site::query()->create(['name' => 'Site B']);
    $this->actingAs(akun(Peran::Assessor, $lain)->givePermissionTo(izinSml()));
    $this->get(route('kerja.periode', $this->periode))->assertForbidden();
    isi($s, $b, ['skor' => 1])->assertForbidden();

    // Assessor lain di site yang sama tidak melihat draf dan tidak mengubah isian terkirim.
    $this->actingAs(akun(Peran::Assessor, $this->site)->givePermissionTo(izinSml()));
    $this->get(route('kerja.isian', $s))->assertNotFound();
    $s->update(['dikirim_pada' => now()]);
    $this->get(route('kerja.isian', $s))->assertOk();
    isi($s, $b, ['skor' => 1])->assertForbidden();

    // Butir dari form lain tidak bisa diselipkan.
    $this->actingAs($this->assessor);
    isi($s, butir('1.2.1', Metode::Dokumen), ['skor' => 1])->assertNotFound();
});

it('mengunci isian setelah periode ditutup', function () {
    $s = isian($this->periode, Metode::Observasi);
    AlurPeriode::tutup($this->periode);
    isi($s->refresh(), $s->butir()->firstOrFail(), ['skor' => 1])->assertForbidden();
});

it('menampilkan catatan dari cara lain tanpa skornya', function () {
    $f = isian($this->periode, Metode::Fgd, KelompokSasaran::Pekerja);
    isi($f, butir('1.2.6', Metode::Fgd, KelompokSasaran::Pekerja), ['skor' => 2, 'catatan' => 'Hanya diajak saat IBPR tahunan']);
    $w = isian($this->periode, Metode::Wawancara, KelompokSasaran::Pekerja);
    $ganda = fn () => array_filter(array_column(LayarIsian::data($w, true)['butir'], 'ganda', 'kode'));
    expect($ganda())->toBe([]);
    $this->postJson(route('kerja.isian', $f).'/kirim')->assertOk();
    expect($ganda())->toHaveKey('1.2.6')->toHaveCount(1)->and($ganda()['1.2.6'][0]['catatan'])->toBe('Hanya diajak saat IBPR tahunan')->and($ganda()['1.2.6'][0])->not->toHaveKey('skor');
});

it('membandingkan latihan dua assessor tanpa menghitungnya', function () {
    $b = akun(Peran::Assessor, $this->site)->givePermissionTo(izinSml());
    $butir = [butir('1.2.6', Metode::Fgd, KelompokSasaran::Pekerja), butir('1.2.7', Metode::Fgd, KelompokSasaran::Pekerja)];
    $l = $this->periode->latihan()->create(['nama' => 'Latihan 1', 'butir' => array_column($butir, 'id'), 'assessor_a' => $this->assessor->id, 'assessor_b' => $b->id]);
    foreach ([[$this->assessor, [1, 2]], [$b, [3, 3]]] as [$orang, $skor]) {
        $this->actingAs($orang)->get(route('kerja.latihan', $l))->assertRedirect();
        $s = AssessmentSession::query()->where(['calibration_id' => $l->id, 'user_id' => $orang->id])->sole();
        $this->get(route('kerja.isian', $s))->assertOk();
        isi($s, $butir[0], ['skor' => $skor[0]]);
        $this->postJson(route('kerja.isian', $s).'/kirim')->assertStatus(422);
        isi($s, $butir[1], ['skor' => $skor[1]]);
        $this->postJson(route('kerja.isian', $s).'/kirim')->assertOk();
        isi($s, $butir[1], ['skor' => 1])->assertForbidden();
    }
    $this->get(route('kerja.latihan', $l))->assertOk()->assertSee('1 butir berbeda 2 tingkat');
    expect(HasilPeriode::skor($this->periode))->toBe([]);
});

it('memberi skor otomatis yang benar tepat di batas dan sedikit di bawahnya', function () {
    expect(ItemRule::query()->count())->toBe(68)->and(ItemRule::query()->where('jenis', 'smkp')->count())->toBe(27)
        ->and(ItemRule::query()->where('jenis', 'persen')->count())->toBe(34)->and(ItemRule::query()->whereIn('jenis', ['jumlah', 'rasio'])->count())->toBe(7);
    foreach (ItemRule::query()->with('item')->get() as $r) {
        $skor = fn (float $x): ?int => SkorOtomatis::hitung($r, ['nilai' => $x, 'tahun_1' => $x, 'syarat' => true]);
        foreach ($r->batas as $n => $b) {
            $x = (float) $b['nilai'];
            $kecil = 0.001;
            [$masuk, $luar] = match ($b['tanda']) {
                '>=' => [$x, $x - $kecil], '>' => [$x + $kecil, $x], '<=' => [$x, $x + $kecil], '<' => [$x - $kecil, $x], default => throw new Exception,
            };
            expect($skor($masuk))->toBe((int) $n, "{$r->item->code} skor $n di $masuk")->and($skor($luar))->toBe($n - 1, "{$r->item->code} di bawah skor $n di $luar");
        }
    }
});

it('memakai batas yang diperbaiki untuk rubrik yang bertumpuk', function (string $kode, float $nilai, int $skor) {
    $r = ItemRule::query()->whereRelation('item', 'code', $kode)->firstOrFail();
    expect(SkorOtomatis::hitung($r, ['nilai' => $nilai, 'tahun_1' => $nilai, 'syarat' => true]))->toBe($skor);
})->with([['2.4.4', 69.9, 2], ['2.4.4', 70, 3], ['3.2.6', 50, 3], ['4.5.7', 70, 3], ['4.5.8', 70, 3], ['4.5.9', 65, 2], ['4.9.1', 1.5, 4], ['4.9.1', 0.2, 2], ['4.9.1', 0, 1], ['3.3.1', 0.2, 1], ['3.3.3', 11, 1]]);

it('menghitung skor dari realisasi dan target, dan menyimpan alasan penggantian', function () {
    $s = isian($this->periode, Metode::Dokumen);
    $b = butir('2.6.4', Metode::Dokumen);
    isi($s, $b, ['angka' => ['realisasi' => 15, 'target' => 20]])->assertJsonPath('isi.skor', 3)->assertJsonPath('isi.skor_otomatis', 3)->assertJsonPath('isi.sah', true);
    isi($s, $b, ['skor' => 2, 'angka' => ['realisasi' => 15, 'target' => 20]])->assertJsonPath('isi.sah', false);
    isi($s, $b, ['skor' => 2, 'angka' => ['realisasi' => 15, 'target' => 20], 'alasan_ganti' => 'Kampanye tidak terdokumentasi'])->assertJsonPath('isi.sah', true)->assertJsonPath('isi.skor_otomatis', 3)->assertJsonPath('isi.angka.realisasi', 15);
    // Syarat selain angka harus dipastikan dahulu.
    isi($s, butir('4.6.5', Metode::Dokumen), ['angka' => ['nilai' => 60]])->assertJsonPath('isi.skor', null);
    isi($s, butir('4.6.5', Metode::Dokumen), ['angka' => ['nilai' => 60, 'syarat' => true]])->assertJsonPath('isi.skor', 3);
});

it('mengisi 27 item dari satu layar nilai audit', function () {
    $laporan = dokumen($this->site);
    $nilai = [];
    foreach (TinjauanBersama::elemen($this->periode) as $sumber => $r) {
        $nilai[str_replace('.', '_', $sumber)] = ['tahun_1' => (string) $r->first()->maks, 'tahun_2' => ''];
    }
    $this->get(route('kerja.smkp', $this->periode))->assertOk()->assertSee('III.10.2');
    $this->post(route('kerja.smkp', $this->periode), ['nilai' => $nilai, 'dokumen' => $laporan->id])->assertSessionHas('kabar', 'Nilai audit tersimpan dan mengisi 27 item.');
    expect(HasilPeriode::skor($this->periode))->toHaveCount(27)->and(array_unique(array_column(HasilPeriode::skor($this->periode), 'skor')))->toBe([5])
        ->and(Document::query()->count())->toBe(1);

    // Skor yang sudah diganti dengan alasan tidak tertimpa.
    $s = isian($this->periode, Metode::Dokumen);
    isi($s, butir('2.1.3', Metode::Dokumen), ['skor' => 2, 'alasan_ganti' => 'Audit belum mencakup semua area', 'versi' => 1])->assertJsonPath('isi.sah', true);
    $this->post(route('kerja.smkp', $this->periode), ['nilai' => ['I' => ['tahun_1' => '8,1', 'tahun_2' => '8,1'], 'II_3' => ['tahun_1' => '9', 'tahun_2' => '']]])->assertSessionHasErrors('nilai.II_3.tahun_1');
    $this->post(route('kerja.smkp', $this->periode), ['nilai' => ['I' => ['tahun_1' => '8,1', 'tahun_2' => '8,1']]])->assertSessionHasNoErrors();
    $x = $s->skor()->where('item_method_id', butir('2.1.3', Metode::Dokumen)->id)->sole();
    expect($x->skor)->toBe(2)->and($x->skor_otomatis)->toBe(4);
});

it('memakai satu dokumen untuk banyak item dan membatasi siapa yang membukanya', function () {
    $s = isian($this->periode, Metode::Dokumen);
    $d = $this->post(route('kerja.dokumen', $this->periode), ['judul' => 'Kebijakan KP', 'berkas' => UploadedFile::fake()->createWithContent('kebijakan.pdf', "%PDF-1.4\n%uji")], ['Accept' => 'application/json'])->assertCreated()->json('dokumen.id');
    $butir = ItemMethod::query()->where('metode', Metode::Dokumen)->whereDoesntHave('item.aturan')->limit(3)->get();
    foreach ($butir as $b) {
        isi($s, $b, ['skor' => 5])->assertJsonPath('isi.sah', false);
        $this->postJson(route('kerja.butir.dokumen', [$s, $b]), ['dokumen' => $d])->assertOk()->assertJsonPath('isi.sah', true);
    }
    expect(Document::query()->count())->toBe(1)->and(Storage::disk('local')->allFiles('dokumen'))->toHaveCount(1);
    $this->getJson(route('kerja.dokumen', $this->periode).'?cari=kebijakan')->assertJsonPath('dokumen.0.id', $d);
    $this->get(route('dokumen', $d))->assertOk()->assertDownload('kebijakan.pdf');

    foreach (['x.php' => '<?php', 'x.html' => '<script>', 'x.pdf' => 'bukan pdf'] as $nama => $isiBerkas) {
        file_put_contents($tmp = tempnam(sys_get_temp_dir(), 'uji'), $isiBerkas);
        $this->post(route('kerja.dokumen', $this->periode), ['judul' => 'X', 'berkas' => new UploadedFile($tmp, $nama, test: true)], ['Accept' => 'application/json'])->assertStatus(422);
    }
    $this->postJson(route('kerja.dokumen', $this->periode), ['judul' => 'X', 'url' => 'javascript:alert(1)'])->assertStatus(422);

    $lain = Site::query()->create(['name' => 'Site B']);
    karyawan($lain, 'Operator', 1, 'B');
    $p2 = periodeSml($lain);
    $orang = akun(Peran::Assessor, $lain)->givePermissionTo(izinSml());
    $this->actingAs($orang)->get(route('dokumen', $d))->assertNotFound();
    $s2 = isian($p2, Metode::Dokumen);
    $this->postJson(route('kerja.butir.dokumen', [$s2, $butir[0]]), ['dokumen' => $d])->assertNotFound();
});

it('memperingatkan jika butir bersama sudah diubah orang lain', function () {
    $s = isian($this->periode, Metode::Analisa);
    $b = $s->butir()->firstOrFail();
    isi($s, $b, ['skor' => 2, 'versi' => 0])->assertJsonPath('isi.versi', 1);
    $this->actingAs(akun(Peran::Assessor, $this->site)->givePermissionTo(izinSml()));
    isi($s, $b, ['skor' => 3, 'versi' => 0])->assertStatus(409)->assertJsonPath('isi.skor', 2);
    isi($s, $b, ['skor' => 3, 'versi' => 1])->assertOk()->assertJsonPath('isi.skor', 3);
});

it('menandai satu parameter N/A dan mengeluarkan bobotnya', function () {
    $s = isian($this->periode, Metode::Dokumen);
    $p = Parameter::query()->where('code', '4.9')->firstOrFail();
    $this->post(route('kerja.na', $s), ['parameter' => $p->id, 'alasan' => ''])->assertSessionHasErrors('alasan');
    $this->post(route('kerja.na', $s), ['parameter' => $p->id, 'alasan' => 'Tidak ada PJP'])->assertSessionHasNoErrors();
    $hasil = HasilPeriode::hitung($this->periode);
    expect($hasil['butir']['na'])->toBe($s->butir()->whereRelation('item', 'parameter_id', $p->id)->count())
        ->and(collect($hasil['indikator'])->flatMap(fn ($i) => $i['parameter'])->firstWhere('kode', '4.9')['capaian'])->toBeNull();
});

it('menawarkan dokumen periode lalu tanpa menyalin skornya', function () {
    $lama = isian($this->periode, Metode::Dokumen);
    $b = ItemMethod::query()->where('metode', Metode::Dokumen)->whereDoesntHave('item.aturan')->firstOrFail();
    $d = dokumen($this->site, ['berlaku_sampai' => today()->subDay()]);
    $this->postJson(route('kerja.butir.dokumen', [$lama, $b]), ['dokumen' => $d->id]);
    isi($lama, $b, ['skor' => 4, 'versi' => 1])->assertJsonPath('isi.sah', true)->assertJsonPath('isi.bukti.0.habis', true);
    expect(PeriksaLapangan::daftar($this->periode))->toHaveCount(1);
    AlurPeriode::tutup($this->periode);

    $baru = periodeSml($this->site);
    $s = isian($baru, Metode::Dokumen);
    $this->post(route('kerja.lalu', $s))->assertSessionHas('kabar');
    $isi = collect(LayarIsian::data($s, true)['butir'])->firstWhere('id', $b->id);
    expect($isi['isi']['skor'])->toBeNull()->and($isi['isi']['bukti'][0]['tinjau'])->toBeTrue()->and($isi['lalu']['skor'])->toBe('4');
    isi($s, $b, ['skor' => 4, 'versi' => 1])->assertJsonPath('isi.sah', false);
    $this->postJson(route('kerja.butir.dokumen', [$s, $b]), ['dokumen' => $d->id])->assertJsonPath('isi.sah', true);
});

it('memuat halaman kerja dan menghapus draf sendiri', function () {
    $s = isian($this->periode, Metode::Observasi);
    expect(isian($this->periode, Metode::Observasi)->id)->toBe($s->id);
    $this->get('/kerja')->assertOk()->assertSee('SML uji');
    $this->get(route('kerja.periode', $this->periode))->assertOk()->assertSee('Draf')->assertSee('0 dari 150 item');
    $this->delete(route('kerja.isian', $s))->assertRedirect(route('kerja.periode', $this->periode));
    expect(AssessmentSession::query()->count())->toBe(0);
});
